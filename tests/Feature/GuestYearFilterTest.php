<?php

use App\Models\Guest;
use App\Models\GuestLog;
use App\Models\User;
use Carbon\Carbon;

test('guest list, server1, and souvenir pages load available years and filter by year on sqlite', function () {
    $user = User::factory()->create();

    $guest2025 = Guest::create([
        'user_id' => $user->id,
        'name' => 'Tamu 2025',
        'pax' => 2,
        'pax_online' => 1,
        'pax_physical' => 1,
        'actual_pax' => 1,
        'souvenir_pax' => 1,
        'souvenir_quota' => 2,
        'is_online_invited' => true,
        'is_physical_invited' => true,
        'is_vip' => false,
    ]);
    $guest2025->timestamps = false;
    $guest2025->created_at = Carbon::create(2025, 6, 15, 10, 0, 0);
    $guest2025->save();

    $guest2026 = Guest::create([
        'user_id' => $user->id,
        'name' => 'Tamu 2026',
        'pax' => 2,
        'pax_online' => 0,
        'pax_physical' => 2,
        'actual_pax' => 2,
        'souvenir_pax' => 1,
        'souvenir_quota' => 2,
        'is_online_invited' => false,
        'is_physical_invited' => true,
        'is_vip' => false,
    ]);
    $guest2026->timestamps = false;
    $guest2026->created_at = Carbon::create(2026, 8, 20, 14, 0, 0);
    $guest2026->save();

    GuestLog::create([
        'guest_id' => $guest2025->id,
        'pax' => 1,
        'activity' => 'attendance',
        'created_at' => Carbon::create(2025, 6, 15, 10, 5, 0),
    ]);

    GuestLog::create([
        'guest_id' => $guest2026->id,
        'pax' => 2,
        'activity' => 'attendance',
        'created_at' => Carbon::create(2026, 8, 20, 14, 5, 0),
    ]);

    GuestLog::create([
        'guest_id' => $guest2025->id,
        'pax' => 1,
        'activity' => 'souvenir',
        'created_at' => Carbon::create(2025, 6, 15, 10, 10, 0),
    ]);

    GuestLog::create([
        'guest_id' => $guest2026->id,
        'pax' => 1,
        'activity' => 'souvenir',
        'created_at' => Carbon::create(2026, 8, 20, 14, 10, 0),
    ]);

    // 1. Guests index
    $indexResponse = $this->actingAs($user)->get(route('guests.index'));
    $indexResponse->assertOk()
        ->assertSessionMissing('error')
        ->assertViewHas('availableYears', fn ($years) => $years->values()->all() === [2026, 2025]);

    $this->actingAs($user)
        ->get(route('guests.index', ['filter_year' => 2025]))
        ->assertOk()
        ->assertSee('Tamu 2025')
        ->assertDontSee('Tamu 2026');

    // 2. Server 1
    $server1Response = $this->actingAs($user)->get(route('server1'));
    $server1Response->assertOk()
        ->assertSessionMissing('error')
        ->assertViewHas('availableYears', fn ($years) => $years->values()->all() === [2026, 2025]);

    $this->actingAs($user)
        ->get(route('server1', ['filter_year' => 2026]))
        ->assertOk()
        ->assertViewHas('logs', fn ($logs) => $logs->count() === 1 && $logs->first()->guest_id === $guest2026->id);

    // 3. Souvenir
    $souvenirResponse = $this->actingAs($user)->get(route('souvenir'));
    $souvenirResponse->assertOk()
        ->assertSessionMissing('error')
        ->assertViewHas('availableYears', fn ($years) => $years->values()->all() === [2026, 2025]);

    $this->actingAs($user)
        ->get(route('souvenir', ['filter_year' => 2025]))
        ->assertOk()
        ->assertViewHas('logs', fn ($logs) => $logs->count() === 1 && $logs->first()->guest_id === $guest2025->id);

    // 4. Ajax search endpoint (/api/guests/search) returns JSON and handles normalized script path
    Guest::create([
        'user_id' => $user->id,
        'name' => 'Budi Santoso',
        'pax' => 2,
        'pax_online' => 1,
        'pax_physical' => 1,
        'actual_pax' => 0,
        'souvenir_pax' => 0,
        'souvenir_quota' => 2,
        'is_online_invited' => true,
        'is_physical_invited' => true,
        'is_vip' => false,
    ]);

    $this->actingAs($user)
        ->withServerVariables([
            'SCRIPT_NAME' => '/index.php',
            'PHP_SELF' => '/index.php',
            'SCRIPT_FILENAME' => '/var/task/user/api/index.php',
        ])
        ->get('/api/guests/search?query=budi&filter_vip=')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['name' => 'Budi Santoso']);
});
