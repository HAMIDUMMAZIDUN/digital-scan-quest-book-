<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Scan Bacaan') }}
        </h2>
    </x-slot>

    {{-- Main Container --}}
    <div class="py-8 bg-white min-h-screen font-sans" 
         x-data="{ 
            selectedGuest: { id: '', name: '', pax: 0, actual_pax: 0, souvenir_pax: 0 },
            historyGuest: { name: '', logs: [] },
            editingLog: { id: null, name: '', pax: 0 }, 
            deletingLog: { id: null, name: '' }, 
            
            // STATE UNTUK KAMERA
            cameraGuest: { id: null, name: '' }, 
            cameraModalOpen: false, 
            checkinCameraActive: false,
            photoPreview: null,
            stream: null,
            isCheckinCamera: false, 

            paxInput: 1,
            isLoadingHistory: false,
            autoOpenName: '{{ session('not_found_name') }}',
            filterQuery: '',    
            searchResults: [],  
            searchLoading: false,

            // Hitung sisa (Bisa Minus untuk Unlimited)
            get sisaKuota() {
                return this.selectedGuest.pax - this.selectedGuest.actual_pax;
            },

            // FUNGSI KAMERA
            startCamera(fromCheckin = false) {
                this.isCheckinCamera = fromCheckin;
                this.photoPreview = null;

                if(fromCheckin) {
                    this.checkinCameraActive = true;
                } else {
                    this.cameraModalOpen = true;
                }
                
                this.$nextTick(() => {
                    let videoEl = fromCheckin ? this.$refs.videoElementCheckin : this.$refs.videoElement;
                    
                    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                        navigator.mediaDevices.getUserMedia({ video: true })
                            .then(stream => {
                                this.stream = stream;
                                videoEl.srcObject = stream;
                                videoEl.play();
                            })
                            .catch(err => {
                                console.error('Error akses kamera:', err);
                                alert('Gagal mengakses kamera. Pastikan izin diberikan.');
                                this.stopCamera();
                            });
                    } else {
                        alert('Browser tidak mendukung akses kamera.');
                    }
                });
            },

            stopCamera() {
                if (this.stream) {
                    this.stream.getTracks().forEach(track => track.stop());
                    this.stream = null;
                }
                this.cameraModalOpen = false;
                this.checkinCameraActive = false;
            },

            takePicture(fromCheckin = false) {
                let video = fromCheckin ? this.$refs.videoElementCheckin : this.$refs.videoElement;
                let canvas = fromCheckin ? this.$refs.canvasElementCheckin : this.$refs.canvasElement;
                
                if (video && video.srcObject) {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    
                    this.photoPreview = canvas.toDataURL('image/jpeg');

                    canvas.toBlob(blob => {
                        const file = new File([blob], 'wajah_tamu.jpg', { type: 'image/jpeg' });
                        const container = new DataTransfer();
                        container.items.add(file);
                        
                        let inputId = fromCheckin ? 'checkin_photo_input' : 'table_photo_input';
                        const fileInput = document.getElementById(inputId);
                        if(fileInput) fileInput.files = container.files;
                    }, 'image/jpeg');

                    this.stopCamera();
                }
            },
            
            resetCheckinForm() {
                this.paxInput = 1; // Default 1
                this.photoPreview = null;
                this.checkinCameraActive = false;
                let fileInput = document.getElementById('checkin_photo_input');
                if(fileInput) fileInput.value = '';
            }
         }"
         x-init="
            if (autoOpenName) {
                $dispatch('open-modal', 'manual-input-modal');
            }
         "
         @set-selected-guest.window="
            selectedGuest = $event.detail;
            resetCheckinForm(); 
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
                .catch(err => { console.error(err); isLoadingHistory = false; });
         "
         @open-manual-input.window="$dispatch('open-modal', 'manual-input-modal');"
    >
          
        <div class="max-w-4xl mx-auto px-4">
            <div class="text-center mb-6">
                <h1 class="text-2xl md:text-3xl font-black text-black uppercase tracking-wide">DIGITAL GUESTBOOK SERVER 1</h1>
                <p class="text-sm md:text-base font-bold text-black mt-1 uppercase">
                    {{ Auth::user()->name }} - PINTU MASUK UTAMA
                </p>
            </div>

            {{-- ALERT MESSAGES --}}
            <div class="mb-6 relative max-w-xl mx-auto">
                @if(session('success'))
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative text-center shadow-md animate-pulse">
                        <strong class="font-bold text-lg">SUKSES!</strong><br>
                        <span class="block sm:inline">{{ session('success') }}</span>
                    </div>
                @endif
                @if(session('warning'))
                    <div class="mb-4 bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded relative text-center shadow-md">
                        <strong class="font-bold text-lg">PERINGATAN!</strong><br>
                        <span class="block sm:inline">{{ session('warning') }}</span>
                    </div>
                @endif
                @if(session('error'))
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative text-center shadow-md">
                        <strong class="font-bold text-lg">GAGAL!</strong><br>
                        <span class="block sm:inline">{{ session('error') }}</span>
                        @if(session('not_found_name'))
                            <div class="mt-2 border-t border-red-200 pt-2">
                                <button type="button" x-on:click="$dispatch('open-modal', 'manual-input-modal')" class="text-sm font-bold underline hover:text-red-900">
                                    Input Manual "{{ session('not_found_name') }}" Sekarang?
                                </button>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- === 1. SEARCH BAR UTAMA (SCANNER) === --}}
                {{-- PERBAIKAN: z-50 agar dropdown muncul paling atas dan tidak nabrak --}}
                <div class="relative z-50">
                    <label class="block text-xs font-bold text-gray-500 mb-1 uppercase tracking-wide">Scanner / Input Check-In (Hijau)</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                        </div>
                        <form method="GET" action="{{ route('server1') }}">
                            <input type="text" id="search-input" name="search" 
                                   class="block w-full p-4 pl-12 text-lg text-gray-900 border-2 border-green-500 rounded-lg bg-white focus:ring-green-500 focus:border-green-700 shadow-lg" 
                                   placeholder="Scan Barcode / Ketik Nama Tamu..." autofocus autocomplete="off">
                        </form>
                    </div>
                    {{-- DROPDOWN HASIL: Tambah z-50 --}}
                    <div id="autocomplete-results" class="hidden absolute w-full bg-white border border-gray-300 rounded-lg shadow-2xl mt-1 max-h-60 overflow-y-auto z-50"></div>
                </div>

                {{-- === 2. FILTER RIWAYAT (BAWAH) === --}}
                {{-- PERBAIKAN: z-0 agar berada di layer bawah dropdown --}}
                <div class="mt-6 relative z-0">
                    <label class="block text-xs font-bold text-gray-500 mb-1 uppercase tracking-wide">Cek Status & Filter Riwayat</label>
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
                               class="block w-full p-3 pl-12 text-sm text-gray-900 border border-blue-300 rounded-lg bg-blue-50 focus:ring-blue-500 focus:border-blue-500 shadow-sm" 
                               placeholder="Cari Nama Tamu..." autocomplete="off">
                        <div x-show="searchLoading" class="absolute inset-y-0 right-0 flex items-center pr-3">
                            <svg class="animate-spin h-5 w-5 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        </div>
                    </div>
                    <div x-show="searchResults.length > 0 && filterQuery.length >= 2" 
                         @click.away="searchResults = []"
                         class="absolute w-full bg-white border border-blue-200 rounded-lg shadow-xl mt-1 max-h-60 overflow-y-auto z-50">
                        <template x-for="guest in searchResults" :key="guest.id">
                            <div class="p-3 border-b hover:bg-blue-50 flex justify-between items-center group">
                                <div><p class="font-bold text-gray-800 uppercase text-sm" x-text="guest.name"></p><p class="text-xs text-gray-500">Total Pax: <span x-text="guest.pax"></span></p></div>
                                <div class="text-right">
                                    <template x-if="guest.actual_pax > 0"><div class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-bold border border-green-200">SUDAH MASUK <span class="block text-[10px] font-normal" x-text="'(' + guest.actual_pax + ' orang)'"></span></div></template>
                                    <template x-if="!guest.actual_pax || guest.actual_pax == 0"><div class="bg-red-100 text-red-800 px-2 py-1 rounded text-xs font-bold border border-red-200">BELUM MASUK</div></template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Table Riwayat --}}
            <div class="border border-black rounded-lg overflow-hidden shadow-lg mt-8">
                <div class="bg-black text-white p-3 font-bold uppercase tracking-wider text-center flex justify-between items-center">
                    <span class="flex-1">Riwayat Masuk Terkini</span>
                    <div x-show="filterQuery.length > 0" class="text-xs bg-white text-black px-2 py-1 rounded">Filter: <span x-text="filterQuery"></span></div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white">
                        <thead class="bg-gray-100 border-b border-gray-300">
                            <tr>
                                <th class="py-3 px-4 text-center text-xs font-bold text-gray-600 uppercase">No.</th>
                                <th class="py-3 px-4 text-left text-xs font-bold text-gray-600 uppercase">Waktu</th>
                                <th class="py-3 px-4 text-left text-xs font-bold text-gray-600 uppercase">Tanggal</th>
                                <th class="py-3 px-4 text-left text-xs font-bold text-gray-600 uppercase">Nama Tamu</th>
                                <th class="py-3 px-4 text-center text-xs font-bold text-gray-600 uppercase">Jumlah</th>
                                <th class="py-3 px-4 text-center text-xs font-bold text-gray-600 uppercase">Status Kuota</th>
                                <th class="py-3 px-4 text-center text-xs font-bold text-gray-600 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($logs as $index => $log)
                                <tr class="hover:bg-green-50 transition"
                                    data-name="{{ strtolower($log->guest->name) }}"
                                    x-show="filterQuery === '' || $el.dataset.name.includes(filterQuery.toLowerCase())">
                                    <td class="py-3 px-4 text-center text-sm text-gray-600 whitespace-nowrap">{{ $index + 1 }}</td>
                                    <td class="py-3 px-4 text-sm font-mono text-gray-800 font-bold">{{ \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('H:i:s') }}</td>
                                    <td class="py-3 px-4 text-sm text-gray-600 whitespace-nowrap">{{ \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('d M Y') }}</td>
                                    <td class="py-3 px-4 text-sm font-bold text-gray-900 uppercase">{{ $log->guest->name }}</td>
                                    <td class="py-3 px-4 text-sm text-center font-bold text-green-600">+ {{ $log->pax }} Orang</td>
                                    <td class="py-3 px-4 text-center">
                                        <div class="flex flex-col justify-center items-center">
                                            <div class="text-sm">
                                                <span class="font-black {{ $log->guest->actual_pax > $log->guest->pax ? 'text-red-600' : 'text-gray-800' }}">{{ $log->guest->actual_pax }}</span>
                                                <span class="text-gray-400 mx-1">/</span>
                                                <span class="font-bold text-gray-500">{{ $log->guest->pax }}</span>
                                            </div>
                                            <span class="text-[9px] text-gray-400 uppercase tracking-tighter">(Masuk / Jatah)</span>
                                            {{-- Indikator Overlimit di Tabel --}}
                                            @if($log->guest->actual_pax > $log->guest->pax)
                                                <span class="text-[9px] text-red-600 font-bold bg-red-100 px-1 rounded">OVER</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                         <div class="flex items-center justify-center gap-2">
                                            <button type="button" class="text-yellow-600 hover:text-yellow-800 hover:bg-yellow-50 p-1 rounded transition" title="Edit" x-on:click="editingLog = { id: {{ $log->id }}, name: '{{ $log->guest->name }}', pax: {{ $log->pax }} }; $dispatch('open-modal', 'edit-log-modal');"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg></button>
                                            <button type="button" class="text-red-600 hover:text-red-800 hover:bg-red-50 p-1 rounded transition" title="Hapus" x-on:click="deletingLog = { id: {{ $log->id }}, name: '{{ $log->guest->name }}' }; $dispatch('open-modal', 'delete-log-modal');"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>
                                            <button type="button" class="text-blue-500 hover:text-blue-700 hover:bg-blue-50 p-1 rounded transition" title="Riwayat" x-on:click="$dispatch('open-history', { id: {{ $log->guest->id }}, name: '{{ $log->guest->name }}' })"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg></button>
                                         </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-8 text-center text-gray-500 italic">Belum ada tamu masuk hari ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="mt-6 text-center">
                <a href="{{ route('server1') }}" class="inline-flex items-center text-sm text-green-600 hover:text-green-800 font-semibold">Refresh Halaman</a>
            </div>
        </div>

       {{-- MODAL CHECK-IN --}}
        <x-modal name="checkin-modal" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-white mb-4 border-b pb-2">Check-In Pintu Masuk</h2>
                
                <div class="mb-5 p-4 rounded-lg border" :class="sisaKuota <= 0 ? 'bg-red-50 border-red-200' : 'bg-green-50 border-green-200'">
                    <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Nama Tamu:</p>
                    <p class="text-2xl font-black uppercase leading-none" :class="sisaKuota <= 0 ? 'text-red-900' : 'text-green-900'" x-text="selectedGuest.name"></p>
                    
                    <div class="grid grid-cols-3 gap-2 mt-4 text-center">
                        <div class="bg-white p-2 rounded border border-gray-300 shadow-sm"><span class="block text-xs text-gray-500 uppercase">Jatah</span><span class="block font-black text-xl text-gray-800" x-text="selectedGuest.pax"></span></div>
                        <div class="bg-white p-2 rounded border border-gray-300 shadow-sm"><span class="block text-xs text-gray-500 uppercase">Masuk</span><span class="block font-black text-xl text-green-600" x-text="selectedGuest.actual_pax"></span></div>
                        <div class="bg-white p-2 rounded border border-gray-300 shadow-sm">
                            <span class="block text-xs text-gray-500 uppercase">Sisa</span>
                            <span class="block font-black text-xl" :class="sisaKuota <= 0 ? 'text-red-600 font-extrabold' : 'text-blue-600'" x-text="sisaKuota"></span>
                        </div>
                    </div>
                </div>

        {{-- ALERT JIKA FULL (MERAH & TEGAS) --}}
        <template x-if="sisaKuota <= 0">
            <div class="mb-4 bg-red-600 text-white p-4 rounded-lg text-center shadow-lg animate-bounce">
                <strong class="text-lg">🚫 KUOTA SUDAH HABIS!</strong><br>
                <span class="text-sm">Tamu ini tidak dapat melakukan check-in lagi.</span>
            </div>
        </template>

        {{-- FORM CHECKIN --}}
        <form method="POST" action="{{ route('server1.checkin') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="guest_id" x-bind:value="selectedGuest.id">
            
            <div class="mb-4" x-show="sisaKuota > 0">
                <label class="block text-sm font-bold text-black-700 mb-2 uppercase">Jumlah Masuk Sekarang?</label>
                <input class="block w-full text-center text-black text-4xl font-black border-2 border-green-600 rounded-lg shadow-lg" 
                       type="number" 
                       name="pax_in" 
                       x-model.number="paxInput" 
                       min="1" 
                       :max="sisaKuota"
                       required />
            </div>

            {{-- KAMERA TETAP BISA DILIHAT TAPI KONFIRMASI DIKUNCI --}}
            <div class="mb-6 border-t pt-4" x-show="sisaKuota > 0">
                <label class="block text-sm font-bold text-white-700 mb-2 uppercase text-center text-gray-800">Foto Wajah (Opsional)</label>
                </div>

            <div class="flex justify-end gap-3 pt-3 border-t">
                <x-secondary-button x-on:click="$dispatch('close'); stopCamera()" class="border-gray-300 text-gray-700 hover:bg-gray-100">Tutup</x-secondary-button>
                
                {{-- TOMBOL LOCK: Otomatis mati jika sisa kuota 0 --}}
                <button type="submit" 
                        x-show="sisaKuota > 0"
                        class="bg-green-700 hover:bg-green-800 text-white border border-transparent rounded-md px-4 py-3 text-lg font-bold w-full transition duration-150 ease-in-out">
                    KONFIRMASI MASUK
                </button>
                
                <button type="button" 
                        x-show="sisaKuota <= 0"
                        disabled
                        class="bg-gray-400 text-white cursor-not-allowed rounded-md px-4 py-3 text-lg font-bold w-full">
                    SISA KUOTA KOSONG
                </button>
            </div>
        </form>
    </div>
</x-modal>

        {{-- MODAL LIVE KAMERA (TABEL) --}}
        <div x-show="cameraModalOpen" class="fixed inset-0 z-[60] overflow-y-auto" style="display: none;">
            <div class="flex items-center justify-center min-h-screen px-4">
                <div class="fixed inset-0 bg-gray-900 opacity-90" @click="stopCamera()"></div>
                <div class="inline-block bg-white rounded-lg overflow-hidden shadow-xl transform transition-all max-w-lg w-full p-4 relative">
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Ambil Foto: <span x-text="cameraGuest.name"></span></h3>
                    <div class="bg-black relative h-64 mb-4">
                        <video x-ref="videoElement" class="w-full h-full object-cover transform scale-x-[-1]" autoplay playsinline></video>
                    </div>
                    <div x-show="photoPreview" class="mb-4 text-center">
                        <img :src="photoPreview" class="h-32 mx-auto rounded border">
                    </div>
                    <form action="{{ route('guests.upload_photo') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="guest_id" :value="cameraGuest.id">
                        <input type="file" name="photo" id="table_photo_input" class="hidden">
                        <canvas x-ref="canvasElement" class="hidden"></canvas>
                        <div class="flex justify-between">
                            <button type="button" @click="stopCamera()" class="bg-gray-300 px-4 py-2 rounded font-bold">Batal</button>
                            <div class="flex gap-2">
                                <button type="button" @click="takePicture(false)" class="bg-blue-600 text-white px-4 py-2 rounded font-bold">Jepret</button>
                                <button type="submit" x-show="photoPreview" class="bg-green-600 text-white px-4 py-2 rounded font-bold">Simpan</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- MODAL MANUAL INPUT --}}
        <x-modal name="manual-input-modal" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">Input Tamu Manual</h2>
                <form method="POST" action="{{ route('guests.store') }}">
                    @csrf
                    <input type="hidden" name="source" value="server1">
                    <div class="mb-4">
                        <x-input-label for="manual_name" value="Nama Tamu" />
                        <x-text-input id="manual_name" class="block mt-1 w-full uppercase bg-yellow-50 border-yellow-300" type="text" name="name" :value="session('not_found_name')" required autofocus />
                    </div>
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div><x-input-label value="Jatah Online (Pax)" /><x-text-input name="pax_online" type="number" min="0" value="0" class="mt-1 block w-full bg-gray-100" required /></div>
                        <div><x-input-label value="Jatah Fisik (Pax)" /><x-text-input name="pax_physical" type="number" min="0" value="1" class="mt-1 block w-full border-green-500 focus:ring-green-500" required /></div>
                    </div>
                    <div class="flex justify-end gap-3"><x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button><x-primary-button class="bg-green-600 hover:bg-green-700 shadow-lg">Simpan & Check In</x-primary-button></div>
                </form>
            </div>
        </x-modal>

        {{-- MODAL HISTORY (RIWAYAT LENGKAP PER TAMU) --}}
        <x-modal name="history-modal" focusable>
            <div class="p-6 text-black">
                <h2 class="text-lg font-bold mb-4 border-b border-white text-white pb-2 uppercase">Riwayat Pengambilan</h2>
                <div class="mb-4 text-center">
                    <p class="text-xs text-white uppercase tracking-widest">Nama Tamu:</p>
                    <p class="text-xl font-black text-blue-700 uppercase" x-text="historyGuest.name"></p>
                </div>
                
                <div x-show="isLoadingHistory" class="py-10 text-center">
                    <svg class="animate-spin h-8 w-8 text-purple-600 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <p class="mt-2 text-sm font-bold text-gray-500">Memuat data...</p>
                </div>

                <div x-show="!isLoadingHistory">
                    <div class="border border-black rounded overflow-hidden">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-100 border-b border-black">
                                <tr>
                                    <th class="py-2 px-4 text-left font-bold uppercase text-[10px]">Waktu & Tanggal</th>
                                    <th class="py-2 px-4 text-center font-bold uppercase text-[10px]">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <template x-for="log in historyGuest.logs" :key="log.id">
                                    <tr class="hover:bg-blue-700 transition">
                                        <td class="py-2 px-4 font-mono">
                                            <span x-text="log.time" class="font-bold text-white"></span> 
                                            <span x-text="log.date" class="text-[10px] text-white ml-1"></span>
                                        </td>
                                        <td class="py-2 px-4 text-center font-black text-blue-700" x-text="log.pax"></td>
                                    </tr>
                                </template>
                                <template x-if="historyGuest.logs.length === 0">
                                    <tr>
                                        <td colspan="2" class="py-8 text-center italic text-gray-400">Belum ada catatan riwayat.</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-6">
                        <x-secondary-button x-on:click="$dispatch('close')" class="w-full justify-center border-black font-black uppercase">Tutup</x-secondary-button>
                    </div>
                </div>
            </div>
        </x-modal>

        {{-- MODAL EDIT --}}
        <x-modal name="edit-log-modal" focusable>
            <div class="p-6 text-white">
                <h2 class="text-lg font-bold mb-4 border-b border-black pb-2 uppercase">Edit Data</h2>
                <form method="POST" action="{{ route('guests.logs.update') }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="log_id" :value="editingLog.id">
                    <p class="mb-4 font-black uppercase text-white" x-text="editingLog.name"></p>
                    <input class="w-full text-center text-4xl font-black border-2 border-black rounded-lg py-3 bg-white text-blue-700 focus:ring-purple-500 focus:border-purple-500" type="number" name="pax" x-model="editingLog.pax" min="1" required>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-black w-full py-4 rounded-md mt-6 uppercase shadow-md transition">Simpan Perubahan</button>
                </form>
            </div>
        </x-modal>

        {{-- MODAL DELETE --}}
        <x-modal name="delete-log-modal" focusable>
             <div class="p-6">
                <h2 class="text-lg font-bold text-red-900 mb-4">Hapus Check-In?</h2>
                <form method="POST" action="{{ route('guests.logs.destroy') }}">@csrf @method('DELETE')<input type="hidden" name="log_id" :value="deletingLog.id"><div class="flex justify-end gap-3"><x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button><x-danger-button>Hapus</x-danger-button></div></form>
            </div>
        </x-modal>

    </div> 

    {{-- SCRIPT ASLI UNTUK SCANNER UTAMA --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('search-input');
            const resultsDiv = document.getElementById('autocomplete-results');
            let debounceTimer;

            searchInput.focus();

            searchInput.addEventListener('input', function() {
                const query = this.value;
                clearTimeout(debounceTimer);
                if (query.length < 2) { resultsDiv.classList.add('hidden'); resultsDiv.innerHTML = ''; return; }
                debounceTimer = setTimeout(() => { fetchSearchResults(query); }, 300);
            });

            function fetchSearchResults(query) {
                fetch(`{{ route('guests.ajax_search') }}?query=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        resultsDiv.innerHTML = '';
                        if (data.length > 0) {
                            resultsDiv.classList.remove('hidden');
                            data.forEach(guest => {
                                const actualPax = guest.actual_pax || 0;
                                const sisa = guest.pax - actualPax;
                                const isFull = sisa <= 0;
                                const statusText = isFull ? '(PENUH/MINUS)' : `(Sisa Kuota: ${sisa})`;
                                const statusClass = isFull ? 'text-red-500 font-bold' : 'text-green-600';
                                const bgClass = isFull ? 'bg-red-50 opacity-80' : 'hover:bg-green-50 cursor-pointer';
                                
                                const item = document.createElement('div');
                                item.className = `p-3 border-b last:border-b-0 flex justify-between items-center ${bgClass}`;
                                item.innerHTML = `<div class="flex flex-col"><span class="font-bold text-gray-800 uppercase text-sm md:text-base">${guest.name}</span><span class="text-xs ${statusClass}">${statusText}</span></div><span class="text-xs font-semibold bg-gray-200 px-2 py-1 rounded text-gray-700">Total: ${guest.pax}</span>`;
                                item.addEventListener('click', function() {
                                    window.dispatchEvent(new CustomEvent('set-selected-guest', { detail: { id: guest.id, name: guest.name, pax: guest.pax, actual_pax: guest.actual_pax || 0 } }));
                                    resultsDiv.classList.add('hidden'); searchInput.value = ''; 
                                });
                                resultsDiv.appendChild(item);
                            });
                        } else {
                            resultsDiv.classList.remove('hidden');
                            resultsDiv.innerHTML = `<div class="p-3 text-center"><p class="text-sm text-gray-500 italic mb-2">Tamu tidak ditemukan</p><button type="button" onclick="openManualInput('${query}')" class="text-blue-600 hover:text-blue-800 text-xs font-bold underline">+ Input Manual '${query}'</button></div>`;
                        }
                    })
                    .catch(error => console.error('Error fetching autocomplete:', error));
            }

            window.openManualInput = function(name) {
                const inputManual = document.getElementById('manual_name');
                if(inputManual) { inputManual.value = name.toUpperCase(); }
                window.dispatchEvent(new CustomEvent('open-manual-input'));
                resultsDiv.classList.add('hidden'); searchInput.value = '';
            }
            document.addEventListener('click', function(e) { if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) { resultsDiv.classList.add('hidden'); } });
        });
    </script>
</x-app-layout>