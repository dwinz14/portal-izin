@if (($incoming ?? collect())->isNotEmpty())
    <div
        class="mb-4 rounded-xl border border-indigo-200 bg-indigo-50 dark:border-indigo-800 dark:bg-indigo-900/20 p-4 text-sm text-indigo-800 dark:text-indigo-200">
        <p class="font-semibold">Anda menerima delegasi approval</p>
        <ul class="mt-1 list-disc list-inside space-y-0.5">
            @foreach ($incoming as $delegation)
                <li>
                    Atas nama <strong>{{ ucwords($delegation->delegator?->name ?? '-') }}</strong>
                    hingga {{ $delegation->end_date->format('d/m/Y') }}
                    @if ($delegation->reason)
                        ({{ $delegation->reason }})
                    @endif
                </li>
            @endforeach
        </ul>
        <p class="mt-2 text-xs">
            Pengajuan yang ditujukan kepada atasan tersebut akan diwakili oleh anda.
        </p>
    </div>
@endif
