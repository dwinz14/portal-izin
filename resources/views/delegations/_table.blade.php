@php
    use App\Models\ApprovalDelegation;
    use Carbon\Carbon;

    $today = Carbon::today();

    $statusConfig = [
        ApprovalDelegation::STATUS_ACTIVE => [
            'label' => 'Aktif',
            'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60',
            'dot' => 'bg-emerald-500',
            'pulse' => true,
        ],
        ApprovalDelegation::STATUS_SCHEDULED => [
            'label' => 'Terjadwal',
            'badge' => 'bg-sky-50 text-sky-700 border-sky-200/80 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800/60',
            'dot' => 'bg-sky-500',
            'pulse' => false,
        ],
        ApprovalDelegation::STATUS_ENDED => [
            'label' => 'Berakhir',
            'badge' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-700/70 dark:text-slate-300 dark:border-slate-600',
            'dot' => 'bg-slate-400 dark:bg-slate-500',
            'pulse' => false,
        ],
        ApprovalDelegation::STATUS_REVOKED => [
            'label' => 'Dicabut',
            'badge' => 'bg-rose-50 text-rose-700 border-rose-200/80 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60',
            'dot' => 'bg-rose-500',
            'pulse' => false,
        ],
    ];

    $getInitials = static function (?string $name): string {
        $words = preg_split('/\s+/', trim((string) $name)) ?: [];
        $initials = collect($words)
            ->filter()
            ->take(2)
            ->map(fn($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : '?';
    };

    $getTimeHint = static function (ApprovalDelegation $item, string $status) use ($today): ?string {
        if ($status === ApprovalDelegation::STATUS_ACTIVE) {
            $daysLeft = (int) $today->diffInDays($item->end_date);
            if ($daysLeft === 0) {
                return 'Berakhir hari ini';
            }

            return 'Sisa ' . $daysLeft . ' hari lagi';
        }

        if ($status === ApprovalDelegation::STATUS_SCHEDULED) {
            $daysUntil = (int) $today->diffInDays($item->start_date);
            if ($daysUntil === 1) {
                return 'Mulai besok';
            }

            return 'Mulai ' . $daysUntil . ' hari lagi';
        }

        if ($status === ApprovalDelegation::STATUS_REVOKED && $item->revoked_at) {
            return 'Dicabut ' . $item->revoked_at->copy()->locale('id')->isoFormat('D MMM YYYY, HH:mm');
        }

        return null;
    };
@endphp

@if ($items->isEmpty())
    <div class="px-6 py-14 text-center">
        <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
            <div
                class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-slate-700/60 flex items-center justify-center text-gray-400 dark:text-gray-500 mb-3.5">
                @if ($canRevoke)
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                @else
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                @endif
            </div>
            <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $emptyText }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">
                {{ $emptyHint ?? 'Data delegasi akan muncul di sini setelah Anda membuatnya.' }}
            </p>
            @if (!empty($showCreateCta))
                <a href="{{ route('delegation.create') }}"
                    class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-xl text-xs font-semibold transition shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-800">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Buat Delegasi Baru
                </a>
            @endif
        </div>
    </div>
@else
    {{-- Desktop & Tablet Table View --}}
    <div class="hidden md:block overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-slate-700">
            <thead>
                <tr class="bg-gray-50/80 dark:bg-slate-700/40">
                    <th scope="col"
                        class="px-5 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        Status
                    </th>
                    <th scope="col"
                        class="px-5 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        Penerima Delegasi
                    </th>
                    <th scope="col"
                        class="px-5 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        Periode
                    </th>
                    <th scope="col"
                        class="px-4 py-3.5 text-center text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        Durasi
                    </th>
                    <th scope="col"
                        class="px-5 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        Alasan
                    </th>
                    @if ($canRevoke)
                        <th scope="col"
                            class="px-5 py-3.5 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Aksi
                        </th>
                    @endif
                </tr>
            </thead>
            <tbody class="bg-white dark:bg-slate-800 divide-y divide-gray-100 dark:divide-slate-700/60">
                @foreach ($items as $item)
                    @php
                        $status = $item->status($today);
                        $cfg = $statusConfig[$status] ?? $statusConfig[ApprovalDelegation::STATUS_ENDED];
                        $delegateName = ucwords($item->delegate?->name ?? '-');
                        $positionName = strtoupper($item->delegate?->position?->nama_jabatan ?? 'Tanpa Jabatan');
                        $initials = $getInitials($item->delegate?->name);
                        $durationDays = (int) $item->start_date->diffInDays($item->end_date) + 1;
                        $periodLabel = $item->start_date->copy()->locale('id')->isoFormat('D MMM YYYY')
                            . ' – '
                            . $item->end_date->copy()->locale('id')->isoFormat('D MMM YYYY');
                        $timeHint = $getTimeHint($item, $status);
                        $isActiveRow = $status === ApprovalDelegation::STATUS_ACTIVE;
                    @endphp
                    <tr
                        class="transition-colors {{ $isActiveRow ? 'bg-emerald-50/30 dark:bg-emerald-950/10 hover:bg-emerald-50/60 dark:hover:bg-emerald-950/20' : 'hover:bg-slate-50/80 dark:hover:bg-slate-700/40' }}">
                        {{-- Status --}}
                        <td class="px-5 py-4 whitespace-nowrap align-top">
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold border {{ $cfg['badge'] }}">
                                <span class="relative flex h-2 w-2" aria-hidden="true">
                                    @if ($cfg['pulse'])
                                        <span
                                            class="animate-ping motion-reduce:animate-none absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                    @endif
                                    <span class="relative inline-flex rounded-full h-2 w-2 {{ $cfg['dot'] }}"></span>
                                </span>
                                {{ $cfg['label'] }}
                            </span>
                            @if ($status === ApprovalDelegation::STATUS_REVOKED && $timeHint)
                                <p class="mt-1 text-[11px] text-gray-400 dark:text-gray-500">
                                    {{ $timeHint }}
                                </p>
                            @endif
                        </td>

                        {{-- Penerima Delegasi --}}
                        <td class="px-5 py-4 align-top">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="flex-shrink-0 w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold
                                    {{ $isActiveRow
                                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300 ring-2 ring-emerald-200 dark:ring-emerald-800/60'
                                        : 'bg-primary-50 text-primary-700 dark:bg-primary-900/40 dark:text-primary-300' }}"
                                    aria-hidden="true">
                                    {{ $initials }}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate">
                                            {{ $delegateName }}
                                        </span>
                                        @if ($item->delegate?->trashed())
                                            <span
                                                class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
                                                Dihapus
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate mt-0.5">
                                        {{ $positionName }}
                                    </p>
                                </div>
                            </div>
                        </td>

                        {{-- Periode --}}
                        <td class="px-5 py-4 whitespace-nowrap align-top">
                            <div class="flex items-center gap-1.5 text-sm font-medium text-gray-800 dark:text-gray-200">
                                <svg class="w-4 h-4 text-gray-400 dark:text-gray-500 flex-shrink-0" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>{{ $periodLabel }}</span>
                            </div>
                            @if ($status !== ApprovalDelegation::STATUS_REVOKED && $timeHint)
                                <p
                                    class="mt-1 text-[11px] font-medium pl-[22px] {{ $isActiveRow ? 'text-emerald-600 dark:text-emerald-400' : 'text-sky-600 dark:text-sky-400' }}">
                                    {{ $timeHint }}
                                </p>
                            @endif
                        </td>

                        {{-- Durasi --}}
                        <td class="px-4 py-4 whitespace-nowrap text-center align-top">
                            <span
                                class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-semibold bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-gray-200 tabular-nums">
                                {{ $durationDays }} hari
                            </span>
                        </td>

                        {{-- Alasan --}}
                        <td class="px-5 py-4 text-sm text-gray-600 dark:text-gray-300 max-w-xs align-top">
                            @if ($item->reason)
                                <p class="line-clamp-2 break-words" title="{{ $item->reason }}">
                                    {{ $item->reason }}
                                </p>
                            @else
                                <span class="text-gray-400 dark:text-gray-500 text-xs italic">Tidak ada keterangan</span>
                            @endif
                        </td>

                        {{-- Aksi --}}
                        @if ($canRevoke)
                            <td class="px-5 py-4 whitespace-nowrap text-right align-top">
                                <button type="button"
                                    @click="openRevokeModal('{{ route('delegation.revoke', $item) }}', @js($delegateName), @js($periodLabel), $el)"
                                    aria-label="Cabut delegasi untuk {{ $delegateName }}"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-900/60 border border-rose-200 dark:border-rose-800/60 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                    </svg>
                                    Cabut
                                </button>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Mobile Card List View --}}
    <div class="md:hidden divide-y divide-gray-100 dark:divide-slate-700/70">
        @foreach ($items as $item)
            @php
                $status = $item->status($today);
                $cfg = $statusConfig[$status] ?? $statusConfig[ApprovalDelegation::STATUS_ENDED];
                $delegateName = ucwords($item->delegate?->name ?? '-');
                $positionName = strtoupper($item->delegate?->position?->nama_jabatan ?? 'Tanpa Jabatan');
                $initials = $getInitials($item->delegate?->name);
                $durationDays = (int) $item->start_date->diffInDays($item->end_date) + 1;
                $periodLabel = $item->start_date->copy()->locale('id')->isoFormat('D MMM YYYY')
                    . ' – '
                    . $item->end_date->copy()->locale('id')->isoFormat('D MMM YYYY');
                $timeHint = $getTimeHint($item, $status);
                $isActiveRow = $status === ApprovalDelegation::STATUS_ACTIVE;
            @endphp
            <div class="p-4 space-y-3 {{ $isActiveRow ? 'bg-emerald-50/30 dark:bg-emerald-950/10' : '' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center text-xs font-bold
                            {{ $isActiveRow
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300'
                                : 'bg-primary-50 text-primary-700 dark:bg-primary-900/40 dark:text-primary-300' }}"
                            aria-hidden="true">
                            {{ $initials }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate">
                                    {{ $delegateName }}
                                </span>
                                @if ($item->delegate?->trashed())
                                    <span
                                        class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
                                        Dihapus
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $positionName }}</p>
                        </div>
                    </div>

                    <span
                        class="flex-shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold border {{ $cfg['badge'] }}">
                        <span class="relative flex h-2 w-2" aria-hidden="true">
                            @if ($cfg['pulse'])
                                <span
                                    class="animate-ping motion-reduce:animate-none absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            @endif
                            <span class="relative inline-flex rounded-full h-2 w-2 {{ $cfg['dot'] }}"></span>
                        </span>
                        {{ $cfg['label'] }}
                    </span>
                </div>

                <div
                    class="rounded-xl bg-gray-50 dark:bg-slate-700/40 px-3.5 py-2.5 text-xs space-y-1.5 border border-gray-100 dark:border-slate-700">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-medium text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            {{ $periodLabel }}
                        </span>
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-slate-600 tabular-nums">
                            {{ $durationDays }} hari
                        </span>
                    </div>
                    @if ($timeHint)
                        <p
                            class="text-[11px] font-medium {{ $isActiveRow ? 'text-emerald-600 dark:text-emerald-400' : ($status === ApprovalDelegation::STATUS_REVOKED ? 'text-rose-600 dark:text-rose-400' : 'text-sky-600 dark:text-sky-400') }}">
                            {{ $timeHint }}
                        </p>
                    @endif
                    @if ($item->reason)
                        <p class="text-gray-600 dark:text-gray-300 pt-1 border-t border-gray-200/70 dark:border-slate-600/50">
                            <span class="text-gray-400 dark:text-gray-500">Alasan:</span> {{ $item->reason }}
                        </p>
                    @endif
                </div>

                @if ($canRevoke)
                    <div class="pt-0.5">
                        <button type="button"
                            @click="openRevokeModal('{{ route('delegation.revoke', $item) }}', @js($delegateName), @js($periodLabel), $el)"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-900/60 border border-rose-200 dark:border-rose-800/60 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                            </svg>
                            Cabut Delegasi
                        </button>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endif
