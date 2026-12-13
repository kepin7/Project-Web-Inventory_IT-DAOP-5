<?php

use App\Models\Location;
use App\Models\User;

beforeEach(function () {
    $this->superAdmin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
    $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
});

it('allows super admin to create and update location with placement', function () {
    $response = $this->actingAs($this->superAdmin)->post('/management/locations', [
        'name' => 'Gudang Workshop',
        'placement' => 'DAOP 5 Purwokerto',
        'status' => 'aktif',
        'capacity' => 200,
        'description' => 'Gudang utama workshop IT',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('locations', [
        'name' => 'Gudang Workshop',
        'placement' => 'DAOP 5 Purwokerto',
        'status' => 'aktif',
    ]);

    $location = Location::where('name', 'Gudang Workshop')->first();

    $updateResponse = $this->actingAs($this->superAdmin)->put("/management/locations/{$location->id}", [
        'name' => 'Gudang Workshop',
        'placement' => 'Stasiun Kroya',
        'status' => 'aktif',
        'capacity' => 250,
    ]);

    $updateResponse->assertRedirect();
    $this->assertDatabaseHas('locations', [
        'id' => $location->id,
        'placement' => 'Stasiun Kroya',
    ]);
});

it('allows super admin to drag and drop reorder locations between placements', function () {
    $loc1 = Location::factory()->create(['name' => 'Gudang Workshop', 'placement' => 'Stasiun Kroya', 'sort_order' => 1]);
    $loc2 = Location::factory()->create(['name' => 'Gudang Server', 'placement' => 'DAOP 5 Purwokerto', 'sort_order' => 1]);

    $response = $this->actingAs($this->superAdmin)->patch('/management/locations/reorder', [
        'moved_id' => $loc1->id,
        'groups' => [
            [
                'placement' => 'DAOP 5 Purwokerto',
                'location_ids' => [$loc2->id, $loc1->id],
            ],
            [
                'placement' => 'Stasiun Kroya',
                'location_ids' => [],
            ],
        ],
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('locations', [
        'id' => $loc1->id,
        'placement' => 'DAOP 5 Purwokerto',
        'sort_order' => 2,
    ]);

    $this->assertDatabaseHas('locations', [
        'id' => $loc2->id,
        'placement' => 'DAOP 5 Purwokerto',
        'sort_order' => 1,
    ]);

    $this->assertDatabaseHas('activities', [
        'action' => 'updated',
        'item_name' => 'Gudang Workshop',
    ]);
});

it('forbids non super admin from reordering locations', function () {
    $loc = Location::factory()->create();

    $response = $this->actingAs($this->admin)->patch('/management/locations/reorder', [
        'moved_id' => $loc->id,
        'groups' => [
            ['placement' => 'DAOP 5 Purwokerto', 'location_ids' => [$loc->id]],
        ],
    ]);

    $response->assertRedirect('/');
});
