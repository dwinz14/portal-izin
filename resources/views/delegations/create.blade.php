@php
    $delegateOptions = $delegates
        ->map(function ($delegate) {
            $words = preg_split('/\s+/', trim((string) $delegate->name)) ?: [];
            $initials = collect($words)
                ->filter()
                ->take(2)
                ->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                ->implode('');

            return [
                'id' => (string) $delegate->id,
                'name' => ucwords($delegate->name),
                'position' => strtoupper($delegate->position?->nama_jabatan ?? 'Tanpa Jabatan'),
                'nik' => (string) ($delegate->nik ?? ''),
                'initials' => $initials !== '' ? $initials : '?',
            ];
        })
        ->values();

    $reasonPresets = ['Dinas luar daerah', 'Tugas lapangan', 'Rapat koordinasi', 'Pelatihan / Diklat'];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2
                    class="border-l-4 border-primary-700 pl-4 font-bold text-xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Buat Delegasi Approval') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 pl-4">
                    Tunjuk satu rekan di kantor untuk memproses approval atas nama anda pada periode tertentu.
                </p>
            </div>
            <div class="pl-4 sm:pl-0">
                <a href="{{ route('delegation.index') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary-600 dark:text-primary-400 hover:text-primary-700 dark:hover:text-primary-300 transition rounded-lg px-2 py-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Daftar
                </a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto" x-data="delegationForm({
        options: @js($delegateOptions),
        initialDelegateId: @js((string) old('delegate_id', '')),
        initialStart: @js(old('start_date', '')),
        initialEnd: @js(old('end_date', '')),
        initialReason: @js(old('reason', '')),
        today: @js(now()->toDateString()),
        hasNoDelegates: @js($delegates->isEmpty()),
    })">
        @if ($delegates->isEmpty())
            <div role="alert"
                class="mb-6 rounded-xl border border-amber-200 bg-amber-50 dark:border-amber-800/70 dark:bg-amber-950/30 p-4 flex items-start gap-3">
                <div
                    class="flex-shrink-0 w-9 h-9 rounded-lg bg-amber-100 dark:bg-amber-900/60 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div class="text-sm text-amber-900 dark:text-amber-200">
                    <p class="font-semibold">Belum ada kandidat penerima delegasi</p>
                    <p class="text-xs text-amber-800/90 dark:text-amber-300/80 mt-0.5 leading-relaxed">
                        Tidak ditemukan user aktif lain di kantor anda (atau grup kantor yang sama). Pastikan kantor
                        anda
                        sudah diatur di profil, atau hubungi admin.
                    </p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Kolom Utama: Form --}}
            <div
                class="lg:col-span-8 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-slate-700 overflow-hidden">
                <form method="POST" action="{{ route('delegation.store') }}" @submit="handleSubmit($event)" novalidate>
                    @csrf

                    <div class="p-6 space-y-6">
                        {{-- Bagian 1: Penerima Delegasi --}}
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <label id="delegate-picker-label" for="delegate-picker-trigger"
                                    class="block text-sm font-semibold text-gray-800 dark:text-gray-200">
                                    Penerima Delegasi <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <span class="text-[11px] text-gray-400 dark:text-gray-500 tabular-nums">
                                    {{ $delegates->count() }} kandidat tersedia
                                </span>
                            </div>

                            <input type="hidden" name="delegate_id" :value="delegateId">

                            <div class="relative" @click.outside="closePicker()">
                                <button type="button" id="delegate-picker-trigger" x-ref="pickerTrigger"
                                    @click="togglePicker()"
                                    @keydown.arrow-down.prevent="if (!pickerOpen) { openPicker(); } else { moveHighlight(1); }"
                                    @keydown.arrow-up.prevent="if (!pickerOpen) { openPicker(); } else { moveHighlight(-1); }"
                                    @keydown.escape.prevent="closePicker()" :disabled="hasNoDelegates" role="combobox"
                                    aria-labelledby="delegate-picker-label" aria-haspopup="listbox"
                                    :aria-expanded="pickerOpen.toString()" aria-controls="delegate-picker-listbox"
                                    :aria-invalid="(clientError || @js($errors->has('delegate_id'))) ? 'true' : 'false'"
                                    class="w-full flex items-center justify-between gap-3 px-3.5 py-2.5 min-h-[46px] text-left rounded-xl border bg-white dark:bg-slate-900 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50 disabled:cursor-not-allowed shadow-sm
                                        {{ $errors->has('delegate_id') ? 'border-rose-400 dark:border-rose-500' : 'border-gray-300 dark:border-slate-600 hover:border-gray-400 dark:hover:border-slate-500' }}"
                                    :class="pickerOpen ?
                                        'ring-2 ring-primary-500/30 border-primary-500 dark:border-primary-500' : ''">

                                    <template x-if="selectedDelegate">
                                        <div class="flex items-center gap-3 min-w-0 flex-1">
                                            <span
                                                class="flex-shrink-0 w-7 h-7 rounded-full bg-primary-100 text-primary-700 dark:bg-primary-900/50 dark:text-primary-300 flex items-center justify-center text-[11px] font-bold"
                                                x-text="selectedDelegate.initials"></span>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate"
                                                    x-text="selectedDelegate.name"></div>
                                                <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate"
                                                    x-text="selectedDelegate.position"></div>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="!selectedDelegate">
                                        <span class="text-sm text-gray-400 dark:text-gray-500 flex items-center gap-2">
                                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                            <span>Pilih penerima delegasi...</span>
                                        </span>
                                    </template>

                                    <div class="flex items-center gap-1.5 flex-shrink-0">
                                        <template x-if="selectedDelegate && !hasNoDelegates">
                                            <span role="button" tabindex="0" @click.stop="clearDelegate()"
                                                @keydown.enter.stop.prevent="clearDelegate()"
                                                @keydown.space.stop.prevent="clearDelegate()"
                                                aria-label="Hapus pilihan penerima delegasi"
                                                class="p-1 rounded-md text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:text-gray-200 dark:hover:bg-slate-800 transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </span>
                                        </template>
                                        <svg class="w-4 h-4 text-gray-400 transition-transform duration-200"
                                            :class="{ 'rotate-180': pickerOpen }" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </button>

                                {{-- Dropdown Listbox --}}
                                <div x-show="pickerOpen" x-cloak x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.99]"
                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave-end="opacity-0 -translate-y-1 scale-[0.99]"
                                    class="absolute z-30 mt-2 w-full rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 shadow-xl overflow-hidden">

                                    <div
                                        class="p-2.5 border-b border-gray-100 dark:border-slate-700 bg-gray-50/70 dark:bg-slate-900/40">
                                        <div class="relative">
                                            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                            </svg>
                                            <input type="text" x-ref="searchInput" x-model="search"
                                                @keydown.arrow-down.prevent="moveHighlight(1)"
                                                @keydown.arrow-up.prevent="moveHighlight(-1)"
                                                @keydown.enter.prevent="selectHighlighted()"
                                                @keydown.escape.prevent="closePicker(); $refs.pickerTrigger?.focus()"
                                                placeholder="Cari nama, jabatan, atau NIK..."
                                                aria-label="Cari penerima delegasi"
                                                class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                        </div>
                                    </div>

                                    <ul id="delegate-picker-listbox" role="listbox"
                                        class="max-h-60 overflow-y-auto divide-y divide-gray-100 dark:divide-slate-700/60 py-1">
                                        <template x-for="(opt, idx) in filteredOptions" :key="opt.id">
                                            <li role="option" :id="'delegate-opt-' + opt.id"
                                                :aria-selected="(delegateId === opt.id).toString()"
                                                @click="selectDelegate(opt)" @mouseenter="activeIndex = idx"
                                                class="px-3.5 py-2.5 cursor-pointer flex items-center justify-between gap-3 transition-colors"
                                                :class="{
                                                    'bg-primary-50 dark:bg-primary-900/30': activeIndex === idx ||
                                                        delegateId === opt.id,
                                                    'hover:bg-gray-50 dark:hover:bg-slate-700/50': activeIndex !==
                                                        idx && delegateId !== opt.id
                                                }">
                                                <div class="flex items-center gap-3 min-w-0">
                                                    <span
                                                        class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold"
                                                        :class="delegateId === opt.id ?
                                                            'bg-primary-600 text-white' :
                                                            'bg-gray-100 text-gray-700 dark:bg-slate-700 dark:text-gray-200'"
                                                        x-text="opt.initials"></span>
                                                    <div class="min-w-0">
                                                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate"
                                                            x-text="opt.name"></p>
                                                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate"
                                                            x-text="opt.position"></p>
                                                    </div>
                                                </div>
                                                <svg x-show="delegateId === opt.id"
                                                    class="w-4 h-4 text-primary-600 dark:text-primary-400 flex-shrink-0"
                                                    fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                    aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </li>
                                        </template>

                                        <template x-if="filteredOptions.length === 0">
                                            <li class="px-4 py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                                                Tidak ada kandidat yang cocok dengan "<span class="font-semibold"
                                                    x-text="search"></span>".
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </div>

                            <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                                Hanya menampilkan user aktif di kantor anda (termasuk grup kantor yang sama).
                            </p>

                            <p x-show="clientError" x-cloak
                                class="mt-2 text-xs text-rose-600 dark:text-rose-400 flex items-center gap-1.5"
                                role="alert">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span x-text="clientError"></span>
                            </p>
                            <x-input-error :messages="$errors->get('delegate_id')" class="mt-2 text-xs text-rose-600 dark:text-rose-400" />
                        </div>

                        <hr class="border-gray-100 dark:border-slate-700/80">

                        {{-- Bagian 2: Periode Delegasi --}}
                        <div class="space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                                        Periode Berlaku <span class="text-rose-500" aria-hidden="true">*</span>
                                    </h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                        Tentukan tanggal mulai dan selesai, atau pilih durasi cepat.
                                    </p>
                                </div>

                                {{-- Preset Durasi Cepat --}}
                                <div class="flex items-center flex-wrap gap-1.5" role="group"
                                    aria-label="Pilih durasi cepat">
                                    <template x-for="preset in [1, 3, 5, 7]" :key="preset">
                                        <button type="button" @click="applyPreset(preset)"
                                            class="px-2.5 py-1 rounded-lg text-xs font-semibold border transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                            :class="isPresetActive(preset) ?
                                                'bg-primary-600 text-white border-primary-600 shadow-sm' :
                                                'bg-gray-50 dark:bg-slate-700/60 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-slate-600 hover:bg-gray-100 dark:hover:bg-slate-700'"
                                            x-text="preset === 7 ? '1 Minggu' : preset + ' Hari'"></button>
                                    </template>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="start_date"
                                        class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                        Tanggal Mulai
                                    </label>
                                    <input id="start_date" name="start_date" type="date" x-model="start"
                                        :min="today" required
                                        class="block w-full px-3.5 py-2.5 text-sm rounded-xl bg-white dark:bg-slate-900 text-gray-900 dark:text-gray-100 border shadow-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition
                                            {{ $errors->has('start_date') ? 'border-rose-400 dark:border-rose-500' : 'border-gray-300 dark:border-slate-600' }}">
                                    <x-input-error :messages="$errors->get('start_date')"
                                        class="mt-2 text-xs text-rose-600 dark:text-rose-400" />
                                </div>

                                <div>
                                    <label for="end_date"
                                        class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                        Tanggal Selesai
                                    </label>
                                    <input id="end_date" name="end_date" type="date" x-model="end"
                                        :min="start || today" required
                                        class="block w-full px-3.5 py-2.5 text-sm rounded-xl bg-white dark:bg-slate-900 text-gray-900 dark:text-gray-100 border shadow-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition
                                            {{ $errors->has('end_date') ? 'border-rose-400 dark:border-rose-500' : 'border-gray-300 dark:border-slate-600' }}">
                                    <x-input-error :messages="$errors->get('end_date')"
                                        class="mt-2 text-xs text-rose-600 dark:text-rose-400" />
                                </div>
                            </div>

                            {{-- Live Feedback Durasi --}}
                            <div aria-live="polite">
                                <template x-if="dateClientError">
                                    <p class="text-xs text-rose-600 dark:text-rose-400 flex items-center gap-1.5"
                                        role="alert">
                                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span x-text="dateClientError"></span>
                                    </p>
                                </template>

                                <template x-if="!dateClientError && durationDays > 0">
                                    <div
                                        class="inline-flex items-center flex-wrap gap-2 px-3 py-2 rounded-xl bg-primary-50/80 dark:bg-primary-950/30 border border-primary-200/70 dark:border-primary-800/60 text-xs text-primary-800 dark:text-primary-200">
                                        <svg class="w-4 h-4 text-primary-600 dark:text-primary-400 flex-shrink-0"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                            aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>
                                            Total durasi:
                                            <strong class="font-bold tabular-nums"
                                                x-text="durationDays + ' hari kalender'"></strong>
                                        </span>
                                        <span class="text-primary-400 dark:text-primary-600"
                                            aria-hidden="true">•</span>
                                        <span x-show="initialStatus === 'active'"
                                            class="font-semibold text-emerald-700 dark:text-emerald-300">
                                            Langsung aktif hari ini
                                        </span>
                                        <span x-show="initialStatus === 'scheduled'"
                                            class="font-semibold text-sky-700 dark:text-sky-300"
                                            x-text="'Terjadwal mulai ' + formatShortDate(start)"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <hr class="border-gray-100 dark:border-slate-700/80">

                        {{-- Bagian 3: Alasan / Keterangan --}}
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <label for="reason"
                                    class="block text-sm font-semibold text-gray-800 dark:text-gray-200">
                                    Alasan / Keterangan <span
                                        class="text-xs font-normal text-gray-400 dark:text-gray-500">(opsional)</span>
                                </label>
                                <span class="text-[11px] tabular-nums"
                                    :class="reason.length >= 230 ? 'text-amber-600 dark:text-amber-400 font-semibold' :
                                        'text-gray-400 dark:text-gray-500'">
                                    <span x-text="reason.length"></span>/255
                                </span>
                            </div>

                            <input id="reason" name="reason" type="text" x-model="reason" maxlength="255"
                                placeholder="Contoh: Dinas luar daerah ke kantor cabang"
                                class="block w-full px-3.5 py-2.5 text-sm rounded-xl bg-white dark:bg-slate-900 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 border shadow-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition
                                    {{ $errors->has('reason') ? 'border-rose-400 dark:border-rose-500' : 'border-gray-300 dark:border-slate-600' }}">

                            {{-- Quick Reason Suggestions --}}
                            <div class="mt-2.5 flex items-center flex-wrap gap-1.5">
                                <span class="text-[11px] text-gray-400 dark:text-gray-500 mr-1">Saran cepat:</span>
                                @foreach ($reasonPresets as $preset)
                                    <button type="button" @click="reason = @js($preset)"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-medium border transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                        :class="reason === @js($preset) ?
                                            'bg-primary-50 text-primary-700 border-primary-300 dark:bg-primary-950/50 dark:text-primary-300 dark:border-primary-700' :
                                            'bg-gray-50 dark:bg-slate-700/50 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-slate-600 hover:bg-gray-100 dark:hover:bg-slate-700'">
                                        {{ $preset }}
                                    </button>
                                @endforeach
                            </div>

                            <x-input-error :messages="$errors->get('reason')" class="mt-2 text-xs text-rose-600 dark:text-rose-400" />
                        </div>
                    </div>

                    {{-- Card Footer Actions --}}
                    <div
                        class="px-6 py-4 bg-gray-50/80 dark:bg-slate-800/70 border-t border-gray-100 dark:border-slate-700 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
                        <p class="text-xs text-gray-400 dark:text-gray-500">
                            <span class="text-rose-500">*</span> Kolom wajib diisi
                        </p>

                        <div class="flex flex-col-reverse sm:flex-row sm:items-center gap-2.5">
                            <a href="{{ route('delegation.index') }}"
                                class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-slate-600 transition shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                                Batal
                            </a>
                            <button type="submit" :disabled="hasNoDelegates || submitting"
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 active:bg-primary-800 text-white text-xs font-semibold uppercase tracking-wider transition shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-800 disabled:opacity-50 disabled:cursor-not-allowed">
                                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10"
                                        stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <svg x-show="!submitting" class="w-4 h-4" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Delegasi'"></span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Kolom Samping: Live Preview & Ketentuan --}}
            <aside class="lg:col-span-4 space-y-4 lg:sticky lg:top-20">
                {{-- Ringkasan Preview --}}
                <div
                    class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-slate-700 overflow-hidden">
                    <div
                        class="px-5 py-3.5 border-b border-gray-100 dark:border-slate-700 flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            Ringkasan Delegasi
                        </h3>
                        <template x-if="initialStatus === 'active'">
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Aktif Segera
                            </span>
                        </template>
                        <template x-if="initialStatus === 'scheduled'">
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800/60">
                                <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                Terjadwal
                            </span>
                        </template>
                    </div>

                    <div class="p-5 space-y-4 text-sm">
                        <div>
                            <p
                                class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                                Penerima
                            </p>
                            <template x-if="selectedDelegate">
                                <div class="mt-1.5 flex items-center gap-2.5">
                                    <span
                                        class="w-8 h-8 rounded-full bg-primary-100 text-primary-700 dark:bg-primary-900/50 dark:text-primary-300 flex items-center justify-center text-xs font-bold flex-shrink-0"
                                        x-text="selectedDelegate.initials"></span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-gray-900 dark:text-gray-100 truncate"
                                            x-text="selectedDelegate.name"></p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate"
                                            x-text="selectedDelegate.position"></p>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!selectedDelegate">
                                <p class="mt-1 text-xs text-gray-400 dark:text-gray-500 italic">Belum dipilih</p>
                            </template>
                        </div>

                        <div class="pt-3 border-t border-gray-100 dark:border-slate-700/70">
                            <p
                                class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                                Periode
                            </p>
                            <template x-if="durationDays > 0">
                                <div class="mt-1">
                                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-200"
                                        x-text="formatShortDate(start) + ' – ' + formatShortDate(end)"></p>
                                    <p class="text-xs text-primary-600 dark:text-primary-400 font-medium mt-0.5 tabular-nums"
                                        x-text="durationDays + ' hari kalender'"></p>
                                </div>
                            </template>
                            <template x-if="durationDays === 0">
                                <p class="mt-1 text-xs text-gray-400 dark:text-gray-500 italic">Belum ditentukan</p>
                            </template>
                        </div>

                        <div class="pt-3 border-t border-gray-100 dark:border-slate-700/70">
                            <p
                                class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                                Alasan
                            </p>
                            <p class="mt-1 text-xs text-gray-700 dark:text-gray-300 break-words"
                                :class="!reason.trim() ? 'text-gray-400 dark:text-gray-500 italic' : ''"
                                x-text="reason.trim() ? reason : 'Tidak diisi'"></p>
                        </div>
                    </div>
                </div>

                {{-- Ketentuan Delegasi --}}
                <div
                    class="rounded-2xl border border-blue-200/80 bg-blue-50/80 dark:border-blue-800/60 dark:bg-blue-950/30 p-5 space-y-3">
                    <div class="flex items-center gap-2 text-blue-900 dark:text-blue-200">
                        <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <h3 class="text-xs font-bold uppercase tracking-wider">Ketentuan Wewenang</h3>
                    </div>

                    <ul class="space-y-2.5 text-xs text-blue-900/85 dark:text-blue-200/85 leading-relaxed">
                        <li class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Penerima dapat <strong>menyetujui, menolak, atau meminta revisi</strong> pengajuan
                                izin/cuti dan kehadiran yang ditujukan kepada anda.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Anda tetap dapat mengambil keputusan sendiri selama periode berlangsung.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Setiap tindakan penerima tercatat resmi <em>"atas nama anda"</em>.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Delegasi berakhir otomatis pada tanggal selesai atau saat dicabut.</span>
                        </li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>

    <x-toast-notification />

    <script>
        function delegationForm(config) {
            const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

            function parseYMD(str) {
                const parts = (str || '').split('-').map(Number);
                if (parts.length !== 3 || parts.some(isNaN)) return null;
                return Date.UTC(parts[0], parts[1] - 1, parts[2]);
            }

            function addDaysYMD(str, days) {
                const ms = parseYMD(str);
                if (ms === null) return '';
                const dt = new Date(ms + days * 86400000);
                const y = dt.getUTCFullYear();
                const m = String(dt.getUTCMonth() + 1).padStart(2, '0');
                const d = String(dt.getUTCDate()).padStart(2, '0');
                return `${y}-${m}-${d}`;
            }

            return {
                options: config.options || [],
                delegateId: config.initialDelegateId || '',
                start: config.initialStart || '',
                end: config.initialEnd || '',
                reason: config.initialReason || '',
                today: config.today,
                hasNoDelegates: Boolean(config.hasNoDelegates),

                pickerOpen: false,
                search: '',
                activeIndex: -1,
                submitting: false,
                clientError: '',
                dateClientError: '',

                init() {
                    this.$watch('start', (val) => {
                        this.dateClientError = '';
                        if (val && (!this.end || this.end < val)) {
                            this.end = val;
                        }
                    });
                    this.$watch('end', () => {
                        this.dateClientError = '';
                    });
                    this.$watch('search', () => {
                        this.activeIndex = this.filteredOptions.length > 0 ? 0 : -1;
                    });
                },

                get selectedDelegate() {
                    if (!this.delegateId) return null;
                    return this.options.find(o => o.id === this.delegateId) || null;
                },

                get filteredOptions() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) return this.options;
                    return this.options.filter(o =>
                        o.name.toLowerCase().includes(q) ||
                        o.position.toLowerCase().includes(q) ||
                        o.nik.toLowerCase().includes(q)
                    );
                },

                get durationDays() {
                    if (!this.start || !this.end || this.end < this.start) return 0;
                    const startMs = parseYMD(this.start);
                    const endMs = parseYMD(this.end);
                    if (startMs === null || endMs === null) return 0;
                    return Math.round((endMs - startMs) / 86400000) + 1;
                },

                get initialStatus() {
                    if (!this.start) return null;
                    if (this.start === this.today) return 'active';
                    if (this.start > this.today) return 'scheduled';
                    return null;
                },

                togglePicker() {
                    if (this.hasNoDelegates) return;
                    if (this.pickerOpen) {
                        this.closePicker();
                    } else {
                        this.openPicker();
                    }
                },

                openPicker() {
                    if (this.hasNoDelegates) return;
                    this.pickerOpen = true;
                    this.search = '';
                    const selectedIdx = this.filteredOptions.findIndex(o => o.id === this.delegateId);
                    this.activeIndex = selectedIdx >= 0 ? selectedIdx : (this.filteredOptions.length > 0 ? 0 : -1);
                    this.$nextTick(() => this.$refs.searchInput?.focus());
                },

                closePicker() {
                    this.pickerOpen = false;
                    this.activeIndex = -1;
                },

                moveHighlight(delta) {
                    const len = this.filteredOptions.length;
                    if (len === 0) {
                        this.activeIndex = -1;
                        return;
                    }
                    if (this.activeIndex < 0) {
                        this.activeIndex = delta > 0 ? 0 : len - 1;
                    } else {
                        this.activeIndex = (this.activeIndex + delta + len) % len;
                    }
                    this.$nextTick(() => {
                        const opt = this.filteredOptions[this.activeIndex];
                        if (opt) {
                            document.getElementById('delegate-opt-' + opt.id)?.scrollIntoView({
                                block: 'nearest'
                            });
                        }
                    });
                },

                selectHighlighted() {
                    if (this.activeIndex >= 0 && this.filteredOptions[this.activeIndex]) {
                        this.selectDelegate(this.filteredOptions[this.activeIndex]);
                    }
                },

                selectDelegate(opt) {
                    this.delegateId = opt.id;
                    this.clientError = '';
                    this.closePicker();
                    this.$nextTick(() => this.$refs.pickerTrigger?.focus());
                },

                clearDelegate() {
                    this.delegateId = '';
                    this.clientError = '';
                    this.$nextTick(() => this.$refs.pickerTrigger?.focus());
                },

                applyPreset(days) {
                    const base = (this.start && this.start >= this.today) ? this.start : this.today;
                    this.start = base;
                    this.end = addDaysYMD(base, days - 1);
                    this.dateClientError = '';
                },

                isPresetActive(days) {
                    if (!this.start || !this.end) return false;
                    return this.end === addDaysYMD(this.start, days - 1);
                },

                formatShortDate(ymd) {
                    const parts = (ymd || '').split('-').map(Number);
                    if (parts.length !== 3 || parts.some(isNaN)) return '';
                    return `${parts[2]} ${MONTHS_SHORT[parts[1] - 1]} ${parts[0]}`;
                },

                handleSubmit(e) {
                    if (this.hasNoDelegates || this.submitting) {
                        e.preventDefault();
                        return;
                    }

                    if (!this.delegateId) {
                        e.preventDefault();
                        this.clientError = 'Pilih penerima delegasi terlebih dahulu.';
                        this.$refs.pickerTrigger?.focus();
                        return;
                    }

                    if (!this.start || !this.end) {
                        e.preventDefault();
                        this.dateClientError = 'Tanggal mulai dan tanggal selesai wajib diisi.';
                        return;
                    }

                    if (this.start < this.today) {
                        e.preventDefault();
                        this.dateClientError = 'Tanggal mulai tidak boleh sebelum hari ini.';
                        return;
                    }

                    if (this.end < this.start) {
                        e.preventDefault();
                        this.dateClientError = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
                        return;
                    }

                    this.clientError = '';
                    this.dateClientError = '';
                    this.submitting = true;
                },
            };
        }
    </script>
</x-app-layout>
