<?php

namespace App\Exports;

use App\Models\Leave;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapCutiExport implements
    FromQuery,
    WithMapping,
    WithHeadings,
    ShouldAutoSize,
    WithChunkReading,
    WithColumnFormatting,
    WithStyles,
    WithEvents
{
    protected $filters;

    /**
     * $filters: array dengan keys: position_id, office_id, leave_type_id,
     * start_date, end_date, search, status
     */
    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $q = Leave::query()
            ->with([
                'user' => fn($uq) => $uq->withTrashed(),
                'user.position',
                'user.office',
                'pengganti' => fn($pq) => $pq->withTrashed()->select('id', 'name'),
                'approvalHistories.approver' => fn($aq) => $aq->withTrashed()->select('id', 'name'),
                'approvals.approver' => fn($aq) => $aq->withTrashed()->select('id', 'name'),
                'leaveType',
                'approvalHistories.onBehalfOf:id,name',
            ]);

        // filter position (berdasarkan user->position di leave->user)
        if (!empty($this->filters['position_id'])) {
            $positionId = $this->filters['position_id'];
            $q->whereHas('user', function ($uq) use ($positionId) {
                $uq->withTrashed()->where('position_id', $positionId);
            });
        }
        // filter kantor (berdasarkan user->office di leave->user)
        if (!empty($this->filters['office_id'])) {
            $officeId = $this->filters['office_id'];
            $q->whereHas('user', function ($uq) use ($officeId) {
                $uq->withTrashed()->where('office_id', $officeId);
            });
        }

        // filter leave_type
        if (!empty($this->filters['leave_type_id'])) {
            $q->where('leave_type_id', $this->filters['leave_type_id']);
        }

        // filter tanggal: overlap dengan rentang filter (pakai scope terpusat di model Leave)
        $q->inDateRange($this->filters['start_date'] ?? null, $this->filters['end_date'] ?? null);

        // filter pencarian nama / NIK
        if (!empty($this->filters['search'])) {
            $search = $this->filters['search'];
            $q->whereHas('user', function ($uq) use ($search) {
                $uq->withTrashed()->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%");
                });
            });
        }

        // filter status (termasuk breakdown pending: pengganti / atasan)
        match ($this->filters['status'] ?? null) {
            'pending_pengganti' => $q->pendingAtPengganti(),
            'pending_atasan'    => $q->pendingAtAtasan(),
            'approved', 'rejected' => $q->where('status_final', $this->filters['status']),
            default => null,
        };

        return $q->orderByRekapSort($this->filters['sort'] ?? 'periode_desc');
    }

    /**
     * map each Leave model to a row
     */
    public function map($leave): array
    {
        // Pakai koleksi yang sudah di-eager-load (bukan query ulang) supaya tidak N+1.
        $lastApproval = $leave->approvalHistories->sortByDesc('created_at')->first();
        $atasan       = $leave->atasan();

        $finalStep = optional($leave->finalApproval())->step;
        $delegated = $leave->approvalHistories
            ->first(fn($h) => $h->isDelegated() && (int) $h->step === (int) $finalStep);
        $delegasi = $delegated
            ? ucwords(optional($delegated->approver)->name ?? '-') . ' a.n. ' . ucwords(optional($delegated->onBehalfOf)->name ?? '-')
            : '-';

        $statusLabel = $leave->status_final === 'pending'
            ? 'PENDING (' . strtoupper($leave->pending_stage ?? '-') . ')'
            : strtoupper($leave->status_final ?? 'pending');

        return [
            $leave->user->nik ?? '-',
            ucwords($leave->user->name ?? '-'),
            strtoupper($leave->user->position->nama_jabatan ?? '-'),
            strtoupper($leave->user->office->nama_kantor ?? '-'),
            $leave->leaveType->name ?? '-',
            $leave->pengganti ? ucwords($leave->pengganti->name) : '-',
            Carbon::parse($leave->start_date),
            Carbon::parse($leave->end_date),
            $leave->total_hari,
            $leave->is_mendadak ? 'Ya' : 'Tidak',
            $statusLabel,
            ucwords(optional($atasan)->name ?? '-'),
            $lastApproval ? Carbon::parse($lastApproval->created_at) : null,
            $leave->alasan ?? '-',
            $delegasi,
        ];
    }

    /**
     * Excel headings
     */
    public function headings(): array
    {
        return [
            'NIK',
            'Nama Pemohon',
            'Jabatan',
            'Kantor',
            'Jenis Cuti',
            'Pengganti',
            'Tanggal Mulai',
            'Tanggal Selesai',
            'Total Hari',
            'Mendadak?',
            'Status Akhir',
            'Atasan (Approver)',
            'Waktu Approval Terakhir',
            'Alasan',
            'Diproses Oleh (Delegasi)',
        ];
    }

    /**
     * Format kolom tanggal sebagai tipe Date asli di Excel (bukan teks biasa),
     * supaya HRD bisa sort/filter/hitung selisih tanggal langsung di Excel
     * tanpa perlu convert format dulu.
     */
    public function columnFormats(): array
    {
        return [
            'G' => NumberFormat::FORMAT_DATE_DDMMYYYY,
            'H' => NumberFormat::FORMAT_DATE_DDMMYYYY,
            'M' => 'DD/MM/YYYY HH:MM',
        ];
    }

    /**
     * Header tabel dibold + diberi warna, biar jelas beda dari baris data.
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1D4ED8'],
                ],
            ],
        ];
    }

    /**
     * Freeze baris header + aktifkan AutoFilter, supaya HRD bisa langsung
     * filter/sort tiap kolom begitu file dibuka, tanpa setup manual.
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->freezePane('A2');
                $sheet->setAutoFilter($sheet->calculateWorksheetDimension());
            },
        ];
    }

    /**
     * chunk size (untuk streaming besar)
     */
    public function chunkSize(): int
    {
        return 1000;
    }
}
