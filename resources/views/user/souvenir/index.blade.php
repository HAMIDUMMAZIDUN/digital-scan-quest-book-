<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-black leading-tight">
            {{ __('Pos Souvenir') }}
        </h2>
    </x-slot>

    <div class="py-8 bg-white min-h-screen font-sans text-black" 
         x-data="{ 
            selectedGuest: { id: '', name: '', pax: 0, actual_pax: 0, souvenir_pax: 0 },
            historyGuest: { name: '', logs: [] },
            editingLog: { id: null, name: '', pax: 0 }, 
            deletingLog: { id: null, name: '' }, 
            paxInput: 1,
            isLoadingHistory: false,
            autoOpenName: '{{ session('not_found_name') }}',
            filterQuery: '',
            searchResults: [],
            searchLoading: false,
            selectedLogs: [],
            get allLogIds() {
                return Array.from(document.querySelectorAll('.log-checkbox')).map(el => el.value);
            },
            toggleAll() {
                if (this.selectedLogs.length === this.allLogIds.length) {
                    this.selectedLogs = [];
                } else {
                    this.selectedLogs = this.allLogIds;
                }
            }
         }"
         x-init="
            if (autoOpenName && autoOpenName.length > 0) {
                $dispatch('open-modal', 'manual-input-modal');
            }
         "
         @set-selected-guest.window="
            selectedGuest = $event.detail;
            let sisa = selectedGuest.pax - selectedGuest.souvenir_pax;
            paxInput = (sisa > 0) ? 1 : 0; 
            $dispatch('open-modal', 'checkin-modal');
         "
         @open-history.window="
            historyGuest.name = $event.detail.name;
            isLoadingHistory = true;
            $dispatch('open-modal', 'history-modal');
            fetch(`/guests/${$event.detail.id}/history`)
                .then(res => res.json())
                .then(data => {
                    historyGuest.logs = data;
                    isLoadingHistory = false;
                })
                .catch(err => {
                    console.error(err);
                    isLoadingHistory = false;
                });
         "
         @open-manual-input.window="$dispatch('open-modal', 'manual-input-modal');"
    >
         
        <div class="max-w-4xl mx-auto px-4">
            <div class="text-center mb-6">
                <h1 class="text-2xl md:text-3xl font-black text-black uppercase tracking-wide">DIGITAL GUESTBOOK SOUVENIR</h1>
                <p class="text-sm md:text-base font-bold text-gray-600 mt-1 uppercase">
                    {{ Auth::user()->name }} - POS PENGAMBILAN SOUVENIR
                </p>
            </div>

            <div class="mb-6 relative max-w-xl mx-auto text-center">
                @if(session('success'))
                    <div class="mb-4 bg-green-100 border border-black text-black px-4 py-3 rounded relative shadow-md">
                        <strong class="font-bold">BERHASIL!</strong><br>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-4 bg-red-100 border border-black text-black px-4 py-3 rounded relative shadow-md">
                        <strong class="font-bold">GAGAL!</strong><br>
                        <span>{{ session('error') }}</span>
                        @if(session('not_found_name'))
                            <div class="mt-2 border-t border-black pt-2">
                                <button type="button" x-on:click="$dispatch('open-modal', 'manual-input-modal')" class="text-sm font-bold underline">
                                    Input Manual "{{ session('not_found_name') }}" Sekarang?
                                </button>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="space-y-6">
                <div class="relative z-50">
                    <label class="block text-xs font-bold text-purple-600 mb-1 uppercase tracking-wide">Scanner / Input Souvenir</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                            <svg class="w-6 h-6 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="text" id="search-input" 
                               class="block w-full p-4 pl-12 text-lg text-black border-2 border-black rounded-lg bg-white focus:ring-0 shadow-lg" 
                               placeholder="Scan Barcode / Cari Nama..." autofocus autocomplete="off">
                    </div>
                    <div id="autocomplete-results" class="hidden absolute w-full bg-white border-2 border-black rounded-lg shadow-2xl mt-1 max-h-60 overflow-y-auto z-50"></div>
                </div>

                <div class="relative z-40">
                    <label class="block text-xs font-bold text-blue-600 mb-1 uppercase tracking-wide">Cek Status & Filter Riwayat</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                            <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="text" x-model="filterQuery"
                               @input.debounce.300ms="
                                    if(filterQuery.length < 2) { searchResults = []; return; }
                                    searchLoading = true;
                                    fetch(`{{ route('guests.ajax_search') }}?query=${encodeURIComponent(filterQuery)}`)
                                        .then(res => res.json())
                                        .then(data => { searchResults = data; searchLoading = false; })
                                        .catch(() => { searchLoading = false; });
                               "
                               class="block w-full p-3 pl-12 text-sm text-black border border-black rounded-lg bg-white focus:ring-0 shadow-sm" 
                               placeholder="Cari Status Nama Tamu..." autocomplete="off">
                    </div>
                    <div x-show="searchResults.length > 0 && filterQuery.length >= 2" 
                         @click.away="searchResults = []"
                         class="absolute w-full bg-white border border-black rounded-lg shadow-xl mt-1 max-h-60 overflow-y-auto z-50">
                        <template x-for="guest in searchResults" :key="guest.id">
                            <div class="p-3 border-b border-gray-100 hover:bg-gray-50 flex justify-between items-center cursor-pointer" @click="filterQuery = guest.name; searchResults = []">
                                <div>
                                    <p class="font-bold text-black uppercase text-sm" x-text="guest.name"></p>
                                    <p class="text-xs text-black opacity-60">Jatah: <span x-text="guest.pax"></span></p>
                                </div>
                                <div class="text-right text-[10px] font-bold border border-black px-2 py-1 rounded" :class="guest.souvenir_pax > 0 ? 'bg-gray-200' : 'bg-white'">
                                    <span x-text="guest.souvenir_pax > 0 ? 'SUDAH AMBIL' : 'BELUM AMBIL'"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Table Riwayat dengan Styling yang Sama Seperti Server 1 --}}
            <div class="border border-black rounded-lg overflow-hidden shadow-lg mt-8 relative z-0">
                <div class="bg-black text-white p-3 font-bold uppercase tracking-wider text-center flex justify-between items-center">
                    <span class="flex-1 text-left md:text-center">Riwayat Pengambilan Terkini</span>
                    <div class="flex items-center gap-2">
                        <div x-show="filterQuery.length > 0" class="text-xs bg-white text-black px-2 py-1 rounded hidden sm:block">Filter: <span x-text="filterQuery"></span></div>
                        <button x-show="selectedLogs.length > 0" 
                                x-on:click="$dispatch('open-modal', 'bulk-delete-modal')"
                                class="bg-red-600 hover:bg-red-700 text-white text-[10px] px-3 py-1 rounded-md transition font-black">
                            HAPUS TERPILIH (<span x-text="selectedLogs.length"></span>)
                        </button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white">
                        <thead class="bg-gray-100 border-b border-gray-300">
                            <tr>
                                <th class="py-3 px-4 text-center">
                                    <input type="checkbox" @click="toggleAll()" :checked="selectedLogs.length === allLogIds.length && allLogIds.length > 0" class="rounded border-gray-300 text-purple-600 focus:ring-purple-500 cursor-pointer">
                                </th>
                                <th class="py-3 px-4 text-center text-xs font-bold text-gray-600 uppercase">No.</th>
                                <th class="py-3 px-4 text-left text-xs font-bold text-gray-600 uppercase">Waktu</th>
                                <th class="py-3 px-4 text-left text-xs font-bold text-gray-600 uppercase">Nama Tamu</th>
                                <th class="py-3 px-4 text-center text-xs font-bold text-gray-600 uppercase">Diambil</th>
                                <th class="py-3 px-4 text-center text-xs font-bold text-gray-600 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($logs as $index => $log)
                                <tr class="hover:bg-purple-50 transition"
                                    data-name="{{ strtolower($log->guest->name) }}"
                                    x-show="filterQuery === '' || $el.dataset.name.includes(filterQuery.toLowerCase())">
                                    <td class="py-3 px-4 text-center">
                                        <input type="checkbox" value="{{ $log->id }}" x-model="selectedLogs" class="log-checkbox rounded border-gray-300 text-purple-600 focus:ring-purple-500 cursor-pointer">
                                    </td>
                                    <td class="py-3 px-4 text-center text-sm text-gray-600 whitespace-nowrap">{{ $index + 1 }}</td>
                                    <td class="py-3 px-4 text-sm font-mono text-gray-800 font-bold">
                                        {{ \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('H:i:s') }}
                                    </td>
                                    <td class="py-3 px-4 text-sm font-bold text-gray-900 uppercase">{{ $log->guest->name }}</td>
                                    <td class="py-3 px-4 text-sm text-center font-bold text-purple-600">+ {{ $log->pax }} Pcs</td>
                                    <td class="py-3 px-4 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <button type="button" class="text-yellow-600 hover:text-yellow-800 hover:bg-yellow-50 p-1 rounded transition" 
                                                    title="Edit"
                                                    x-on:click="editingLog = { id: {{ $log->id }}, name: '{{ $log->guest->name }}', pax: {{ $log->pax }} }; $dispatch('open-modal', 'edit-log-modal');">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </button>
                                            <button type="button" class="text-red-600 hover:text-red-800 hover:bg-red-50 p-1 rounded transition" 
                                                    title="Hapus"
                                                    x-on:click="deletingLog = { id: {{ $log->id }}, name: '{{ $log->guest->name }}' }; $dispatch('open-modal', 'delete-log-modal');">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-8 text-center text-gray-500 italic">Belum ada pengambilan hari ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <x-modal name="checkin-modal" focusable>
            <div class="p-6 text-white">
                <h2 class="text-lg font-bold mb-4 border-b border-white pb-2 uppercase">Konfirmasi Souvenir</h2>
                <div class="mb-5 bg-purple-50 p-4 border border-black rounded-lg">
                    <p class="text-xs font-bold uppercase mb-1 text-black">Nama Tamu:</p>
                    <p class="text-2xl font-black uppercase leading-none text-black" x-text="selectedGuest.name"></p>
                    <div class="grid grid-cols-3 gap-2 mt-4 text-center">
                        <div class="bg-black p-2 border border-black shadow-sm"><span class="block text-[10px] font-bold uppercase">Jatah</span><span class="block font-black text-xl" x-text="selectedGuest.pax"></span></div>
                        <div class="bg-black p-2 border border-black shadow-sm"><span class="block text-[10px] font-bold uppercase">Ambil</span><span class="block font-black text-xl text-purple-400" x-text="selectedGuest.souvenir_pax"></span></div>
                        <div class="bg-black p-2 border border-black shadow-sm">
                            <span class="block text-[10px] font-bold uppercase" :class="(selectedGuest.pax - selectedGuest.souvenir_pax) <= 0 ? 'text-red-500' : 'text-blue-400'">Sisa</span>
                            <span class="block font-black text-xl" x-text="selectedGuest.pax - selectedGuest.souvenir_pax"></span>
                        </div>
                    </div>
                </div>

                <template x-if="selectedGuest.pax - selectedGuest.souvenir_pax > 0">
                    <form method="GET" action="{{ route('souvenir') }}">
                        <input type="hidden" name="guest_id" x-bind:value="selectedGuest.id">
                        <div class="mb-6 text-center text-black">
                            <label class="block text-sm font-bold mb-2 uppercase">Jumlah Souvenir Diambil:</label>
                            <input class="block w-full text-center text-4xl font-black border-2 border-black rounded-lg bg-white text-black py-4" 
                                   type="number" name="pax_in" x-model.number="paxInput" min="1" :max="selectedGuest.pax - selectedGuest.souvenir_pax" required />
                        </div>
                        <button type="submit" class="bg-black text-white w-full justify-center py-4 text-lg font-black rounded-lg uppercase tracking-widest shadow-lg">SERAHKAN SOUVENIR</button>
                    </form>
                </template>

                <template x-if="selectedGuest.pax - selectedGuest.souvenir_pax <= 0">
                    <div class="text-center py-6 text-black">
                        <h3 class="text-xl font-black text-red-600 uppercase mb-2">JATAH SOUVENIR HABIS!</h3>
                        <p class="text-sm mb-6 font-bold">Tamu ini sudah mengambil semua jatah souvenir.</p>
                        <x-secondary-button x-on:click="$dispatch('close')" class="w-full justify-center border-black">Tutup</x-secondary-button>
                    </div>
                </template>
            </div>
        </x-modal>

        <x-modal name="manual-input-modal" focusable>
            <div class="p-6 text-black">
                <h2 class="text-lg font-bold mb-4 border-b border-black pb-2 uppercase">Input Manual</h2>
                <form method="POST" action="{{ route('guests.store') }}">
                    @csrf
                    <input type="hidden" name="from_souvenir" value="1"> 
                    <input type="hidden" name="source" value="souvenir">
                    <div class="mb-4">
                        <label class="block font-bold text-sm uppercase">Nama Tamu</label>
                        <input id="manual_name" type="text" name="name" 
                               class="block mt-1 w-full bg-black text-white border-2 border-black rounded-lg uppercase font-black p-4 focus:ring-2 focus:ring-blue-500 shadow-lg" 
                               x-model="autoOpenName" required autofocus />
                    </div>
                    <div class="mb-6">
                        <label class="block font-bold text-sm uppercase">Jumlah Souvenir</label>
                        <input type="number" name="pax_physical" value="1" min="1" class="block mt-1 w-full border-2 border-black rounded-lg p-3 font-bold bg-white" required />
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 bg-blue-600 text-white font-black py-4 rounded-lg uppercase shadow-md hover:bg-blue-700">Simpan & Berikan</button>
                        <button type="button" x-on:click="$dispatch('close')" class="flex-1 border-2 border-black font-black uppercase rounded-lg hover:bg-gray-100">Batal</button>
                    </div>
                </form>
            </div>
        </x-modal>

        <x-modal name="bulk-delete-modal" focusable>
            <div class="p-6 text-white text-center">
                <h2 class="text-lg font-bold mb-4 border-b border-black pb-2 uppercase text-red-600">Hapus Masal</h2>
                <p class="mb-6">Hapus <span class="font-black" x-text="selectedLogs.length"></span> riwayat pengambilan terpilih? Kuota souvenir tamu akan dikembalikan.</p>
                <form method="POST" action="{{ route('guests.logs.bulk_destroy') }}">
                    @csrf @method('DELETE')
                    <template x-for="id in selectedLogs" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white font-black py-4 rounded-lg uppercase transition">Ya, Hapus Semua</button>
                        <button type="button" x-on:click="$dispatch('close')" class="flex-1 border-2 border-red hover:bg-gray-100 font-black uppercase rounded-lg transition">Batal</button>
                    </div>
                </form>
            </div>
        </x-modal>

        <x-modal name="edit-log-modal" focusable>
            <div class="p-6 text-black">
                <h2 class="text-lg font-bold mb-4 border-b border-black pb-2 uppercase">Edit Data</h2>
                <form method="POST" action="{{ route('guests.logs.update') }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="log_id" :value="editingLog.id">
                    <p class="mb-4 font-black uppercase text-gray-700" x-text="editingLog.name"></p>
                    <input class="w-full text-center text-4xl font-black border-2 border-black rounded-lg py-3 bg-white focus:ring-purple-500 focus:border-purple-500" type="number" name="pax" x-model="editingLog.pax" min="1" required>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-black w-full py-4 rounded-md mt-6 uppercase shadow-md transition">Simpan Perubahan</button>
                </form>
            </div>
        </x-modal>

        <x-modal name="delete-log-modal" focusable>
            <div class="p-6 text-black text-center">
                <h2 class="text-lg font-bold mb-4 border-b border-black pb-2 uppercase text-red-600">Hapus Data</h2>
                <p class="mb-6">Hapus riwayat pengambilan souvenir untuk <strong x-text="deletingLog.name" class="uppercase"></strong>?</p>
                <form method="POST" action="{{ route('guests.logs.destroy') }}">
                    @csrf @method('DELETE')
                    <input type="hidden" name="log_id" :value="deletingLog.id">
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white font-black py-3 rounded-lg uppercase transition">Hapus</button>
                        <x-secondary-button x-on:click="$dispatch('close')" class="flex-1 border-black justify-center transition">Batal</x-secondary-button>
                    </div>
                </form>
            </div>
        </x-modal>

    </div> 

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('search-input');
            const resultsDiv = document.getElementById('autocomplete-results');
            let debounceTimer;

            searchInput.addEventListener('input', function() {
                const query = this.value;
                clearTimeout(debounceTimer);
                if (query.length < 2) { resultsDiv.classList.add('hidden'); return; }
                debounceTimer = setTimeout(() => {
                    fetch(`{{ route('guests.ajax_search') }}?query=${encodeURIComponent(query)}`)
                        .then(res => res.json())
                        .then(data => {
                            resultsDiv.innerHTML = '';
                            if (data.length > 0) {
                                resultsDiv.classList.remove('hidden');
                                data.forEach(guest => {
                                    const sisa = guest.pax - (guest.souvenir_pax || 0);
                                    const isFull = sisa <= 0;
                                    const item = document.createElement('div');
                                    item.className = `p-3 border-b hover:bg-purple-50 cursor-pointer flex justify-between items-center text-black ${isFull ? 'bg-red-50' : ''}`;
                                    item.innerHTML = `<div><span class="font-bold uppercase text-sm">${guest.name}</span><br><span class="text-[10px] ${isFull ? 'text-red-600' : 'text-purple-600'} font-bold">${isFull ? '(JATAH HABIS)' : 'Sisa: ' + sisa}</span></div><span class="text-[10px] border border-black px-2 py-1 rounded font-bold bg-white">Total: ${guest.pax}</span>`;
                                    item.addEventListener('click', () => {
                                        window.dispatchEvent(new CustomEvent('set-selected-guest', { detail: { ...guest, souvenir_pax: guest.souvenir_pax || 0 } }));
                                        resultsDiv.classList.add('hidden'); searchInput.value = '';
                                    });
                                    resultsDiv.appendChild(item);
                                });
                            } else {
                                resultsDiv.classList.remove('hidden');
                                resultsDiv.innerHTML = `<div class="p-4 text-center text-sm text-black">Tamu tidak ditemukan. <button type="button" onclick="openManualInput('${query}')" class="font-black underline text-blue-600 hover:text-blue-800">Input Manual?</button></div>`;
                            }
                        });
                }, 300);
            });

            window.openManualInput = function(name) {
                const inputManual = document.getElementById('manual_name');
                if(inputManual) inputManual.value = name.toUpperCase();
                window.dispatchEvent(new CustomEvent('open-manual-input'));
                resultsDiv.classList.add('hidden'); searchInput.value = '';
            }

            document.addEventListener('click', (e) => {
                if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) resultsDiv.classList.add('hidden');
            });
        });
    </script>
</x-app-layout>