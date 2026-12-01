<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2
                    class="border-l-4 border-primary-700 pl-5 font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Delegasi Approval') }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Delegasikan approval yang ditujukan kepada anda saat sedang dinas luar daerah.
                </p>
            </div>
            <a href="{{ route('delegation.create') }}"
                class="inline-flex items-center px-3 py-2 bg-primary-600 border border-transparent rounded-full font-medium text-xs text-white hover:bg-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-sm">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>
                Buat Delegasi
            </a>
        </div>
    </x-slot>

    <div class="space-y-4" x-data="{ confirmRevoke: false, selectedDelegation: null, selectedName: '' }">

        <div
            class="rounded-xl border border-blue-200 bg-blue-50 dark:border-blue-800 dark:bg-blue-900/20 p-4 text-sm text-blue-800 dark:text-blue-200">
            Selama periode delegasi, penerima dapat <strong>menyetujui, menolak, atau meminta revisi</strong>
            atas pengajuan izin/cuti dan kehadiran yang ditujukan kepada anda. Anda tetap dapat bertindak sendiri.
            Delegasi berakhir otomatis pada tanggal selesai, atau saat anda mencabutnya.
        </div>

        <div
            class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 dark:border-slate-700">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Berjalan dan Terjadwal</h3>
            </div>
            @include('delegations._table', [
                'items' => $current,
                'canRevoke' => true,
                'emptyText' => 'Belum ada delegasi yang berjalan atau terjadwal.',
            ])
        </div>

        <div
            class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 dark:border-slate-700">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Riwayat</h3>
            </div>
            @include('delegations._table', [
                'items' => $history,
                'canRevoke' => false,
                'emptyText' => 'Belum ada riwayat delegasi.',
            ])
            @if ($history->hasPages())
                <div class="px-4 py-3 bg-gray-50 dark:bg-slate-700/50 border-t border-gray-200 dark:border-slate-700">
                    {{ $history->links() }}
                </div>
            @endif
        </div>

        <!-- Modal cabut delegasi -->
        <div x-show="confirmRevoke" x-transition x-cloak style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 w-full max-w-md" x-show="confirmRevoke">
                <h2 class="text-lg font-semibold mb-4">Cabut Delegasi</h2>
                <p class="mb-4">
                    Cabut delegasi kepada <span class="font-bold" x-text="selectedName"></span>?
                    Penerima langsung kehilangan hak memproses approval atas nama anda.
                </p>
                <form x-bind:action="'{{ route('delegation.revoke', ':id') }}'.replace(':id', selectedDelegation)"
                    method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="flex justify-end space-x-2">
                        <button type="button" @click="confirmRevoke = false"
                            class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 rounded-md transition-colors">Batal</button>
                        <button type="submit"
                            class="px-4 py-2 bg-red-600 hover:bg-red-500 text-white rounded-md transition-colors">Cabut</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <x-toast-notification />
</x-app-layout>
