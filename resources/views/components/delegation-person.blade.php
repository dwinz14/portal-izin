@props(['user'])

@if ($user)
    <div class="font-medium text-slate-800 dark:text-slate-100">
        {{ ucwords($user->name) }}
        @if ($user->trashed())
            <span class="text-xs font-normal text-rose-600 dark:text-rose-300">(dihapus)</span>
        @endif
    </div>
    <div class="text-xs text-slate-500 dark:text-slate-400">
        {{ strtoupper($user->position?->nama_jabatan ?? '-') }} • {{ strtoupper($user->office?->nama_kantor ?? '-') }}
    </div>
@else
    <span class="text-slate-400">—</span>
@endif
