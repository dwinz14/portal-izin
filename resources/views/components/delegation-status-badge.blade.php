@props(['status'])

@php
    [$label, $classes] = match ($status) {
        'active' => ['Aktif', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300'],
        'scheduled' => ['Terjadwal', 'bg-sky-100 text-sky-800 dark:bg-sky-900/30 dark:text-sky-300'],
        'ended' => ['Berakhir', 'bg-gray-100 text-gray-700 dark:bg-slate-700 dark:text-gray-300'],
        'revoked' => ['Dicabut', 'bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-300'],
        default => [ucfirst((string) $status), 'bg-gray-100 text-gray-700 dark:bg-slate-700 dark:text-gray-300'],
    };
@endphp

<span
    {{ $attributes->merge(['class' => "inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {$classes}"]) }}>{{ $label }}</span>
