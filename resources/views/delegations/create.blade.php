<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2
                    class="border-l-4 border-primary-700 pl-5 font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Buat Delegasi') }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Tunjuk satu user di kantor untuk memproses approval atas nama anda pada periode tertentu.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-4">
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 p-6">
            @if ($delegates->isEmpty())
                <div
                    class="mb-6 rounded-lg border border-amber-200 bg-amber-50 dark:border-amber-800 dark:bg-amber-900/20 p-4 text-sm text-amber-800 dark:text-amber-200">
                    Tidak ada user aktif lain di kantor anda yang dapat dipilih. Pastikan kantor anda sudah diatur
                    di profil, atau hubungi admin.
                </div>
            @endif

            <form method="POST" action="{{ route('delegation.store') }}" class="space-y-6" x-data="{ start: @js(old('start_date', '')), today: @js(now()->toDateString()) }">
                @csrf

                <div>
                    <x-input-label for="delegate_id" :value="__('Penerima Delegasi')" />
                    <select id="delegate_id" name="delegate_id" required
                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        <option value="">— Pilih user —</option>
                        @foreach ($delegates as $delegate)
                            <option value="{{ $delegate->id }}" @selected((string) old('delegate_id') === (string) $delegate->id)>
                                {{ ucwords($delegate->name) }} —
                                {{ strtoupper($delegate->position?->nama_jabatan ?? 'TANPA JABATAN') }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Hanya user aktif di kantor Anda (termasuk grup kantor yang
                        sama).</p>
                    <x-input-error :messages="$errors->get('delegate_id')" class="mt-2" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="start_date" :value="__('Tanggal Mulai')" />
                        <input id="start_date" name="start_date" type="date" x-model="start" :min="today"
                            required
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="end_date" :value="__('Tanggal Selesai')" />
                        <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}"
                            :min="start || today" required
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="reason" :value="__('Alasan (opsional)')" />
                    <x-text-input id="reason" name="reason" type="text" class="mt-1 block w-full"
                        :value="old('reason')" maxlength="255" placeholder="Contoh: Dinas luar daerah" />
                    <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                </div>

                <div
                    class="rounded-lg border border-blue-200 bg-blue-50 dark:border-blue-800 dark:bg-blue-900/20 p-4 text-sm text-blue-800 dark:text-blue-200">
                    Penerima dapat menyetujui, menolak, atau meminta revisi atas pengajuan yang ditujukan kepada anda
                    (pengajuan izin/cuti dan kehadiran) selama periode ini. Anda tetap dapat bertindak sendiri. Setiap
                    tindakan
                    penerima tercatat "atas nama anda". Delegasi berakhir otomatis pada tanggal selesai.
                </div>

                <div class="flex items-center justify-end space-x-3">
                    <a href="{{ route('delegation.index') }}"
                        class="inline-flex items-center justify-center px-4 py-2 bg-red-400 dark:bg-slate-600 border border-gray-300 dark:border-gray-500 rounded-full font-semibold text-xs text-slate-50 dark:text-gray-200 uppercase tracking-widest shadow-sm hover:bg-rose-300 dark:hover:bg-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:ring-offset-slate-800 transition ease-in-out duration-150">
                        Batal
                    </a>
                    <x-primary-button :disabled="$delegates->isEmpty()">
                        {{ __('Simpan') }}
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>

    <x-toast-notification />
</x-app-layout>
