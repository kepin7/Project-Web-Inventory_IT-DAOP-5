<?php

use App\Models\User;
use App\Models\Category;
use App\Models\Location;
use App\Models\SparePart;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
});

it('can fetch inventory index', function () {
    $response = $this->actingAs($this->admin)->get('/inventory');
    $response->assertStatus(200);
});

it('can create a new spare part', function () {
    $category = Category::factory()->create();
    $location = Location::factory()->create();

    $response = $this->actingAs($this->admin)->post('/inventory', [
        'category_id' => $category->id,
        'brand' => 'BrandX',
        'type' => 'TypeY',
        'inventory_number' => 'INV-12345',
        'serial_number' => 'SN-99999',
        'condition' => 'Normal',
        'location_id' => $location->id,
        'specification' => 'Spesifikasi test',
        'status' => 'aktif',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('spare_parts', [
        'inventory_number' => 'INV-12345',
        'brand' => 'BrandX',
    ]);
});

it('validates required fields when creating spare part', function () {
    $response = $this->actingAs($this->admin)->post('/inventory', []);

    $response->assertSessionHasErrors(['category_id', 'location_id', 'condition']);
});

it('can update an existing spare part', function () {
    $sparePart = SparePart::factory()->create([
        'brand' => 'Old Brand',
    ]);
    
    $category = Category::factory()->create();
    $location = Location::factory()->create();

    $response = $this->actingAs($this->admin)->put("/inventory/{$sparePart->id}", [
        'category_id' => $category->id,
        'brand' => 'New Brand',
        'type' => 'New Type',
        'inventory_number' => $sparePart->inventory_number,
        'condition' => 'Perbaikan',
        'location_id' => $location->id,
        'status' => 'aktif',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('spare_parts', [
        'id' => $sparePart->id,
        'brand' => 'New Brand',
        'condition' => 'Perbaikan'
    ]);
});

it('can delete a spare part', function () {
    $sparePart = SparePart::factory()->create();

    $response = $this->actingAs($this->admin)->delete("/inventory/{$sparePart->id}");

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseMissing('spare_parts', [
        'id' => $sparePart->id,
    ]);
});

it('can create and update a spare part with quantity', function () {
    $category = Category::factory()->create();
    $location = Location::factory()->create();

    $response = $this->actingAs($this->admin)->post('/inventory', [
        'category_id' => $category->id,
        'brand' => 'Cisco',
        'type' => 'Switch 24P',
        'condition' => 'Normal',
        'location_id' => $location->id,
        'quantity' => 15,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('spare_parts', [
        'brand' => 'Cisco',
        'type' => 'Switch 24P',
        'quantity' => 15,
    ]);

    $part = SparePart::where('brand', 'Cisco')->first();

    $updateResponse = $this->actingAs($this->admin)->put("/inventory/{$part->id}", [
        'category_id' => $category->id,
        'brand' => 'Cisco',
        'type' => 'Switch 24P Updated',
        'condition' => 'Normal',
        'location_id' => $location->id,
        'quantity' => 20,
    ]);

    $updateResponse->assertRedirect();
    $this->assertDatabaseHas('spare_parts', [
        'id' => $part->id,
        'quantity' => 20,
    ]);
});

it('syncs stock availability and dashboard operational readiness after stock out and inventory quantity edit', function () {
    $category = Category::factory()->create(['low_stock_threshold' => 3]);
    $location = Location::factory()->create();

    $this->actingAs($this->admin)->post('/inventory', [
        'category_id' => $category->id,
        'location_id' => $location->id,
        'brand' => 'Razer',
        'type' => 'Mouse',
        'condition' => 'Normal',
        'quantity' => 5,
    ])->assertRedirect()->assertSessionHas('success');

    $mouse = SparePart::where('brand', 'Razer')->firstOrFail();

    $this->get('/')->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->where('totalSpareParts', 1)
        ->where('normalCount', 1)
        ->where('habisCount', 0)
    );

    $this->actingAs($this->admin)->post('/stock-movement', [
        'type' => 'out',
        'pic_name' => 'Keuangan',
        'date' => now()->format('Y-m-d H:i:s'),
        'destination' => 'Keuangan',
        'quantity' => 5,
        'spare_part_ids' => [$mouse->id],
    ])->assertRedirect()->assertSessionHas('success');

    $this->assertDatabaseHas('spare_parts', [
        'id' => $mouse->id,
        'quantity' => 0,
        'is_available' => false,
    ]);

    $this->get('/')->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->where('totalSpareParts', 1)
        ->where('normalCount', 0)
        ->where('habisCount', 1)
    );

    $this->actingAs($this->admin)->put("/inventory/{$mouse->id}", [
        'category_id' => $category->id,
        'location_id' => $location->id,
        'brand' => 'Razer',
        'type' => 'Mouse',
        'condition' => 'Normal',
        'quantity' => 10,
    ])->assertRedirect()->assertSessionHas('success');

    $this->assertDatabaseHas('spare_parts', [
        'id' => $mouse->id,
        'quantity' => 10,
        'is_available' => true,
    ]);

    expect($mouse->fresh()->groupedStockStatus())->toBe('Aman');

    $this->get('/inventory?status=aman')
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->has('spareParts.data', 1)
            ->where('spareParts.data.0.id', $mouse->id)
        );

    $this->get('/inventory?status=habis')
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->has('spareParts.data', 0)
        );

    $this->get('/')->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->where('totalSpareParts', 1)
        ->where('normalCount', 1)
        ->where('habisCount', 0)
    );
});

it('does not count zero quantity items as normal on dashboard', function () {
    $category = Category::factory()->create();
    $location = Location::factory()->create();

    SparePart::factory()->create([
        'category_id' => $category->id,
        'location_id' => $location->id,
        'condition' => 'Normal',
        'quantity' => 0,
        'is_available' => true,
    ]);

    $this->get('/')->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->where('totalSpareParts', 1)
        ->where('normalCount', 0)
        ->where('habisCount', 1)
    );
});
