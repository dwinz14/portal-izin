@php
    use App\Models\AttendanceRequest;
    use Carbon\Carbon;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    $pageCollection = $attendanceRequests->getCollection();
    $pageApproved = $pageCollection->filter(fn($r) => strtolower((string) $r->status) === 'approved')->count();
    $pagePending = $pageCollection->filter(fn($r) => strtolower((string) $r->status) === 'pending')->count();
    $pageRejected = $pageCollection->filter(fn($r) => strtolower((string) $r->status) === 'rejected')->count();

    $search = $filters['search'] ?? '';
    $status = $filters['status'] ?? '';
    $type = $filters['type'] ?? '';
    $dateFrom = $filters['date_from'] ?? '';
    $dateTo = $filters['date_to'] ?? '';
    $officeId = $filters['office_id'] ?? '';
    $positionId = $filters['position_id'] ?? '';
    $sort = $sort ?? 'date_desc';
    $perPage = $perPage ?? 15;

    $hasAdvancedFilter = !empty($officeId) || !empty($positionId) || !empty($type);
    $advancedFilterCount = collect([$officeId, $positionId, $type])
        ->filter()
        ->count();
    $hasAnyFilter = !empty($search) || !empty($status) || !empty($dateFrom) || !empty($dateTo) || $hasAdvancedFilter;

    $statusLabels = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];

    $sortLabels = [
        'date_desc' => 'Tanggal Terbaru',
        'date_asc' => 'Tanggal Terlama',
        'created_desc' => 'Pengajuan Terbaru',
    ];

    $avatarPalettes = [
        'bg-indigo-100 text-indigo-700 border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-800/70',
        'bg-blue-100 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800/70',
        'bg-teal-100 text-teal-700 border-teal-200 dark:bg-teal-950/60 dark:text-teal-300 dark:border-teal-800/70',
        'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/70',
        'bg-amber-100 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800/70',
        'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800/70',
    ];

    $getAvatarPalette = static function (?string $name) use ($avatarPalettes): string {
        $hash = crc32((string) $name);
        return $avatarPalettes[abs($hash) % count($avatarPalettes)];
    };

    $getInitials = static function (?string $name): string {
        $words = preg_split('/\s+/', trim((string) $name)) ?: [];
        $initials = collect($words)->filter()->take(2)->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

        return $initials !== '' ? $initials : '?';
    };

    $rows = $pageCollection->map(function (AttendanceRequest $item) use ($getAvatarPalette, $getInitials) {
        $empName = Str::title($item->user?->name ?? 'User Dihapus');
        $empNik = $item->user?->nik ?? '-';
        $empPosition = strtoupper($item->user?->position?->nama_jabatan ?? '-');
        $empOffice = strtoupper($item->user?->office?->nama_kantor ?? '-');

        $isUpdateAttendance = $item->type === AttendanceRequest::TYPE_UPDATE_ATTENDANCE;
        $updateTypeLabel = $isUpdateAttendance && $item->update_type ? $item->update_type_label : null;

        $dateFormatted = $item->date ? $item->date->copy()->locale('id')->isoFormat('D MMM YYYY') : '-';
        $createdLabel = $item->created_at
            ? $item->created_at->copy()->locale('id')->isoFormat('D MMM YYYY, HH:mm')
            : '-';

        $startTime = $item->start_time ? substr((string) $item->start_time, 0, 5) : null;
        $endTime = $item->end_time ? substr((string) $item->end_time, 0, 5) : null;

        $statusKey = strtolower((string) $item->status);
        $statusLabel = match ($statusKey) {
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => 'Menunggu',
        };

        $actionAt = $item->approved_at ?? $item->rejected_at;
        $actionAtLabel = $actionAt ? $actionAt->copy()->locale('id')->isoFormat('D MMM YYYY, HH:mm') : null;

        $approverName = $item->approver ? Str::title($item->approver->name) : '-';
        $delegatedByName = $item->isDelegated() ? Str::title($item->actedBy?->name ?? '-') : null;

        $proofUrl = $item->proof_image ? Storage::url($item->proof_image) : null;

        return [
            'empName' => $empName,
            'empNik' => $empNik,
            'empPosition' => $empPosition,
            'empOffice' => $empOffice,
            'initials' => $getInitials($item->user?->name),
            'palette' => $getAvatarPalette($item->user?->name),
            'typeLabel' => $item->type_label,
            'updateTypeLabel' => $updateTypeLabel,
            'dateFormatted' => $dateFormatted,
            'startTime' => $startTime,
            'endTime' => $endTime,
            'statusKey' => $statusKey,
            'statusLabel' => $statusLabel,
            'actionAtLabel' => $actionAtLabel,
            'approverName' => $approverName,
            'delegatedByName' => $delegatedByName,
            'reason' => $item->reason,
            'approvalNote' => $item->approval_note,
            'rejectionReason' => $item->rejection_reason,
            'proofUrl' => $proofUrl,
            'detailPayload' => [
                'employee' => $empName,
                'nik' => $empNik,
                'position' => $empPosition,
                'office' => $empOffice,
                'typeLabel' => $item->type_label,
                'updateTypeLabel' => $updateTypeLabel,
                'date' => $dateFormatted,
                'startTime' => $startTime,
                'endTime' => $endTime,
                'createdAt' => $createdLabel,
                'status' => $statusKey,
                'statusLabel' => $statusLabel,
                'actionAtLabel' => $actionAtLabel,
                'approver' => $approverName,
                'delegatedBy' => $delegatedByName,
                'reason' => $item->reason ?: '-',
                'approvalNote' => $item->approval_note,
                'rejectionReason' => $item->rejection_reason,
                'proofUrl' => $proofUrl,
            ],
        ];
    });
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2
                    class="border-l-4 border-primary-700 pl-4 font-display font-bold text-xl text-slate-800 dark:text-slate-100 tracking-tight leading-tight">
                    {{ __('Rekap Kehadiran') }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 pl-4">
                    Pantau, saring, dan ekspor pengajuan kehadiran seluruh karyawan perusahaan.
                </p>
            </div>

            <div class="pl-4 sm:pl-0 flex items-center gap-2.5 flex-shrink-0">
                <form method="GET" action="{{ route('hrd.kehadiran.export') }}" class="inline-block">
                    @foreach (request()->query() as $key => $val)
                        @if (is_scalar($val))
                            <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                        @endif
                    @endforeach
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-wider shadow-sm hover:shadow transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-800">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>{{ $hasAnyFilter ? 'Export Hasil Filter' : 'Export Excel' }}</span>
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="space-y-5" x-data="attendanceReportPage({
        initialAdvanced: @js($hasAdvancedFilter),
        initialSearch: @js($search),
        initialDateFrom: @js($dateFrom),
        initialDateTo: @js($dateTo),
    })" @keydown.escape.window="handleEscape()">

        {{-- ═══ 1. RINGKASAN DATA ═══ --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div
                class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/90 dark:border-slate-700/80 px-4 py-3.5 flex items-center gap-3.5 shadow-xs">
                <div
                    class="w-10 h-10 rounded-xl bg-primary-50 dark:bg-primary-950/50 text-primary-600 dark:text-primary-400 border border-primary-100 dark:border-primary-800/60 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div
                        class="text-xl font-display font-bold text-slate-900 dark:text-slate-100 tabular-nums leading-none">
                        {{ number_format($attendanceRequests->total(), 0, ',', '.') }}
                    </div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 truncate">
                        {{ $hasAnyFilter ? 'Cocok Filter' : 'Total Pengajuan' }}
                    </div>
                </div>
            </div>

            <div
                class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/90 dark:border-slate-700/80 px-4 py-3.5 flex items-center gap-3.5 shadow-xs">
                <div
                    class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-800/60 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div
                        class="text-xl font-display font-bold text-emerald-600 dark:text-emerald-400 tabular-nums leading-none">
                        {{ $pageApproved }}
                    </div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 truncate">Disetujui (Hal. Ini)</div>
                </div>
            </div>

            <div
                class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/90 dark:border-slate-700/80 px-4 py-3.5 flex items-center gap-3.5 shadow-xs">
                <div
                    class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-800/60 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div
                        class="text-xl font-display font-bold text-amber-600 dark:text-amber-400 tabular-nums leading-none">
                        {{ $pagePending }}
                    </div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 truncate">Menunggu (Hal. Ini)</div>
                </div>
            </div>

            <div
                class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/90 dark:border-slate-700/80 px-4 py-3.5 flex items-center gap-3.5 shadow-xs">
                <div
                    class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 border border-rose-100 dark:border-rose-800/60 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div
                        class="text-xl font-display font-bold text-rose-600 dark:text-rose-400 tabular-nums leading-none">
                        {{ $pageRejected }}
                    </div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 truncate">Ditolak (Hal. Ini)</div>
                </div>
            </div>
        </div>

        {{-- ═══ 2. SMART FILTER & TOOLBAR ═══ --}}
        <section aria-label="Filter dan pencarian rekap kehadiran"
            class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/90 dark:border-slate-700/80 shadow-sm p-4 md:p-5">
            <form method="GET" action="{{ route('hrd.kehadiran.index') }}" x-ref="filterForm">
                <input type="hidden" name="per_page" value="{{ $perPage }}">

                {{-- Baris Filter Utama --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
                    {{-- Cari Nama / NIK --}}
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label for="search"
                            class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Cari Karyawan
                        </label>
                        <div class="relative">
                            <span
                                class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                            <input type="text" id="search" name="search" x-model="search"
                                placeholder="Ketik nama atau NIK karyawan..."
                                class="w-full pl-10 pr-9 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/50 dark:bg-slate-900/60 text-slate-800 dark:text-slate-100 text-xs sm:text-sm placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition">
                            <button type="button" x-show="search.length > 0" x-cloak
                                @click="search = ''; $nextTick(() => $refs.filterForm.submit())"
                                aria-label="Hapus kata kunci pencarian"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Status --}}
                    <div class="lg:col-span-2">
                        <label for="status"
                            class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Status
                        </label>
                        <select id="status" name="status" @change="$refs.filterForm.submit()"
                            class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/50 dark:bg-slate-900/60 text-slate-800 dark:text-slate-100 text-xs sm:text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition cursor-pointer">
                            <option value="">Semua Status</option>
                            @foreach ($statusLabels as $val => $label)
                                <option value="{{ $val }}" @selected($status === $val)>{{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Dari Tanggal --}}
                    <div class="lg:col-span-2">
                        <label for="date_from"
                            class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Dari Tanggal
                        </label>
                        <input type="date" id="date_from" name="date_from" x-model="dateFrom"
                            class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/50 dark:bg-slate-900/60 text-slate-800 dark:text-slate-100 text-xs sm:text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition [&::-webkit-calendar-picker-indicator]:opacity-60 dark:[&::-webkit-calendar-picker-indicator]:invert dark:[&::-webkit-calendar-picker-indicator]:opacity-80">
                    </div>

                    {{-- Sampai Tanggal --}}
                    <div class="lg:col-span-2">
                        <label for="date_to"
                            class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Sampai Tanggal
                        </label>
                        <input type="date" id="date_to" name="date_to" x-model="dateTo" :min="dateFrom || ''"
                            class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/50 dark:bg-slate-900/60 text-slate-800 dark:text-slate-100 text-xs sm:text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition [&::-webkit-calendar-picker-indicator]:opacity-60 dark:[&::-webkit-calendar-picker-indicator]:invert dark:[&::-webkit-calendar-picker-indicator]:opacity-80">
                    </div>

                    {{-- Tombol Aksi Filter --}}
                    <div class="sm:col-span-2 lg:col-span-2 flex items-center gap-2">
                        <button type="button" @click="showAdvanced = !showAdvanced"
                            :aria-expanded="showAdvanced.toString()" aria-controls="advanced-attendance-filters"
                            class="flex-1 lg:flex-none inline-flex items-center justify-center gap-1.5 h-[42px] px-3 rounded-xl border text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            :class="showAdvanced || {{ $hasAdvancedFilter ? 'true' : 'false' }} ?
                                'bg-primary-50 text-primary-700 border-primary-200 dark:bg-primary-950/40 dark:text-primary-300 dark:border-primary-800/60' :
                                'bg-white dark:bg-slate-700/60 text-slate-700 dark:text-slate-200 border-slate-300 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700'"
                            title="Filter kantor, jabatan, dan jenis kehadiran">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                            </svg>
                            <span class="lg:hidden xl:inline">Lainnya</span>
                            @if ($advancedFilterCount > 0)
                                <span
                                    class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full text-[10px] font-bold bg-primary-600 text-white tabular-nums">
                                    {{ $advancedFilterCount }}
                                </span>
                            @endif
                        </button>

                        <button type="submit"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 h-[42px] px-4 bg-primary-600 hover:bg-primary-700 active:bg-primary-800 text-white rounded-xl text-xs font-semibold shadow-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            <span>Terapkan</span>
                        </button>
                    </div>
                </div>

                {{-- Filter Lanjutan (Kantor, Jabatan, Jenis Pengajuan) --}}
                <div id="advanced-attendance-filters" x-show="showAdvanced" x-collapse x-cloak
                    class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-700/70">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        <div>
                            <label for="office_id"
                                class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Lokasi Kantor
                            </label>
                            <select id="office_id" name="office_id" @change="$refs.filterForm.submit()"
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/50 dark:bg-slate-900/60 text-slate-800 dark:text-slate-100 text-xs sm:text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition cursor-pointer">
                                <option value="">Semua Kantor</option>
                                @foreach ($offices as $office)
                                    <option value="{{ $office->id }}" @selected($officeId == $office->id)>
                                        {{ strtoupper($office->nama_kantor) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="position_id"
                                class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Jabatan
                            </label>
                            <select id="position_id" name="position_id" @change="$refs.filterForm.submit()"
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/50 dark:bg-slate-900/60 text-slate-800 dark:text-slate-100 text-xs sm:text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition cursor-pointer">
                                <option value="">Semua Jabatan</option>
                                @foreach ($positions as $position)
                                    <option value="{{ $position->id }}" @selected($positionId == $position->id)>
                                        {{ strtoupper($position->nama_jabatan) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="type"
                                class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Jenis Pengajuan
                            </label>
                            <select id="type" name="type" @change="$refs.filterForm.submit()"
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/50 dark:bg-slate-900/60 text-slate-800 dark:text-slate-100 text-xs sm:text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition cursor-pointer">
                                <option value="">Semua Jenis</option>
                                @foreach ($typeLabels as $val => $label)
                                    <option value="{{ $val }}" @selected($type === $val)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Active Filter Chips, Sort & Per Page Selector --}}
                <div
                    class="mt-4 pt-3.5 border-t border-slate-100 dark:border-slate-700/70 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Filter Aktif:</span>

                        @if ($hasAnyFilter)
                            @if (!empty($search))
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-primary-50 dark:bg-primary-500/10 text-primary-700 dark:text-primary-300 border border-primary-200/70 dark:border-primary-500/20">
                                    <span>Cari: <strong>"{{ $search }}"</strong></span>
                                    <a href="{{ route('hrd.kehadiran.index', array_merge(request()->except('search', 'page'))) }}"
                                        class="text-primary-400 hover:text-primary-700 dark:hover:text-primary-200 font-bold"
                                        aria-label="Hapus filter pencarian">&times;</a>
                                </span>
                            @endif

                            @if (!empty($status))
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-amber-50 dark:bg-amber-500/10 text-amber-800 dark:text-amber-300 border border-amber-200/70 dark:border-amber-500/20">
                                    <span>Status: <strong>{{ $statusLabels[$status] ?? $status }}</strong></span>
                                    <a href="{{ route('hrd.kehadiran.index', array_merge(request()->except('status', 'page'))) }}"
                                        class="text-amber-500 hover:text-amber-800 dark:hover:text-amber-200 font-bold"
                                        aria-label="Hapus filter status">&times;</a>
                                </span>
                            @endif

                            @if (!empty($dateFrom) || !empty($dateTo))
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300 border border-sky-200/70 dark:border-sky-500/20">
                                    <span>
                                        Tanggal:
                                        <strong>
                                            {{ $dateFrom ? Carbon::parse($dateFrom)->locale('id')->isoFormat('D MMM YYYY') : 'Awal' }}
                                            –
                                            {{ $dateTo ? Carbon::parse($dateTo)->locale('id')->isoFormat('D MMM YYYY') : 'Sekarang' }}
                                        </strong>
                                    </span>
                                    <a href="{{ route('hrd.kehadiran.index', array_merge(request()->except('date_from', 'date_to', 'page'))) }}"
                                        class="text-sky-400 hover:text-sky-700 dark:hover:text-sky-200 font-bold"
                                        aria-label="Hapus filter tanggal">&times;</a>
                                </span>
                            @endif

                            @if (!empty($officeId))
                                @php $selOffice = $offices->firstWhere('id', $officeId); @endphp
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-500/20">
                                    <span>Kantor:
                                        <strong>{{ $selOffice ? strtoupper($selOffice->nama_kantor) : $officeId }}</strong></span>
                                    <a href="{{ route('hrd.kehadiran.index', array_merge(request()->except('office_id', 'page'))) }}"
                                        class="text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-200 font-bold"
                                        aria-label="Hapus filter kantor">&times;</a>
                                </span>
                            @endif

                            @if (!empty($positionId))
                                @php $selPos = $positions->firstWhere('id', $positionId); @endphp
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-teal-50 dark:bg-teal-500/10 text-teal-700 dark:text-teal-300 border border-teal-200/70 dark:border-teal-500/20">
                                    <span>Jabatan:
                                        <strong>{{ $selPos ? strtoupper($selPos->nama_jabatan) : $positionId }}</strong></span>
                                    <a href="{{ route('hrd.kehadiran.index', array_merge(request()->except('position_id', 'page'))) }}"
                                        class="text-teal-400 hover:text-teal-700 dark:hover:text-teal-200 font-bold"
                                        aria-label="Hapus filter jabatan">&times;</a>
                                </span>
                            @endif

                            @if (!empty($type))
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-purple-50 dark:bg-purple-500/10 text-purple-700 dark:text-purple-300 border border-purple-200/70 dark:border-purple-500/20">
                                    <span>Jenis:
                                        <strong>{{ $typeLabels[$type] ?? $type }}</strong></span>
                                    <a href="{{ route('hrd.kehadiran.index', array_merge(request()->except('type', 'page'))) }}"
                                        class="text-purple-400 hover:text-purple-700 dark:hover:text-purple-200 font-bold"
                                        aria-label="Hapus filter jenis kehadiran">&times;</a>
                                </span>
                            @endif

                            <a href="{{ route('hrd.kehadiran.index') }}"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                Reset Semua
                            </a>
                        @else
                            <span class="text-xs text-slate-400 dark:text-slate-500 italic">
                                Tidak ada filter aktif ({{ strtolower($sortLabels[$sort] ?? 'tanggal terbaru') }}).
                            </span>
                        @endif
                    </div>

                    {{-- Sort & Per Page Selector --}}
                    <div class="flex flex-wrap items-center gap-2 self-start lg:self-auto">
                        <div
                            class="flex items-center gap-1.5 bg-slate-100 dark:bg-slate-700/60 pl-2.5 pr-1 py-1 rounded-xl">
                            <label for="sort"
                                class="text-xs text-slate-500 dark:text-slate-400 font-medium whitespace-nowrap">
                                Urutkan:
                            </label>
                            <select id="sort" name="sort" @change="$refs.filterForm.submit()"
                                class="border-0 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 rounded-lg py-1 pl-2.5 pr-7 text-xs font-semibold shadow-xs focus:ring-2 focus:ring-primary-500 cursor-pointer">
                                @foreach ($sortLabels as $sortVal => $sortLabel)
                                    <option value="{{ $sortVal }}" @selected($sort === $sortVal)>
                                        {{ $sortLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-center gap-1.5 bg-slate-100 dark:bg-slate-700/60 p-1 rounded-xl">
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-medium pl-2 pr-1">
                                Baris:
                            </span>
                            @foreach ([15, 25, 50, 100] as $size)
                                <a href="{{ route('hrd.kehadiran.index', array_merge(request()->query(), ['per_page' => $size, 'page' => 1])) }}"
                                    class="px-2.5 py-1 rounded-lg text-xs font-semibold tabular-nums transition {{ (int) $perPage === $size ? 'bg-white dark:bg-slate-800 text-primary-600 dark:text-primary-400 shadow-xs' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200' }}">
                                    {{ $size }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </form>
        </section>

        {{-- ═══ 3. TABEL DATA REKAP KEHADIRAN ═══ --}}
        <section aria-label="Daftar rekapitulasi pengajuan kehadiran"
            class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/90 dark:border-slate-700/80 shadow-sm overflow-hidden">

            {{-- Table Header Info Bar --}}
            <div
                class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-700/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                        Data Pengajuan Kehadiran
                    </h3>
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300 tabular-nums">
                        {{ number_format($attendanceRequests->total(), 0, ',', '.') }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">
                    @if ($attendanceRequests->total() > 0)
                        Menampilkan <strong
                            class="font-semibold text-slate-700 dark:text-slate-200">{{ $attendanceRequests->firstItem() }}–{{ $attendanceRequests->lastItem() }}</strong>
                        dari <strong
                            class="font-semibold text-slate-700 dark:text-slate-200">{{ number_format($attendanceRequests->total(), 0, ',', '.') }}</strong>
                        pengajuan
                    @else
                        Tidak ada data yang cocok
                    @endif
                </p>
            </div>

            @if ($rows->isEmpty())
                <div class="px-6 py-16 text-center">
                    <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                        <div
                            class="w-14 h-14 rounded-2xl bg-slate-100 dark:bg-slate-700/60 flex items-center justify-center text-slate-400 dark:text-slate-500 mb-3.5">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">
                            {{ $hasAnyFilter ? 'Tidak ada data yang cocok dengan filter' : 'Belum ada data pengajuan kehadiran' }}
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                            {{ $hasAnyFilter ? 'Coba ubah kata kunci pencarian atau reset filter untuk melihat semua data.' : 'Data pengajuan kehadiran karyawan akan muncul di sini.' }}
                        </p>
                        @if ($hasAnyFilter)
                            <a href="{{ route('hrd.kehadiran.index') }}"
                                class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition shadow-xs">
                                Reset Filter
                            </a>
                        @endif
                    </div>
                </div>
            @else
                {{-- Desktop Table (lg+) --}}
                <div class="hidden lg:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700/80 text-sm">
                        <thead>
                            <tr
                                class="bg-slate-50/90 dark:bg-slate-900/50 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                                <th scope="col" class="px-5 py-3.5">Pemohon</th>
                                <th scope="col" class="px-4 py-3.5">Jenis &amp; Detail</th>
                                <th scope="col" class="px-4 py-3.5">
                                    @php
                                        $nextDateSort = $sort === 'date_desc' ? 'date_asc' : 'date_desc';
                                    @endphp
                                    <a href="{{ route('hrd.kehadiran.index', array_merge(request()->query(), ['sort' => $nextDateSort, 'page' => 1])) }}"
                                        class="inline-flex items-center gap-1 group hover:text-primary-600 dark:hover:text-primary-400 transition-colors"
                                        title="{{ $sort === 'date_desc' ? 'Diurutkan dari tanggal terbaru (klik untuk terlama)' : 'Klik untuk urutkan dari tanggal terbaru' }}">
                                        <span>Tanggal &amp; Jam</span>
                                        @if ($sort === 'date_desc')
                                            <svg class="w-3.5 h-3.5 text-primary-600 dark:text-primary-400"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        @elseif ($sort === 'date_asc')
                                            <svg class="w-3.5 h-3.5 text-primary-600 dark:text-primary-400"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    stroke-width="2.5" d="M5 15l7-7 7 7" />
                                            </svg>
                                        @else
                                            <svg class="w-3.5 h-3.5 text-slate-400 opacity-60 group-hover:opacity-100"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                                            </svg>
                                        @endif
                                    </a>
                                </th>
                                <th scope="col" class="px-4 py-3.5">Alasan &amp; Catatan</th>
                                <th scope="col" class="px-4 py-3.5">Status</th>
                                <th scope="col" class="px-4 py-3.5">Atasan</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Bukti &amp; Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 bg-white dark:bg-slate-800">
                            @foreach ($rows as $row)
                                <tr class="hover:bg-slate-50/90 dark:hover:bg-slate-700/35 transition-colors">
                                    {{-- Pemohon --}}
                                    <td class="px-5 py-3.5 align-top">
                                        <div class="flex items-start gap-3 min-w-[200px]">
                                            <div class="w-9 h-9 rounded-full border flex items-center justify-center text-xs font-bold flex-shrink-0 {{ $row['palette'] }}"
                                                aria-hidden="true">
                                                {{ $row['initials'] }}
                                            </div>
                                            <div class="min-w-0">
                                                <div
                                                    class="font-semibold text-slate-900 dark:text-slate-100 leading-snug">
                                                    {{ $row['empName'] }}
                                                </div>
                                                <div
                                                    class="mt-0.5 flex items-center flex-wrap gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                                    <span
                                                        class="font-mono px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-700/70 text-slate-600 dark:text-slate-300">
                                                        {{ $row['empNik'] }}
                                                    </span>
                                                    <span aria-hidden="true">&middot;</span>
                                                    <span class="truncate max-w-[140px]"
                                                        title="{{ $row['empPosition'] }}">
                                                        {{ $row['empPosition'] }}
                                                    </span>
                                                </div>
                                                <div class="mt-0.5 text-[11px] text-slate-400 dark:text-slate-500 truncate max-w-[210px]"
                                                    title="{{ $row['empOffice'] }}">
                                                    {{ $row['empOffice'] }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Jenis & Detail --}}
                                    <td class="px-4 py-3.5 align-top">
                                        <div class="min-w-[150px] max-w-[190px]">
                                            <div class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                                {{ $row['typeLabel'] }}
                                            </div>
                                            @if ($row['updateTypeLabel'])
                                                <div class="mt-1">
                                                    <span
                                                        class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/80 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800/60">
                                                        {{ $row['updateTypeLabel'] }}
                                                    </span>
                                                </div>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- Tanggal & Jam --}}
                                    <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                        <div class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                            {{ $row['dateFormatted'] }}
                                        </div>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                            @if ($row['startTime'])
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold font-mono bg-emerald-50 text-emerald-700 border border-emerald-200/70 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                    In {{ $row['startTime'] }}
                                                </span>
                                            @endif
                                            @if ($row['endTime'])
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold font-mono bg-rose-50 text-rose-700 border border-rose-200/70 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                                                    Out {{ $row['endTime'] }}
                                                </span>
                                            @endif
                                            @if (!$row['startTime'] && !$row['endTime'])
                                                <span class="text-xs text-slate-400 dark:text-slate-500">—</span>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- Alasan & Catatan --}}
                                    <td class="px-4 py-3.5 align-top max-w-[240px]">
                                        <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2 break-words leading-relaxed"
                                            title="{{ $row['reason'] }}">
                                            {{ $row['reason'] ?: '—' }}
                                        </p>
                                        @if ($row['approvalNote'])
                                            <p class="mt-1 text-[11px] text-emerald-700 dark:text-emerald-400 line-clamp-1"
                                                title="{{ $row['approvalNote'] }}">
                                                ✓ {{ $row['approvalNote'] }}
                                            </p>
                                        @endif
                                        @if ($row['rejectionReason'])
                                            <p class="mt-1 text-[11px] text-rose-700 dark:text-rose-400 line-clamp-1"
                                                title="{{ $row['rejectionReason'] }}">
                                                ✗ {{ $row['rejectionReason'] }}
                                            </p>
                                        @endif
                                    </td>

                                    {{-- Status --}}
                                    <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                        @if ($row['statusKey'] === 'approved')
                                            <span
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/80 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"
                                                    aria-hidden="true"></span>
                                                {{ $row['statusLabel'] }}
                                            </span>
                                        @elseif ($row['statusKey'] === 'rejected')
                                            <span
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"
                                                    aria-hidden="true"></span>
                                                {{ $row['statusLabel'] }}
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200/80 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"
                                                    aria-hidden="true"></span>
                                                {{ $row['statusLabel'] }}
                                            </span>
                                        @endif
                                        @if ($row['actionAtLabel'])
                                            <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                                                {{ $row['actionAtLabel'] }}
                                            </p>
                                        @endif
                                    </td>

                                    {{-- Atasan --}}
                                    <td class="px-4 py-3.5 align-top max-w-[180px]">
                                        <div class="text-xs font-medium text-slate-700 dark:text-slate-200 truncate"
                                            title="{{ $row['approverName'] }}">
                                            {{ $row['approverName'] }}
                                        </div>
                                        @if ($row['delegatedByName'])
                                            <div class="mt-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/50 text-[10px] font-semibold text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60"
                                                title="Diproses oleh {{ $row['delegatedByName'] }} (delegasi)">
                                                <span>Delegasi: {{ $row['delegatedByName'] }}</span>
                                            </div>
                                        @endif
                                    </td>

                                    {{-- Bukti & Detail --}}
                                    <td class="px-5 py-3.5 align-top whitespace-nowrap text-right">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            @if ($row['proofUrl'])
                                                <button type="button"
                                                    @click="openLightbox(@js($row['proofUrl']), @js($row['empName']), $el)"
                                                    title="Lihat bukti foto"
                                                    aria-label="Lihat bukti foto {{ $row['empName'] }}"
                                                    class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-100 dark:bg-blue-950/50 dark:text-blue-300 dark:hover:bg-blue-900/60 border border-blue-200/80 dark:border-blue-800/60 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                    </svg>
                                                </button>
                                            @endif

                                            <button type="button"
                                                @click="openDetail(@js($row['detailPayload']), $el)"
                                                aria-label="Lihat detail pengajuan {{ $row['empName'] }}"
                                                class="inline-flex items-center gap-1 px-2.5 h-8 rounded-xl bg-slate-100 hover:bg-slate-200/80 dark:bg-slate-700/70 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                                                <span>Detail</span>
                                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none"
                                                    stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2" d="M9 5l7 7-7 7" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile & Tablet Card List (< lg) --}}
                <div class="lg:hidden divide-y divide-slate-100 dark:divide-slate-700/70">
                    @foreach ($rows as $row)
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-full border flex items-center justify-center text-xs font-bold flex-shrink-0 {{ $row['palette'] }}"
                                        aria-hidden="true">
                                        {{ $row['initials'] }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate">
                                            {{ $row['empName'] }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                            <span class="font-mono">{{ $row['empNik'] }}</span> ·
                                            {{ $row['empPosition'] }}
                                        </p>
                                        <p class="text-[11px] text-slate-400 dark:text-slate-500 truncate">
                                            {{ $row['empOffice'] }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex-shrink-0">
                                    @if ($row['statusKey'] === 'approved')
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/80 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60">
                                            {{ $row['statusLabel'] }}
                                        </span>
                                    @elseif ($row['statusKey'] === 'rejected')
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60">
                                            {{ $row['statusLabel'] }}
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200/80 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60">
                                            {{ $row['statusLabel'] }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div
                                class="rounded-xl bg-slate-50 dark:bg-slate-700/40 p-3 text-xs space-y-1.5 border border-slate-100 dark:border-slate-700">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="font-semibold text-slate-800 dark:text-slate-100">
                                        {{ $row['typeLabel'] }}
                                    </span>
                                    @if ($row['updateTypeLabel'])
                                        <span
                                            class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/80 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800/60">
                                            {{ $row['updateTypeLabel'] }}
                                        </span>
                                    @endif
                                </div>
                                <div
                                    class="flex items-center flex-wrap gap-2 text-slate-700 dark:text-slate-200 font-medium">
                                    <span>{{ $row['dateFormatted'] }}</span>
                                    @if ($row['startTime'])
                                        <span
                                            class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 font-mono text-[11px]">
                                            In {{ $row['startTime'] }}
                                        </span>
                                    @endif
                                    @if ($row['endTime'])
                                        <span
                                            class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300 font-mono text-[11px]">
                                            Out {{ $row['endTime'] }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Atasan: <strong
                                        class="font-medium text-slate-700 dark:text-slate-200">{{ $row['approverName'] }}</strong>
                                    @if ($row['delegatedByName'])
                                        <span class="text-indigo-600 dark:text-indigo-300 font-medium">
                                            · Delegasi: {{ $row['delegatedByName'] }}
                                        </span>
                                    @endif
                                </div>
                                @if ($row['reason'])
                                    <p
                                        class="text-slate-600 dark:text-slate-300 line-clamp-2 pt-1 border-t border-slate-200/70 dark:border-slate-600/50">
                                        {{ $row['reason'] }}
                                    </p>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($row['proofUrl'])
                                    <button type="button"
                                        @click="openLightbox(@js($row['proofUrl']), @js($row['empName']), $el)"
                                        class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-100 dark:bg-blue-950/50 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800/60 text-xs font-semibold transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        Bukti
                                    </button>
                                @endif
                                <button type="button" @click="openDetail(@js($row['detailPayload']), $el)"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-700/70 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition">
                                    Lihat Detail Lengkap
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($attendanceRequests->hasPages())
                <div
                    class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/80">
                    {{ $attendanceRequests->links() }}
                </div>
            @endif
        </section>

        {{-- ═══ 4. MODAL DETAIL PENGAJUAN KEHADIRAN ═══ --}}
        <div x-show="detailOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="attendance-detail-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0">

            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="closeDetail()"></div>

            <div x-show="detailOpen" x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0" x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                class="relative bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full max-w-lg overflow-hidden">

                <div
                    class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between gap-3">
                    <div>
                        <h3 id="attendance-detail-title"
                            class="text-base font-bold text-slate-900 dark:text-slate-100">
                            Detail Pengajuan Kehadiran
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"
                            x-text="detail ? 'Diajukan pada ' + detail.createdAt : ''"></p>
                    </div>
                    <button type="button" x-ref="detailCloseBtn" @click="closeDetail()"
                        aria-label="Tutup modal detail"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-700 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <template x-if="detail">
                    <div class="p-6 space-y-4 text-sm max-h-[75vh] overflow-y-auto">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-base font-bold text-slate-900 dark:text-slate-100"
                                    x-text="detail.employee"></p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    <span class="font-mono" x-text="detail.nik"></span>
                                    <span> · </span>
                                    <span x-text="detail.position"></span>
                                </p>
                                <p class="text-xs text-slate-400 dark:text-slate-500" x-text="detail.office"></p>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-semibold border inline-block"
                                    :class="{
                                        'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60': detail
                                            .status === 'approved',
                                        'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60': detail
                                            .status === 'rejected',
                                        'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60': detail
                                            .status === 'pending',
                                    }"
                                    x-text="detail.statusLabel"></span>
                                <p x-show="detail.actionAtLabel"
                                    class="mt-1 text-[11px] text-slate-400 dark:text-slate-500"
                                    x-text="detail.actionAtLabel"></p>
                            </div>
                        </div>

                        <div
                            class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 p-4 border border-slate-100 dark:border-slate-700/80 text-xs">
                            <div>
                                <span
                                    class="text-slate-400 dark:text-slate-500 uppercase tracking-wider font-semibold text-[10px]">Jenis
                                    Pengajuan</span>
                                <p class="mt-0.5 font-semibold text-slate-800 dark:text-slate-200"
                                    x-text="detail.typeLabel"></p>
                                <p x-show="detail.updateTypeLabel"
                                    class="mt-1 inline-flex items-center px-2 py-0.5 rounded bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300 text-[11px] font-semibold"
                                    x-text="detail.updateTypeLabel"></p>
                            </div>
                            <div>
                                <span
                                    class="text-slate-400 dark:text-slate-500 uppercase tracking-wider font-semibold text-[10px]">Tanggal
                                    &amp; Jam</span>
                                <p class="mt-0.5 font-semibold text-slate-800 dark:text-slate-200"
                                    x-text="detail.date"></p>
                                <div class="mt-1 flex flex-wrap gap-1.5">
                                    <span x-show="detail.startTime"
                                        class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 font-mono text-[11px]"
                                        x-text="'In ' + detail.startTime"></span>
                                    <span x-show="detail.endTime"
                                        class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300 font-mono text-[11px]"
                                        x-text="'Out ' + detail.endTime"></span>
                                </div>
                            </div>
                            <div class="sm:col-span-2 pt-2 border-t border-slate-200/60 dark:border-slate-700/60">
                                <span
                                    class="text-slate-400 dark:text-slate-500 uppercase tracking-wider font-semibold text-[10px]">Atasan
                                    Penyetuju</span>
                                <p class="mt-0.5 font-medium text-slate-700 dark:text-slate-300"
                                    x-text="detail.approver"></p>
                                <p x-show="detail.delegatedBy"
                                    class="mt-0.5 text-[11px] text-indigo-600 dark:text-indigo-300 font-medium"
                                    x-text="'Diproses oleh ' + detail.delegatedBy + ' (delegasi)'"></p>
                            </div>
                        </div>

                        <div>
                            <span
                                class="text-slate-400 dark:text-slate-500 uppercase tracking-wider font-semibold text-[10px]">Alasan
                                Lengkap</span>
                            <p class="mt-1 text-xs sm:text-sm text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line break-words bg-slate-50/60 dark:bg-slate-900/40 rounded-xl p-3.5 border border-slate-100 dark:border-slate-700/70"
                                x-text="detail.reason"></p>
                        </div>

                        <template x-if="detail.approvalNote">
                            <div
                                class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/60 p-3 text-xs text-emerald-800 dark:text-emerald-200">
                                <span class="font-semibold">Catatan Persetujuan:</span>
                                <span x-text="detail.approvalNote"></span>
                            </div>
                        </template>

                        <template x-if="detail.rejectionReason">
                            <div
                                class="rounded-xl bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200/70 dark:border-rose-800/60 p-3 text-xs text-rose-800 dark:text-rose-200">
                                <span class="font-semibold">Alasan Penolakan:</span>
                                <span x-text="detail.rejectionReason"></span>
                            </div>
                        </template>

                        <template x-if="detail.proofUrl">
                            <div class="flex items-center justify-between gap-3 pt-1">
                                <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Lampiran
                                    Bukti</span>
                                <button type="button"
                                    @click="let url = detail.proofUrl; let emp = detail.employee; closeDetail(); openLightbox(url, emp, null)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-100 dark:bg-blue-950/50 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-xs font-semibold transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    Lihat Lampiran Foto
                                </button>
                            </div>
                        </template>
                    </div>
                </template>

                <div
                    class="px-6 py-3.5 bg-slate-50 dark:bg-slate-800/70 border-t border-slate-100 dark:border-slate-700 flex justify-end">
                    <button type="button" @click="closeDetail()"
                        class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-600 transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        {{-- ═══ 5. LIGHTBOX BUKTI FOTO ═══ --}}
        <div x-show="lightboxOpen" x-cloak role="dialog" aria-modal="true"
            aria-labelledby="attendance-lightbox-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0">

            <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-sm" @click="closeLightbox()"></div>

            <div
                class="relative max-w-3xl w-full bg-slate-900 rounded-2xl border border-slate-700/80 shadow-2xl overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-800 flex items-center justify-between gap-3">
                    <h3 id="attendance-lightbox-title"
                        class="text-xs sm:text-sm font-semibold text-slate-100 truncate"
                        x-text="'Bukti Lampiran — ' + lightboxName"></h3>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <a :href="lightboxUrl" target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-medium text-slate-200 transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                            Buka Tab Baru
                        </a>
                        <button type="button" x-ref="lightboxCloseBtn" @click="closeLightbox()"
                            aria-label="Tutup pratinjau foto"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="p-4 flex items-center justify-center bg-slate-950/60">
                    <img :src="lightboxUrl" :alt="'Bukti lampiran kehadiran ' + lightboxName"
                        class="max-h-[75vh] w-auto object-contain rounded-xl">
                </div>
            </div>
        </div>
    </div>

    <x-toast-notification />

    <script>
        function attendanceReportPage(config) {
            return {
                showAdvanced: Boolean(config.initialAdvanced),
                search: config.initialSearch || '',
                dateFrom: config.initialDateFrom || '',
                dateTo: config.initialDateTo || '',

                detailOpen: false,
                detail: null,
                lightboxOpen: false,
                lightboxUrl: '',
                lightboxName: '',
                lastTrigger: null,

                init() {
                    this.$watch('dateFrom', (val) => {
                        if (val && this.dateTo && this.dateTo < val) {
                            this.dateTo = val;
                        }
                    });
                },

                openDetail(payload, triggerEl) {
                    this.detail = payload;
                    this.lastTrigger = triggerEl || document.activeElement;
                    this.detailOpen = true;
                    this.$nextTick(() => this.$refs.detailCloseBtn?.focus());
                },

                closeDetail() {
                    this.detailOpen = false;
                    this.$nextTick(() => this.lastTrigger?.focus?.());
                },

                openLightbox(url, name, triggerEl) {
                    this.lightboxUrl = url;
                    this.lightboxName = name || '';
                    if (triggerEl) this.lastTrigger = triggerEl;
                    this.lightboxOpen = true;
                    this.$nextTick(() => this.$refs.lightboxCloseBtn?.focus());
                },

                closeLightbox() {
                    this.lightboxOpen = false;
                    this.lightboxUrl = '';
                    this.$nextTick(() => this.lastTrigger?.focus?.());
                },

                handleEscape() {
                    if (this.lightboxOpen) {
                        this.closeLightbox();
                    } else if (this.detailOpen) {
                        this.closeDetail();
                    }
                },
            };
        }
    </script>
</x-app-layout>
