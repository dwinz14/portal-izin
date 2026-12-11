@if (($incoming ?? collect())->isNotEmpty())
    <div role="status"
        class="mb-5 rounded-xl border border-indigo-200/80 bg-indigo-50/80 dark:border-indigo-800/60 dark:bg-indigo-950/30 p-4">
        <div class="flex items-start gap-3">
            <div
                class="flex-shrink-0 w-9 h-9 rounded-xl bg-indigo-100 dark:bg-indigo-900/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center flex-wrap gap-2">
                    <p class="text-sm font-bold text-indigo-900 dark:text-indigo-200">
                        Anda Menerima Delegasi Approval
                    </p>
                    <span
                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-100 text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300 tabular-nums">
                        Aktif
                    </span>
                </div>
                <ul class="mt-2 space-y-1.5 text-xs sm:text-sm text-indigo-900/90 dark:text-indigo-200/90">
                    @foreach ($incoming as $delegation)
                        <li class="flex items-start gap-2">
                            <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-indigo-500 flex-shrink-0"
                                aria-hidden="true"></span>
                            <span>
                                Atas nama
                                <strong
                                    class="font-semibold">{{ ucwords($delegation->delegator?->name ?? '-') }}</strong>
                                hingga
                                <span class="font-medium">
                                    {{ $delegation->end_date->copy()->locale('id')->isoFormat('D MMM YYYY') }}
                                </span>
                                @if ($delegation->reason)
                                    <span class="text-indigo-700/80 dark:text-indigo-300/80">
                                        ({{ $delegation->reason }})
                                    </span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-2 text-xs text-indigo-700/80 dark:text-indigo-300/80">
                    Pengajuan yang ditujukan kepada atasan tersebut akan tampil di antrean dan anda akan tercatat
                    sebagai approver mewakili atasan anda.
                </p>
            </div>
        </div>
    </div>
@endif
