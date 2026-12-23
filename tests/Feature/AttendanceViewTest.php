<?php

use App\Models\Guest;
use App\Models\User;
use Carbon\Carbon;

test('attendance page shows actual_pax and souvenir_pax instead of remaining counts in detail table', function () {
    $user = User::factory()->create();

    Guest::create([
        'user_id' => $user->id,
        'name' => 'Budi Hadir',
        'pax' => 5,
        'pax_online' => 0,
        'pax_physical' => 5,
        'actual_pax' => 2,
        'souvenir_pax' => 1,
        'souvenir_quota' => 5,
        'is_online_invited' => false,
        'is_physical_invited' => true,
        'is_vip' => false,
        'check_in_at' => Carbon::now(),
    ]);

    $this->actingAs($user)
        ->get(route('attendance'))
        ->assertOk()
        ->assertSee('Budi Hadir')
        ->assertSee('Jatah: 5 | Hadir: 2')
        ->assertSee('Orang Hadir')
        ->assertDontSee('Sisa Orang')
        ->assertSee('Jatah: 5 | Ambil: 1')
        ->assertSee('Souvenir Diambil')
        ->assertDontSee('Sisa Souvenir')
        ->assertSeeInOrder(['Kehadiran', '2', 'Jatah: 5 | Hadir: 2', 'Orang Hadir', '1', 'Jatah: 5 | Ambil: 1', 'Souvenir Diambil']);
});
