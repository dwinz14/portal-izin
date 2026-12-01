@php
    $statusStyles = [
        'active' => ['Aktif', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300'],
        'scheduled' => ['Terjadwal', 'bg-sky-100 text-sky-800 dark:bg-sky-900/30 dark:text-sky-300'],
        'ended' => ['Berakhir', 'bg-gray-100 text-gray-700 dark:bg-slate-700 dark:text-gray-300'],
        'revoked' => ['Dicabut', 'bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-300'],
    ];
    $th = 'px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider';
@endphp

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 dark:divide-slate-700">
        <thead class="bg-blue-100 dark:bg-blue-900 inset-shadow-sm inset-shadow-indigo-500">
            <tr>
                <th class="{{ $th }}">Status</th>
                <th class="{{ $th }}">Penerima Delegasi</th>
                <th class="{{ $th }}">Periode</th>
                <th class="{{ $th }}">Alasan</th>
                @if ($canRevoke)
                    <th class="{{ $th }}">Aksi</th>
                @endif
            </tr>
        </thead>
        <tbody class="bg-white dark:bg-slate-800 divide-y divide-gray-200 dark:divide-slate-700">
            @forelse ($items as $item)
                @php
                    $status = $item->status();
                    [$label, $badge] = $statusStyles[$status];
                    $delegateName = ucwords($item->delegate?->name ?? '-');
                @endphp
                <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors">
                    <td class="px-4 py-3 text-sm">
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $badge }}">{{ $label }}</span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-100">
                        <div class="font-medium">
                            {{ $delegateName }}
                            @if ($item->delegate?->trashed())
                                <span class="text-xs text-rose-600 dark:text-rose-300">(dihapus)</span>
                            @endif
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            {{ strtoupper($item->delegate?->position?->nama_jabatan ?? '-') }}
                        </div>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-100">
                        {{ $item->start_date->format('d/m/Y') }} – {{ $item->end_date->format('d/m/Y') }}
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            {{ (int) $item->start_date->diffInDays($item->end_date) + 1 }} hari</div>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $item->reason ?: '—' }}</td>
                    @if ($canRevoke)
                        <td class="px-4 py-3 text-sm">
                            <button type="button"
                                @click="confirmRevoke = true; selectedDelegation = {{ $item->id }}; selectedName = @js($delegateName)"
                                class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300 text-xs font-medium underline">
                                Cabut
                            </button>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $canRevoke ? 5 : 4 }}"
                        class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">{{ $emptyText }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
