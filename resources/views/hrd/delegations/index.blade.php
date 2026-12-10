<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2
                    class="border-l-[5px] border-primary-600 pl-4 font-display font-bold text-xl md:text-2xl text-slate-800 dark:text-slate-100 tracking-tight leading-tight">
                    {{ __('Monitoring Delegasi Approval') }}
                </h2>
                <p class="text-xs md:text-sm text-slate-500 dark:text-slate-400 mt-1 pl-5">
                    Pantau atasan yang sedang atau pernah mendelegasikan approval, kepada siapa, dan seberapa sering
                    dipakai.
                </p>
            </div>
            <div
                class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 bg-white/80 dark:bg-slate-800/80 px-3.5 py-2 rounded-xl border border-slate-200/80 dark:border-slate-700/80 shadow-xs">
                <span>Hari ini: <strong
                        class="text-slate-800 dark:text-slate-200 font-medium">{{ now()->locale('id')->isoFormat('dddd, D MMMM Y') }}</strong></span>
            </div>
        </div>
    </x-slot>

    @php
        $statusFilter = $filters['status'] ?? null;
        $hasFilter = collect($filters)->filter()->isNotEmpty();

        // Kelas ditulis utuh (bukan disusun dinamis) agar terbaca oleh Tailwind
        $cards = [
            [
                'status' => 'active',
                'label' => 'Aktif Sekarang',
                'hint' => 'Sedang berlaku',
                'count' => $summary['active'],
                'box' => 'border-emerald-100 dark:border-emerald-900/30',
                'text' => 'text-emerald-600 dark:text-emerald-400',
                'ring' => 'ring-emerald-400',
            ],
            [
                'status' => 'scheduled',
                'label' => 'Terjadwal',
                'hint' => 'Belum dimulai',
                'count' => $summary['scheduled'],
                'box' => 'border-sky-100 dark:border-sky-900/30',
                'text' => 'text-sky-600 dark:text-sky-400',
                'ring' => 'ring-sky-400',
            ],
            [
                'status' => 'ended',
                'label' => 'Berakhir',
                'hint' => 'Selesai sesuai tanggal',
                'count' => $summary['ended'],
                'box' => 'border-slate-200 dark:border-slate-700',
                'text' => 'text-slate-600 dark:text-slate-400',
                'ring' => 'ring-slate-400',
            ],
            [
                'status' => 'revoked',
                'label' => 'Dicabut',
                'hint' => 'Dihentikan atasan',
                'count' => $summary['revoked'],
                'box' => 'border-rose-100 dark:border-rose-900/30',
                'text' => 'text-rose-600 dark:text-rose-400',
                'ring' => 'ring-rose-400',
            ],
        ];

        $field =
            'w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/50 dark:bg-slate-700/60 text-slate-800 dark:text-slate-100 text-xs md:text-sm focus:bg-white dark:focus:bg-slate-700 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition-all';
        $th = 'px-4 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-300 uppercase tracking-wider';
    @endphp

    <div class="space-y-6">
        {{-- Ringkasan: juga berfungsi sebagai filter cepat --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 md:gap-4">
            @foreach ($cards as $card)
                <a href="{{ route('hrd.delegations.index', ['status' => $card['status']]) }}"
                    class="bg-white dark:bg-slate-800 rounded-2xl p-4 md:p-5 border {{ $card['box'] }} shadow-xs hover:shadow-md transition-all duration-200 {{ $statusFilter === $card['status'] ? 'ring-2 ' . $card['ring'] : '' }}">
                    <p class="text-xs font-semibold {{ $card['text'] }} uppercase tracking-wider">{{ $card['label'] }}
                    </p>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span
                            class="text-2xl md:text-3xl font-display font-bold text-slate-800 dark:text-slate-100">{{ $card['count'] }}</span>
                        <span class="text-xs text-slate-400">delegasi</span>
                    </div>
                    <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">{{ $card['hint'] }}</p>
                </a>
            @endforeach
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('hrd.delegations.index') }}"
            class="bg-white dark:bg-slate-800 rounded-2xl p-4 md:p-5 border border-slate-200/80 dark:border-slate-700/80 shadow-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5">
                <div class="lg:col-span-4">
                    <label for="q"
                        class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Cari Nama Atasan /
                        Penerima</label>
                    <input id="q" type="text" name="q" value="{{ $filters['q'] ?? '' }}"
                        maxlength="100" placeholder="Ketik nama..." class="{{ $field }}">
                </div>
                <div class="lg:col-span-2">
                    <label for="status"
                        class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Status</label>
                    <select id="status" name="status" onchange="this.form.submit()"
                        class="{{ $field }} cursor-pointer">
                        <option value="">Semua</option>
                        <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                        <option value="scheduled" @selected($statusFilter === 'scheduled')>Terjadwal</option>
                        <option value="ended" @selected($statusFilter === 'ended')>Berakhir</option>
                        <option value="revoked" @selected($statusFilter === 'revoked')>Dicabut</option>
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="date_from"
                        class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Periode
                        Dari</label>
                    <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                        class="{{ $field }}">
                </div>
                <div class="lg:col-span-2">
                    <label for="date_to"
                        class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Sampai</label>
                    <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                        class="{{ $field }}">
                    @error('date_to')
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="lg:col-span-2 flex items-end gap-2">
                    <button type="submit"
                        class="flex-1 h-[42px] inline-flex items-center justify-center px-4 bg-primary-600 hover:bg-primary-700 text-white rounded-xl text-xs font-semibold shadow-xs transition-all">
                        Terapkan
                    </button>
                    @if ($hasFilter)
                        <a href="{{ route('hrd.delegations.index') }}"
                            class="h-[42px] inline-flex items-center px-3 text-xs font-medium text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 underline">Reset</a>
                    @endif
                </div>
            </div>
        </form>

        {{-- Tabel --}}
        <div
            class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                    <thead class="bg-slate-50 dark:bg-slate-900/40">
                        <tr>
                            <th class="{{ $th }}">Status</th>
                            <th class="{{ $th }}">Atasan</th>
                            <th class="{{ $th }}">Penerima Delegasi</th>
                            <th class="{{ $th }}">Periode</th>
                            <th class="{{ $th }}">Alasan</th>
                            <th class="{{ $th }}">Dipakai</th>
                            <th class="{{ $th }}">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/70 text-sm">
                        @forelse ($delegations as $delegation)
                            @php
                                $status = $delegation->status();
                                $daysLeft = $delegation->daysLeft();
                                $problem = in_array($status, ['active', 'scheduled'], true)
                                    ? $delegation->ineffectiveReason()
                                    : null;
                                $used = $delegation->leave_actions + $delegation->attendance_actions;
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-700/30 transition-colors align-top">
                                <td class="px-4 py-3"><x-delegation-status-badge :status="$status" /></td>
                                <td class="px-4 py-3"><x-delegation-person :user="$delegation->delegator" /></td>
                                <td class="px-4 py-3"><x-delegation-person :user="$delegation->delegate" /></td>
                                <td class="px-4 py-3 text-slate-800 dark:text-slate-100 whitespace-nowrap">
                                    {{ $delegation->start_date->format('d/m/Y') }} –
                                    {{ $delegation->end_date->format('d/m/Y') }}
                                    <div class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ (int) $delegation->start_date->diffInDays($delegation->end_date) + 1 }} hari
                                        @if ($daysLeft !== null)
                                            • sisa {{ $daysLeft }} hari
                                        @endif
                                    </div>
                                </td>
                                <td
                                    class="px-4 py-3 text-slate-600 dark:text-slate-300 max-w-[14rem] whitespace-normal break-words">
                                    {{ $delegation->reason ?: '—' }}
                                </td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap">
                                    @if ($used > 0)
                                        <div class="text-slate-700 dark:text-slate-200">Izin/Cuti:
                                            <strong>{{ $delegation->leave_actions }}</strong>
                                        </div>
                                        <div class="text-slate-700 dark:text-slate-200">Kehadiran:
                                            <strong>{{ $delegation->attendance_actions }}</strong>
                                        </div>
                                    @else
                                        <span class="text-slate-400">Belum dipakai</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($status === 'revoked')
                                        <span class="text-slate-600 dark:text-slate-300">Dicabut
                                            {{ $delegation->revoked_at->format('d/m/Y H:i') }}</span>
                                    @elseif ($problem)
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-full font-medium bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300"
                                            title="Delegasi ini tidak memberi hak apa pun saat ini">Tidak berlaku:
                                            {{ $problem }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7"
                                    class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                    @if ($hasFilter)
                                        Tidak ada delegasi yang cocok dengan filter.
                                        <a href="{{ route('hrd.delegations.index') }}"
                                            class="underline text-primary-600 dark:text-primary-300">Reset filter</a>
                                    @else
                                        Belum ada delegasi approval yang pernah dibuat.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($delegations->hasPages())
                <div class="px-4 py-3 bg-slate-50 dark:bg-slate-700/40 border-t border-slate-200 dark:border-slate-700">
                    {{ $delegations->links() }}
                </div>
            @endif
        </div>
    </div>

    <x-toast-notification />
</x-app-layout>
