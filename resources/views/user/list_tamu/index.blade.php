<x-app-layout title="List Tamu">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('List Tamu') }}
        </h2>
    </x-slot>

    <div class="py-8 bg-white min-h-screen font-sans" 
         x-data="{ 
            qrModalOpen: false, 
            qrGuestName: '', 
            qrImageSrc: '' 
         }">
         
        <div class="max-w-[98%] mx-auto px-1 sm:px-6 lg:px-8">
            
            <div class="text-center mb-8">
                <h1 class="text-2xl md:text-3xl font-black text-black uppercase tracking-wide">DIGITAL GUESTBOOK BY BIRU ID</h1>
                <p class="text-sm md:text-base font-bold text-black mt-1">IG : BY BIRU ID - WA : 0895-2621-6334</p>
            </div>

            <div class="mb-6 max-w-4xl">
                <div class="grid grid-cols-[180px_10px_auto] gap-y-2 text-sm md:text-base font-bold text-black">
                    <div>Nama Pengantin</div>
                    <div>:</div>
                    <div class="uppercase text-blue-800">{{ Auth::user()->name }}</div>

                    <div>Tanggal Acara</div>
                    <div>:</div>
                    <div class="uppercase">
                        {{ Auth::user()->event_date ?? 'Belum Diatur (Edit di Profil)' }}
                    </div>

                    <div>Lokasi Acara</div>
                    <div>:</div>
                    <div class="uppercase">
                        {{ Auth::user()->event_location ?? 'Belum Diatur (Edit di Profil)' }}
                    </div>
                </div>
            </div>

            {{-- BAGIAN UTAMA YANG SUDAH DIBUAT FULL WIDTH --}}
            <div class="w-full">
                    
                <div class="flex flex-col md:flex-row justify-between items-center gap-3 mb-4 print:hidden bg-gray-50 p-3 rounded-lg border border-gray-200">
                    
                    {{-- BAGIAN KIRI: SEARCH & BULK ACTIONS --}}
                    <div class="w-full md:w-7/12 flex gap-2 items-center flex-wrap">
                        <form method="GET" action="{{ route('guests.index') }}" class="flex-grow flex gap-2">
                            <div class="relative w-full">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                </div>
                                <input type="text" name="search" value="{{ request('search') }}" 
                                        class="block w-full p-2 pl-10 text-sm text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-blue-500 focus:border-blue-500" 
                                        placeholder="Scan Barcode / Cari Nama..." autofocus autocomplete="off">
                            </div>
                            <button type="submit" class="text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-xs px-3 py-2">Cari</button>
                            @if(request('search'))
                                <a href="{{ route('guests.index') }}" class="text-gray-700 bg-gray-200 hover:bg-gray-300 focus:ring-4 focus:outline-none focus:ring-gray-100 font-medium rounded-lg text-xs px-3 py-2 flex items-center">Reset</a>
                            @endif
                        </form>

                        {{-- BUTTON GROUP UNTUK AKSI MASSAL (HIDDEN DEFAULT) --}}
                        <div id="bulk-actions-group" class="hidden gap-2 items-center">
                            {{-- Tombol Download QR --}}
                            <button onclick="submitBulkAction('qr')" class="flex items-center px-3 py-2 bg-green-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 focus:outline-none shadow-sm whitespace-nowrap" title="Download QR PDF untuk yang dipilih">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                                PDF (<span class="selected-count-display">0</span>)
                            </button>

                            {{-- Tombol Hapus --}}
                            <button onclick="submitBulkAction('delete')" class="flex items-center px-3 py-2 bg-red-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:outline-none shadow-sm whitespace-nowrap" title="Hapus yang dipilih">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                Hapus
                            </button>
                        </div>
                    </div>

                    {{-- BAGIAN KANAN: TOMBOL MENU --}}
                    <div class="flex gap-2 w-full md:w-5/12 justify-end">
                        <x-primary-button x-data="" x-on:click.prevent="$dispatch('open-modal', 'manual-input-modal')" class="bg-indigo-600 hover:bg-indigo-700 text-xs py-2 shadow-sm whitespace-nowrap">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                            Input Manual
                        </x-primary-button>
                        <a href="{{ route('guests.export') }}" class="inline-flex items-center px-3 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition shadow-sm whitespace-nowrap">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                            Ekspor
                        </a>
                        <x-primary-button x-data="" x-on:click.prevent="$dispatch('open-modal', 'import-guest-modal')" class="bg-blue-600 hover:bg-blue-700 text-xs py-2 shadow-sm whitespace-nowrap">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                            Impor
                        </x-primary-button>
                    </div>
                </div>
                
                @if(session('success'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                        <span class="block sm:inline">{{ session('success') }}</span>
                    </div>
                @endif

                <div class="border border-black overflow-x-auto">
                    <table class="min-w-full border-collapse border border-black text-black">
                        <thead>
                            <tr class="bg-black text-white text-sm uppercase font-bold tracking-wider">
                                {{-- Kolom Checkbox Select All --}}
                                <th rowspan="2" class="py-2 px-2 text-center border border-gray-600 w-10">
                                    <input type="checkbox" id="select-all" class="w-4 h-4 text-blue-600 bg-white border-gray-300 rounded cursor-pointer">
                                </th>
                                <th rowspan="2" class="py-2 px-2 text-left border border-gray-600 w-10">No.</th>
                                <th rowspan="2" class="py-2 px-4 text-left border border-gray-600">Nama Tamu</th>
                                <th colspan="2" class="py-1 px-2 text-center border border-gray-600 w-48">Status Undangan</th>
                                <th rowspan="2" class="py-2 px-4 text-center border border-gray-600 w-24">Total Pax</th>
                                <th rowspan="2" class="py-2 px-2 text-center border border-gray-600 w-32">Aksi</th> 
                            </tr>
                            <tr class="bg-black text-white text-sm uppercase font-bold">
                                <th class="py-1 px-2 text-center border-r border-gray-600 w-24">Online</th>
                                <th class="py-1 px-2 text-center w-24">Fisik</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm font-semibold text-black">
                            @forelse($guests as $index => $guest)
                            <tr class="{{ $loop->even ? 'bg-white' : 'bg-gray-300' }} border-b border-black hover:bg-blue-50 transition">
                                <td class="py-1 px-2 border-r border-black text-center">
                                    <input type="checkbox" value="{{ $guest->id }}" class="checkbox-item w-4 h-4 text-blue-600 bg-white border-gray-300 rounded cursor-pointer">
                                </td>
                                <td class="py-1 px-2 border-r border-black text-center">{{ $index + 1 }}</td>
                                <td class="py-1 px-4 border-r border-black uppercase">
                                    @if(request('search'))
                                        {!! preg_replace('/(' . preg_quote(request('search')) . ')/i', '<span class="bg-yellow-200">$1</span>', $guest->name) !!}
                                    @else
                                        {{ $guest->name }}
                                    @endif
                                </td>
                                
                                <td class="py-1 px-2 border-r border-black text-center bg-transparent">
                                    @if(($guest->pax_online ?? 0) > 0)
                                        <span class="font-black text-lg text-green-700">{{ $guest->pax_online }}</span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="py-1 px-2 border-r border-black text-center bg-transparent">
                                    @if(($guest->pax_physical ?? 0) > 0)
                                        <span class="font-black text-lg text-green-700">{{ $guest->pax_physical }}</span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>

                                <td class="py-1 px-4 border-r border-black text-center font-black text-lg">
                                    {{ $guest->pax }}
                                </td>

                                <td class="py-1 px-2 text-center bg-transparent">
                                    <div class="flex justify-center items-center gap-2 h-full" x-data>
                                        <button x-on:click.prevent="$dispatch('open-modal', 'edit-guest-{{ $guest->id }}')" class="text-blue-600 hover:text-blue-800 p-1 rounded hover:bg-blue-50" title="Edit">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        </button>
                                        <button x-on:click.prevent="$dispatch('open-modal', 'delete-guest-{{ $guest->id }}')" class="text-red-600 hover:text-red-800 p-1 rounded hover:bg-red-50" title="Hapus">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </div>
                                    
                                    {{-- MODAL EDIT --}}
                                    <x-modal name="edit-guest-{{ $guest->id }}" focusable>
                                        <form method="post" action="{{ route('guests.update', $guest->id) }}" class="p-6 text-left">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="source" value="list_tamu">
                                            <div class="flex justify-between items-center border-b pb-2 mb-4">
                                                <h2 class="text-lg font-medium text-white">Edit Data Tamu</h2>
                                                <span class="text-sm bg-blue-100 text-blue-800 py-1 px-2 rounded font-bold">Total Kuota Saat Ini: {{ $guest->pax }}</span>
                                            </div>
                                            <div class="mb-4">
                                                <x-input-label for="name_{{ $guest->id }}" value="Nama Tamu" class="!text-white" />
                                                <x-text-input id="name_{{ $guest->id }}" name="name" type="text" class="mt-1 block w-full uppercase text-black" value="{{ $guest->name }}" required />
                                            </div>
                                            <div class="bg-yellow-50 p-3 rounded border border-yellow-200 mb-4">
                                                <p class="text-xs text-yellow-800 mb-2 font-bold text-center">⚠ SILAKAN ISI ULANG JUMLAH DI BAWAH UNTUK MENGHITUNG TOTAL BARU</p>
                                                <div class="grid grid-cols-2 gap-4">
                                                    <div><x-input-label value="Jatah Online (+)" class="!text-black font-semibold" /><x-text-input name="pax_online" type="number" min="0" value="0" class="mt-1 block w-full text-center text-black" required /></div>
                                                    <div><x-input-label value="Jatah Fisik (+)" class="!text-black font-semibold" /><x-text-input name="pax_physical" type="number" min="0" value="0" class="mt-1 block w-full text-center text-black" required /></div>
                                                </div>
                                                <p class="text-xs text-center mt-2 text-gray-500">Total Kuota Baru = Jatah Online + Jatah Fisik</p>
                                            </div>
                                            <div class="flex justify-end gap-2">
                                                <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                                                <x-primary-button>Update & Hitung</x-primary-button>
                                            </div>
                                        </form>
                                    </x-modal>

                                    {{-- MODAL DELETE --}}
                                    <x-modal name="delete-guest-{{ $guest->id }}" focusable>
                                        <form method="post" action="{{ route('guests.destroy', $guest->id) }}" class="p-6 text-left">
                                            @csrf @method('DELETE')
                                            <h2 class="text-lg font-medium text-white">Apakah Anda yakin?</h2>
                                            <p class="mt-1 text-sm text-red-500">Data tamu <strong>{{ $guest->name }}</strong> akan dihapus permanen.</p>
                                            <div class="mt-6 flex justify-end gap-3">
                                                <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                                                <x-danger-button>Hapus Tamu</x-danger-button>
                                            </div>
                                        </form>
                                    </x-modal>
                                </td>
                            </tr>
                            @empty
                            <tr class="bg-gray-300 border-b border-black">
                                <td colspan="8" class="py-4 text-center italic">
                                    {{ request('search') ? 'Tamu "'.request('search').'" tidak ditemukan.' : 'Belum ada data tamu.' }}
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL TAMPILKAN QR CODE SINGLE --}}
    <div x-show="qrModalOpen" class="fixed inset-0 z-[60] overflow-y-auto" style="display: none;">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" @click="qrModalOpen = false">
                <div class="absolute inset-0 bg-gray-900 opacity-90"></div>
            </div>

            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-sm w-full">
                <div class="bg-white p-6 text-center">
                    <h3 class="text-xl leading-6 font-black text-gray-900 mb-2 uppercase">QR CODE TAMU</h3>
                    <div class="bg-gray-100 p-4 rounded-lg mb-4 border border-gray-200 inline-block">
                        <img :src="qrImageSrc" alt="QR Code" class="w-48 h-48 object-contain mx-auto">
                    </div>
                    <p class="text-lg font-bold text-blue-900 uppercase tracking-wide" x-text="qrGuestName"></p>
                    <p class="text-xs text-gray-500 mt-1">Scan kode ini di pintu masuk.</p>
                    
                    <div class="mt-6 flex justify-center gap-3">
                        <button type="button" @click="qrModalOpen = false" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-6 rounded-full transition">
                            Tutup
                        </button>
                        <a :href="qrImageSrc" download="qrcode.png" target="_blank" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-full transition shadow-lg flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                            Download
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- FORM UNTUK BULK ACTION (DINAMIS) --}}
    <form id="bulk-action-form" method="POST" class="hidden">
        @csrf 
        <input type="hidden" name="_method" id="bulk-method" value="POST"> 
        <input type="hidden" name="ids" id="bulk-action-ids">
    </form>

    {{-- MODAL INPUT MANUAL --}}
    <x-modal name="manual-input-modal" focusable>
        <div class="p-6">
            <h2 class="text-lg font-bold text-white mb-4 border-b pb-2">Input Tamu Manual</h2>
            <form method="POST" action="{{ route('guests.store') }}">
                @csrf
                <input type="hidden" name="source" value="list_tamu">
                <div class="mb-4">
                    <x-input-label for="manual_name" value="Nama Tamu" />
                    <x-text-input id="manual_name" class="block mt-1 w-full uppercase bg-yellow-50 border-yellow-300" type="text" name="name" required autofocus placeholder="Contoh: BPK. BUDI" />
                </div>
                <div class="bg-gray-50 p-4 rounded border border-gray-200 mb-6">
                    <p class="text-xs font-bold text-gray-500 mb-2 uppercase text-center">Hitung Kuota (Penjumlahan)</p>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label value="Jatah Online (+)" class="!text-black font-semibold" />
                            <x-text-input name="pax_online" type="number" min="0" value="0" class="mt-1 block w-full text-center text-black" required />
                        </div>
                        <div>
                            <x-input-label value="Jatah Fisik (+)" class="!text-black font-semibold" />
                            <x-text-input name="pax_physical" type="number" min="0" value="1" class="mt-1 block w-full text-center text-black" required />
                        </div>
                    </div>
                    <p class="text-xs text-center mt-2 text-gray-500">Total Kuota = Jatah Online + Jatah Fisik</p>
                </div>
                <div class="flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                    <x-primary-button class="bg-indigo-600 hover:bg-indigo-700">Simpan</x-primary-button>
                </div>
            </form>
        </div>
    </x-modal>

    {{-- MODAL IMPORT --}}
    <x-modal name="import-guest-modal" focusable>
        <form method="post" action="{{ route('guests.import') }}" enctype="multipart/form-data" class="p-6">
            @csrf
            <h2 class="text-lg font-medium text-white">{{ __('Impor Data Tamu') }}</h2>
            <p class="mt-1 text-sm text-white/80 mb-4">{{ __('Silakan unggah file Excel (.xlsx) yang berisi daftar tamu.') }}</p>
            <div class="mt-4">
                <label class="block mb-2 text-sm font-medium text-white" for="file_input">Pilih File Excel</label>
                <input class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 focus:outline-none" id="file_input" type="file" name="file" accept=".xlsx, .xls, .csv" required>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">{{ __('Batal') }}</x-secondary-button>
                <x-primary-button class="bg-blue-600 hover:bg-blue-700">{{ __('Impor Data') }}</x-primary-button>
            </div>
        </form>
    </x-modal>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const selectAll = document.getElementById('select-all');
            const checkboxes = document.querySelectorAll('.checkbox-item');
            const bulkActionsGroup = document.getElementById('bulk-actions-group');
            const selectedCountDisplays = document.querySelectorAll('.selected-count-display');

            if(selectAll) {
                selectAll.addEventListener('change', function () {
                    checkboxes.forEach(checkbox => {
                        checkbox.checked = selectAll.checked;
                    });
                    toggleBulkActions();
                });
            }

            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', toggleBulkActions);
            });

            function toggleBulkActions() {
                // Seleksi ulang elemen checked agar nilainya selalu akurat
                const checkedCount = document.querySelectorAll('.checkbox-item:checked').length;
                selectedCountDisplays.forEach(el => el.innerText = checkedCount);
                
                if (checkedCount > 0) {
                    bulkActionsGroup.classList.remove('hidden');
                    bulkActionsGroup.classList.add('flex');
                } else {
                    bulkActionsGroup.classList.add('hidden');
                    bulkActionsGroup.classList.remove('flex');
                }
            }
        });

        // FUNGSI UNIVERSAL UNTUK AKSI MASSAL (QR & DELETE)
        function submitBulkAction(actionType) {
            const selectedIds = Array.from(document.querySelectorAll('.checkbox-item:checked')).map(cb => cb.value);
            
            if (selectedIds.length === 0) return;

            const form = document.getElementById('bulk-action-form');
            const idsInput = document.getElementById('bulk-action-ids');
            const methodInput = document.getElementById('bulk-method');

            idsInput.value = selectedIds.join(',');

            if (actionType === 'delete') {
                if(confirm('Yakin ingin MENGHAPUS ' + selectedIds.length + ' data tamu terpilih?')) {
                    form.action = "{{ route('guests.bulk_destroy') }}";
                    methodInput.value = 'DELETE';
                    form.target = "_self"; // Hapus buka di tab yang sama
                    form.submit();
                }
            } else if (actionType === 'qr') {
                // Untuk QR, buka di tab baru agar halaman tidak refresh/hilang selection
                form.action = "{{ route('guests.bulk_qr') }}";
                methodInput.value = 'POST';
                form.target = "_blank"; // Buka hasil PDF/Print di Tab Baru
                form.submit();
                
                // Kembalikan form target ke normal agar tidak error saat fitur lain dipakai
                setTimeout(() => { form.target = "_self"; }, 200);
            }
        }
    </script>
</x-app-layout>