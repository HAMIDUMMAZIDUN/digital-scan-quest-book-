<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Admin Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
            
            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative shadow-sm">
                    <strong class="font-bold">Sukses!</strong>
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative shadow-sm">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline">{{ session('error') }}</span>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                        <div>
                            <h3 class="text-lg font-bold text-gray-800">Manajemen Akun Pengguna</h3>
                            <p class="text-sm text-gray-500">Kelola akun Admin dan Petugas.</p>
                        </div>
                        <button x-data="" x-on:click.prevent="$dispatch('open-modal', 'create-user-modal')" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded inline-flex items-center transition shadow-md">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Buat Akun Baru
                        </button>
                    </div>

                    <div class="overflow-x-auto border rounded-lg shadow-sm">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Nama / Username</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Email</th>
                                    <th class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Role</th>
                                    <th class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($users as $user)
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10 bg-gray-200 rounded-full flex items-center justify-center text-gray-600 font-bold text-xl uppercase">
                                                {{ substr($user->name, 0, 1) }}
                                            </div>
                                            <div class="ml-4 text-sm font-medium text-gray-900">{{ $user->name }}</div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $user->email }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $user->role === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-green-100 text-green-800' }}">
                                            {{ ucfirst($user->role) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                        @if(auth()->id() !== $user->id)
                                            <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Hapus akun {{ $user->name }}?');" class="inline-block">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900 font-bold hover:underline bg-red-50 px-3 py-1 rounded">Hapus</button>
                                            </form>
                                        @else
                                            <span class="text-gray-400 text-xs italic">Akun Anda</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg" x-data="{ selectedPhotos: [] }">
                <div class="p-6 text-gray-900">
                    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                        <div>
                            <h3 class="text-lg font-bold text-gray-800">Galeri Foto Tamu</h3>
                            <p class="text-sm text-gray-500">Terdapat {{ $guestsWithPhotos->count() }} foto di server.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <form action="{{ route('admin.cleanup_photos') }}" method="POST" onsubmit="return confirm('Hapus SEMUA foto?');">
                                @csrf
                                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded inline-flex items-center transition shadow-md text-sm">
                                    Hapus Semua
                                </button>
                            </form>
                            
                            <form action="{{ route('admin.delete_selected_photos') }}" method="POST" x-show="selectedPhotos.length > 0" onsubmit="return confirm('Hapus foto yang dipilih?');">
                                @csrf
                                <template x-for="id in selectedPhotos" :key="id">
                                    <input type="hidden" name="guest_ids[]" :value="id">
                                </template>
                                <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white font-bold py-2 px-4 rounded inline-flex items-center transition shadow-md text-sm">
                                    Hapus Terpilih (<span x-text="selectedPhotos.length"></span>)
                                </button>
                            </form>
                        </div>
                    </div>

                    @if($guestsWithPhotos->isEmpty())
                        <div class="py-12 text-center border-2 border-dashed border-gray-200 rounded-lg">
                            <p class="text-gray-400 italic">Tidak ada foto tamu saat ini.</p>
                        </div>
                    @else
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                            @foreach($guestsWithPhotos as $guest)
                                <div class="relative group border rounded-lg overflow-hidden shadow-sm bg-gray-50">
                                    <div class="absolute top-2 left-2 z-10">
                                        <input type="checkbox" value="{{ $guest->id }}" x-model="selectedPhotos" class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    </div>
                                    <img src="{{ asset('uploads/guests/' . $guest->photo_path) }}" class="w-full h-32 object-cover">
                                    <div class="p-2">
                                        <p class="text-[10px] font-bold truncate uppercase text-gray-700">{{ $guest->name }}</p>
                                        <p class="text-[8px] text-gray-400">{{ $guest->check_in_at->format('d/m H:i') }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <x-modal name="create-user-modal" :show="$errors->isNotEmpty()" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 border-b pb-2 mb-4">Buat Akun Baru</h2>
                <form method="POST" action="{{ route('admin.users.store') }}">
                    @csrf
                    <div class="space-y-4">
                        <div>
                            <x-input-label for="name" value="Nama Lengkap" />
                            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="email" value="Email" />
                            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="role" value="Role" />
                            <select id="role" name="role" class="block mt-1 w-full border-gray-300 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="user">User (Petugas)</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div>
                            <x-input-label for="password" value="Password" />
                            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required />
                        </div>
                        <div>
                            <x-input-label for="password_confirmation" value="Konfirmasi Password" />
                            <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required />
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                        <x-primary-button class="bg-blue-600">Simpan Akun</x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>
    </div>
</x-app-layout>