@php
    use App\Models\ApprovalDelegation;
    use Carbon\Carbon;

    $today = Carbon::today();
    $activeDelegations = $current->filter(fn($d) => $d->status($today) === ApprovalDelegation::STATUS_ACTIVE)->values();
    $scheduledDelegations = $current
        ->filter(fn($d) => $d->status($today) === ApprovalDelegation::STATUS_SCHEDULED)
        ->values();
    $activeDelegation = $activeDelegations->first();
    $nextScheduled = $scheduledDelegations->first();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2
                    class="border-l-4 border-primary-700 pl-4 font-bold text-xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Delegasi Approval') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 pl-4">
                    Delegasikan wewenang persetujuan anda saat sedang dinas luar daerah atau berhalangan.
                </p>
            </div>
            <div class="flex justify-start sm:justify-end pl-4 sm:pl-0">
                <a href="{{ route('delegation.create') }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-primary-600 border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-wider hover:bg-primary-700 active:bg-primary-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-800 transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Buat Delegasi
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6" x-data="{
        confirmRevoke: false,
        submitting: false,
        revokeUrl: '',
        selectedName: '',
        selectedPeriod: '',
        lastTrigger: null,
        showGuide: false,
        openRevokeModal(url, name, period, triggerEl) {
            this.revokeUrl = url;
            this.selectedName = name;
            this.selectedPeriod = period;
            this.lastTrigger = triggerEl || document.activeElement;
            this.submitting = false;
            this.confirmRevoke = true;
            this.$nextTick(() => this.$refs.cancelBtn?.focus());
        },
        closeRevokeModal() {
            if (this.submitting) return;
            this.confirmRevoke = false;
            this.$nextTick(() => this.lastTrigger?.focus?.());
        }
    }" @keydown.escape.window="if (confirmRevoke) closeRevokeModal()">

        {{-- Ringkasan Status Delegasi --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            {{-- Sedang Aktif --}}
            <div
                class="bg-white dark:bg-slate-800 rounded-xl border {{ $activeDelegation ? 'border-emerald-200 dark:border-emerald-800/70' : 'border-gray-200 dark:border-slate-700' }} px-4 py-3.5 flex items-center gap-3.5 shadow-sm">
                <div
                    class="w-11 h-11 rounded-xl {{ $activeDelegation ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400' : 'bg-gray-100 dark:bg-slate-700/70 text-gray-400 dark:text-gray-500' }} flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span
                            class="text-xl font-bold tabular-nums leading-none {{ $activeDelegation ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-900 dark:text-gray-100' }}">
                            {{ $activeDelegations->count() }}
                        </span>
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">Sedang Aktif</span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                        @if ($activeDelegation)
                            Kepada {{ ucwords($activeDelegation->delegate?->name ?? '-') }} s/d
                            {{ $activeDelegation->end_date->copy()->locale('id')->isoFormat('D MMM') }}
                        @else
                            Tidak ada delegasi berjalan
                        @endif
                    </p>
                </div>
            </div>

            {{-- Terjadwal --}}
            <div
                class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 px-4 py-3.5 flex items-center gap-3.5 shadow-sm">
                <div
                    class="w-11 h-11 rounded-xl bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="text-xl font-bold text-sky-600 dark:text-sky-400 tabular-nums leading-none">
                            {{ $scheduledDelegations->count() }}
                        </span>
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">Terjadwal</span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                        @if ($nextScheduled)
                            Mulai {{ $nextScheduled->start_date->copy()->locale('id')->isoFormat('D MMM YYYY') }}
                        @else
                            Belum ada jadwal mendatang
                        @endif
                    </p>
                </div>
            </div>

            {{-- Total Riwayat --}}
            <div
                class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 px-4 py-3.5 flex items-center gap-3.5 shadow-sm">
                <div
                    class="w-11 h-11 rounded-xl bg-primary-50 dark:bg-primary-950/40 text-primary-600 dark:text-primary-400 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="text-xl font-bold text-gray-900 dark:text-gray-100 tabular-nums leading-none">
                            {{ $history->total() }}
                        </span>
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">Riwayat</span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                        Delegasi berakhir atau dicabut
                    </p>
                </div>
            </div>
        </div>

        {{-- Info Mekanisme Delegasi --}}
        <div class="rounded-xl border border-blue-200/80 bg-blue-50/80 dark:border-blue-800/60 dark:bg-blue-950/30 p-4">
            <div class="flex items-start gap-3">
                <div
                    class="flex-shrink-0 w-8 h-8 rounded-lg bg-blue-100 dark:bg-blue-900/60 text-blue-600 dark:text-blue-300 flex items-center justify-center mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-blue-900 dark:text-blue-200">
                            Bagaimana Delegasi Approval Bekerja ?
                        </h3>
                        <button type="button" @click="showGuide = !showGuide" :aria-expanded="showGuide.toString()"
                            class="text-xs font-semibold text-blue-700 dark:text-blue-300 hover:text-blue-900 dark:hover:text-blue-100 inline-flex items-center gap-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded-md px-1.5 py-0.5 transition">
                            <span x-text="showGuide ? 'Tutup detail' : 'Lihat detail'"></span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200"
                                :class="{ 'rotate-180': showGuide }" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                    </div>
                    <p class="text-xs sm:text-sm text-blue-800/90 dark:text-blue-200/80 mt-0.5 leading-relaxed">
                        Penerima delegasi dapat <strong class="font-semibold">menyetujui, menolak, atau meminta
                            revisi</strong>
                        pengajuan izin/cuti &amp; kehadiran yang ditujukan kepada anda selama periode berlaku.
                    </p>

                    <div x-show="showGuide" x-collapse x-cloak
                        class="mt-3 pt-3 border-t border-blue-200/70 dark:border-blue-800/50 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs text-blue-800 dark:text-blue-200/90">
                        <div class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Anda tetap dapat memproses persetujuan sendiri kapan saja.</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Setiap tindakan penerima tercatat resmi <em>atas nama anda</em>.</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Berakhir otomatis pada tanggal selesai, atau langsung saat dicabut.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bagian 1: Berjalan dan Terjadwal --}}
        <section aria-labelledby="heading-current-delegations"
            class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 overflow-hidden">
            <div
                class="px-5 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span
                        class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center flex-shrink-0"
                        aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h3 id="heading-current-delegations"
                            class="text-sm font-bold text-gray-900 dark:text-gray-100">
                            Berjalan dan Terjadwal
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                            Delegasi yang sedang berlaku saat ini atau dijadwalkan mendatang
                        </p>
                    </div>
                </div>
                <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-gray-300 tabular-nums flex-shrink-0">
                    {{ $current->count() }}
                </span>
            </div>

            @include('delegations._table', [
                'items' => $current,
                'canRevoke' => true,
                'showCreateCta' => true,
                'emptyText' => 'Belum ada delegasi aktif atau terjadwal',
                'emptyHint' =>
                    'Buat delegasi saat anda akan dinas luar daerah agar proses approval tetap berjalan lancar.',
            ])
        </section>

        {{-- Bagian 2: Riwayat --}}
        <section aria-labelledby="heading-history-delegations"
            class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 overflow-hidden">
            <div
                class="px-5 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span
                        class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center flex-shrink-0"
                        aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h3 id="heading-history-delegations"
                            class="text-sm font-bold text-gray-900 dark:text-gray-100">
                            Riwayat Delegasi
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                            Catatan delegasi yang telah melewati masa berlaku atau dicabut
                        </p>
                    </div>
                </div>
                <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-gray-300 tabular-nums flex-shrink-0">
                    {{ $history->total() }}
                </span>
            </div>

            @include('delegations._table', [
                'items' => $history,
                'canRevoke' => false,
                'showCreateCta' => false,
                'emptyText' => 'Belum ada riwayat delegasi',
                'emptyHint' =>
                    'Riwayat delegasi yang sudah berakhir atau dicabut akan tersimpan otomatis di sini.',
            ])

            @if ($history->hasPages())
                <div
                    class="px-5 py-3.5 bg-gray-50/70 dark:bg-slate-700/30 border-t border-gray-100 dark:border-slate-700">
                    {{ $history->links() }}
                </div>
            @endif
        </section>

        {{-- Modal Konfirmasi Cabut Delegasi --}}
        <div x-show="confirmRevoke" x-cloak role="dialog" aria-modal="true" aria-labelledby="revoke-modal-title"
            aria-describedby="revoke-modal-desc" class="fixed inset-0 z-50 flex items-center justify-center p-4"
            x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">

            <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeRevokeModal()"></div>

            <div class="relative bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border border-gray-100 dark:border-slate-700 w-full max-w-md overflow-hidden"
                x-show="confirmRevoke" x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0" x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2">
                <div class="h-1.5 bg-rose-600 w-full"></div>

                <div class="p-6">
                    <div class="flex items-start gap-4">
                        <div
                            class="flex-shrink-0 w-11 h-11 rounded-xl bg-rose-100 dark:bg-rose-950 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h2 id="revoke-modal-title" class="text-base font-bold text-gray-900 dark:text-gray-100">
                                Cabut Delegasi Approval?
                            </h2>
                            <p id="revoke-modal-desc"
                                class="mt-1.5 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                                Anda akan mencabut delegasi kepada
                                <strong class="font-semibold text-gray-900 dark:text-white"
                                    x-text="selectedName"></strong>
                                (<span class="font-medium" x-text="selectedPeriod"></span>).
                                Penerima akan langsung kehilangan hak memproses approval atas nama anda.
                            </p>
                        </div>
                    </div>

                    <form :action="revokeUrl" method="POST" @submit="submitting = true"
                        class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                        @csrf
                        @method('PATCH')
                        <button type="button" x-ref="cancelBtn" @click="closeRevokeModal()" :disabled="submitting"
                            class="px-4 py-2.5 rounded-xl border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-slate-600 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-60">
                            Batal
                        </button>
                        <button type="submit" :disabled="submitting"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 active:bg-rose-800 text-white text-xs font-semibold transition shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 disabled:opacity-60 disabled:cursor-not-allowed">
                            <svg x-show="submitting" x-cloak class="w-3.5 h-3.5 animate-spin" fill="none"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                    stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="submitting ? 'Mencabut...' : 'Ya, Cabut Delegasi'"></span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <x-toast-notification />
</x-app-layout>
