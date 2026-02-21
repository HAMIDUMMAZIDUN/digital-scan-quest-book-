<x-app-layout title="List Tamu Hadir">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Riwayat Kehadiran & Souvenir') }}
        </h2>
    </x-slot>

    <div class="py-8 bg-white min-h-screen font-sans text-sm md:text-base" 
         x-data="{ 
            previewModalOpen: false,
            previewImageUrl: '',
            previewGuestName: ''
         }">
         
        <div class="max-w-[98%] mx-auto px-1">

            {{-- TOMBOL DOWNLOAD PDF --}}
            <div class="flex justify-end mb-4 print:hidden">
                <a href="{{ route('attendance.pdf') }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:outline-none transition shadow-sm">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Download PDF Rekapan
                </a>
            </div>

            {{-- INFORMASI ACARA --}}
            <div class="grid grid-cols-1 md:grid-cols-[2fr_3fr] gap-y-1 mb-6 font-bold text-black uppercase text-sm md:text-base">
                <div class="flex items-center"><span class="w-64">NAMA PENGANTIN</span><span class="mr-2">:</span></div>
                <div class="text-left text-blue-900 uppercase">{{ Auth::user()->name }}</div>
                <div class="flex items-center"><span class="w-64">TANGGAL & LOKASI ACARA</span><span class="mr-2">:</span></div>
                <div class="text-left uppercase">
                    {{ Auth::user()->event_date ?? '1 NOVEMBER 2025' }} / {{ Auth::user()->event_location ?? 'CASA EUNOIA' }}
                </div>
            </div>

            {{-- TABEL RINGKASAN (SUMMARY) --}}
            <div class="mb-8 w-full overflow-x-auto">
                <table class="w-full border-collapse border border-black text-center font-bold text-sm md:text-base">
                    <thead>
                        <tr>
                            <th class="bg-[#0000FF] text-white py-2 border border-black uppercase tracking-wide w-2/3">KETERANGAN AKTIVITAS</th>
                            <th class="bg-black text-white py-2 border border-black uppercase w-1/3">TOTAL (UNIT/ORANG/PCS)</th>
                        </tr>
                    </thead>
                    <tbody class="text-black">
                        <tr class="h-10 bg-white hover:bg-blue-50 transition">
                            <td class="text-left px-4 border border-black">Jumlah Undangan Masuk (QR Scanned)</td>
                            <td class="border border-black text-lg text-blue-700">{{ $total_invitation_entered }}</td>
                        </tr>
                        <tr class="h-10 bg-white hover:bg-green-50 transition">
                            <td class="text-left px-4 border border-black">Jumlah Orang Masuk (Total Pax)</td>
                            <td class="border border-black text-lg text-green-700">{{ $total_people_entered }}</td>
                        </tr>
                        <tr class="h-10 bg-white hover:bg-purple-50 transition">
                            <td class="text-left px-4 border border-black">Jumlah Souvenir yang Diambil</td>
                            <td class="border border-black text-lg text-purple-700">{{ $total_souvenir_taken }}</td>
                        </tr>
                        <tr class="h-10 bg-gray-100 font-black">
                            <td class="text-left px-4 border border-black uppercase">Grand Total Aktivitas</td>
                            <td class="border border-black text-xl">{{ $grand_total_activity }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- TABEL DETAIL RIWAYAT --}}
            <div class="w-full overflow-x-auto mt-8">
                <h3 class="font-bold text-lg text-gray-800 uppercase mb-3">Detail Riwayat Scan Kehadiran</h3>
                <table class="w-full border-collapse border border-black text-sm">
                    <thead>
                        <tr class="bg-black text-white text-center font-bold h-12">
                            <th class="border border-gray-600 w-12">No.</th>
                            <th class="border border-gray-600 w-16">Foto</th>
                            <th class="border border-gray-600 text-left px-4">Nama Lengkap</th>
                            <th class="border border-gray-600 w-32 px-2">Jenis Scan</th>
                            <th class="border border-gray-600 w-24 px-2">Pax</th>
                            <th class="border border-gray-600 w-44 px-2">Waktu Scan</th>
                        </tr>
                    </thead>
                    <tbody class="bg-[#d1e7dd] text-black">
                        @forelse($guests as $index => $guest)
                        <tr class="border border-black h-12 hover:bg-green-200 transition">
                            <td class="border-r border-black text-center">{{ $index + 1 }}</td>
                            <td class="border-r border-black text-center">
                                @if($guest->photo_path)
                                    <img src="{{ asset('uploads/guests/' . $guest->photo_path) }}" 
                                         class="w-10 h-10 object-cover rounded-full mx-auto border border-black cursor-pointer hover:scale-110 transition"
                                         @click="previewModalOpen = true; previewImageUrl = $el.src; previewGuestName = '{{ $guest->name }}'">
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="border-r border-black px-4 uppercase font-semibold">{{ $guest->name }}</td>
                            <td class="border-r border-black text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold border bg-green-100 text-green-800 uppercase">
                                    Kehadiran
                                </span>
                            </td>
                            <td class="border-r border-black text-center font-bold">{{ $guest->actual_pax ?? 0 }}</td>
                            <td class="text-center border-r border-black font-mono text-xs">
                                {{ $guest->check_in_at ? \Carbon\Carbon::parse($guest->check_in_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') : '-' }}
                            </td>
                        </tr>
                        @empty
                        <tr class="bg-white border-b border-black text-center italic">
                            <td colspan="6" class="py-8">Belum ada data scan masuk.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- MODAL PREVIEW FOTO --}}
            <div x-show="previewModalOpen" class="fixed inset-0 z-[60] overflow-y-auto" style="display: none;">
                <div class="flex items-center justify-center min-h-screen px-4 text-center">
                    <div class="fixed inset-0 transition-opacity" @click="previewModalOpen = false">
                        <div class="absolute inset-0 bg-black opacity-90"></div>
                    </div>
                    <div class="inline-block align-middle max-w-3xl w-full relative z-10">
                        <button @click="previewModalOpen = false" class="absolute -top-10 right-0 text-white hover:text-gray-300">
                            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                        <img :src="previewImageUrl" class="w-full h-auto max-h-[80vh] object-contain rounded-lg shadow-2xl border-4 border-white mx-auto">
                        <div class="mt-4">
                            <p class="text-white text-lg font-bold uppercase tracking-widest bg-black/50 inline-block px-4 py-1 rounded" x-text="previewGuestName"></p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>