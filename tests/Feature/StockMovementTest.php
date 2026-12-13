<?php

use App\Models\User;
use App\Models\SparePart;
use App\Models\Location;
use App\Models\Category;
use App\Models\StockMovement;
use App\Models\Activity;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
});

it('can fetch stock movement index', function () {
    $response = $this->actingAs($this->admin)->get('/stock-movement');
    $response->assertInertia(fn (Assert $page) => $page->missing('spare_parts'));
});

it('paginates eligible stock on the server and respects search and category filters', function () {
    $category = Category::factory()->create();
    SparePart::factory()->count(31)->create([
        'category_id' => $category->id,
        'brand' => 'PC Test',
        'quantity' => 5,
    ]);
    SparePart::factory()->create(['brand' => 'PC Test', 'quantity' => 0]);
    $legacy = SparePart::factory()->create(['brand' => 'Legacy', 'is_available' => false, 'quantity' => 3]);
    $partial = SparePart::factory()->create(['brand' => 'Partial', 'quantity' => 3]);
    StockMovement::factory()->create([
        'spare_part_id' => $partial->id,
        'transaction_id' => 'TRX-PICKER-TEST',
        'pic_name' => 'Test',
        'type' => 'out',
        'quantity' => 2,
    ]);

    $this->actingAs($this->admin);
    $params = ['type' => 'out', 'search' => 'PC Test', 'category_id' => $category->id];
    $first = $this->getJson('/api/stock-items?'.http_build_query($params))
        ->assertOk()->assertJsonCount(30, 'data');
    $this->getJson('/api/stock-items?'.http_build_query($params + ['cursor' => $first->json('next_cursor')]))
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('next_cursor', null);

    $this->getJson('/api/stock-items?type=in')
        ->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $legacy->id)->assertJsonPath('data.0.borrowed_quantity', 3)
        ->assertJsonPath('data.1.id', $partial->id)->assertJsonPath('data.1.borrowed_quantity', 2);
});

it('creates stock in movement and updates availability and condition', function () {
    $category = Category::factory()->create();
    $sparePart = SparePart::factory()->create([
        'category_id' => $category->id,
        'is_available' => false, // Initially borrowed
        'condition' => 'Rusak'
    ]);
    $location = Location::factory()->create();

    $response = $this->actingAs($this->admin)->post('/stock-movement', [
        'type' => 'in',
        'pic_name' => 'John Doe',
        'date' => now()->format('Y-m-d H:i:s'),
        'condition' => 'Normal',
        'location_id' => $location->id,
        'spare_part_ids' => [$sparePart->id],
        'notes' => 'Telah diperbaiki dan dikembalikan',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    // Assert movement was recorded
    $this->assertDatabaseHas('stock_movements', [
        'spare_part_id' => $sparePart->id,
        'type' => 'in',
        'condition' => 'Normal',
        'location_id' => $location->id,
    ]);

    // Assert spare part condition and availability updated
    $this->assertDatabaseHas('spare_parts', [
        'id' => $sparePart->id,
        'is_available' => true,
        'condition' => 'Normal'
    ]);
    
    // Assert activity log was created
    $this->assertDatabaseHas('activities', [
        'action' => 'stock_in',
        'category_id' => $category->id,
    ]);
});

it('creates stock out movement and updates availability', function () {
    $category = Category::factory()->create();
    $sparePart = SparePart::factory()->create([
        'category_id' => $category->id,
        'is_available' => true, 
        'condition' => 'Normal'
    ]);

    $response = $this->actingAs($this->admin)->post('/stock-movement', [
        'type' => 'out',
        'pic_name' => 'Jane Smith',
        'date' => now()->format('Y-m-d H:i:s'),
        'destination' => 'Stasiun Purwokerto',
        'spare_part_ids' => [$sparePart->id],
        'notes' => 'Dipinjam untuk perbaikan wesel',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    // Assert movement was recorded
    $this->assertDatabaseHas('stock_movements', [
        'spare_part_id' => $sparePart->id,
        'type' => 'out',
        'destination' => 'Stasiun Purwokerto',
    ]);

    // Assert spare part availability updated to false
    $this->assertDatabaseHas('spare_parts', [
        'id' => $sparePart->id,
        'is_available' => false,
        'condition' => 'Normal' // condition should remain unchanged for stock out
    ]);
});

it('validates stock movement required fields based on type in', function () {
    $response = $this->actingAs($this->admin)->post('/stock-movement', [
        'type' => 'in',
        // Missing pic_name, date, condition, location_id, spare_part_ids
    ]);

    $response->assertSessionHasErrors(['pic_name', 'date', 'condition', 'location_id', 'spare_part_ids']);
});

it('validates stock movement required fields based on type out', function () {
    $response = $this->actingAs($this->admin)->post('/stock-movement', [
        'type' => 'out',
        // Missing pic_name, date, destination, spare_part_ids
    ]);

    $response->assertSessionHasErrors(['pic_name', 'date', 'destination', 'spare_part_ids']);
});

it('creates stock movement with flexible contract_number and quantity', function () {
    $category = Category::factory()->create();
    $sparePart = SparePart::factory()->create([
        'category_id' => $category->id,
        'quantity' => 10,
        'is_available' => true,
    ]);
    $location = Location::factory()->create();

    // Borrow 5 units first (Stock Out)
    $outResponse = $this->actingAs($this->admin)->post('/stock-movement', [
        'type' => 'out',
        'pic_name' => 'Budi Santoso',
        'date' => now()->format('Y-m-d H:i:s'),
        'contract_number' => 'KTR/DAOP5/2026/099',
        'quantity' => 5,
        'destination' => 'Stasiun Kroya',
        'spare_part_ids' => [$sparePart->id],
        'notes' => 'Peminjaman stok proyek',
    ]);

    $outResponse->assertRedirect();
    $outResponse->assertSessionHas('success');

    $this->assertDatabaseHas('stock_movements', [
        'spare_part_id' => $sparePart->id,
        'type' => 'out',
        'contract_number' => 'KTR/DAOP5/2026/099',
        'quantity' => 5,
    ]);

    // Return 3 units (Stock In)
    $inResponse = $this->actingAs($this->admin)->post('/stock-movement', [
        'type' => 'in',
        'pic_name' => 'Budi Santoso',
        'date' => now()->format('Y-m-d H:i:s'),
        'condition' => 'Normal',
        'contract_number' => 'KTR/DAOP5/2026/099',
        'quantity' => 3,
        'location_id' => $location->id,
        'spare_part_ids' => [$sparePart->id],
        'notes' => 'Pengembalian sebagian stok',
    ]);

    $inResponse->assertRedirect();
    $inResponse->assertSessionHas('success');

    $this->assertDatabaseHas('spare_parts', [
        'id' => $sparePart->id,
        'quantity' => 8,
        'is_available' => true,
    ]);
});

it('rejects stock in for newly added item that has never been borrowed', function () {
    $category = Category::factory()->create();
    $location = Location::factory()->create();
    $sparePart = SparePart::factory()->create([
        'category_id' => $category->id,
        'quantity' => 1,
        'is_available' => true,
    ]);

    $response = $this->actingAs($this->admin)->post('/stock-movement', [
        'type' => 'in',
        'pic_name' => 'Siti Aminah',
        'date' => now()->format('Y-m-d H:i:s'),
        'condition' => 'Normal',
        'location_id' => $location->id,
        'quantity' => 1,
        'spare_part_ids' => [$sparePart->id],
    ]);

    $response->assertSessionHasErrors('spare_part_ids');
    $this->assertDatabaseMissing('stock_movements', [
        'spare_part_id' => $sparePart->id,
        'type' => 'in',
    ]);
});

it('rejects stock out when quantity exceeds available stock and rejects over-returning on stock in', function () {
    $category = Category::factory()->create();
    $location = Location::factory()->create();
    $sparePart = SparePart::factory()->create([
        'category_id' => $category->id,
        'quantity' => 2,
        'is_available' => true,
    ]);

    // Try borrowing more than available (3 > 2)
    $overOut = $this->actingAs($this->admin)->post('/stock-movement', [
        'type' => 'out',
        'pic_name' => 'Rudi Hartono',
        'date' => now()->format('Y-m-d H:i:s'),
        'destination' => 'Stasiun Kutoarjo',
        'quantity' => 3,
        'spare_part_ids' => [$sparePart->id],
    ]);
    $overOut->assertSessionHasErrors('quantity');

    // Valid borrow of 2 units
    $this->actingAs($this->admin)->post('/stock-movement', [
        'type' => 'out',
        'pic_name' => 'Rudi Hartono',
        'date' => now()->format('Y-m-d H:i:s'),
        'destination' => 'Stasiun Kutoarjo',
        'quantity' => 2,
        'spare_part_ids' => [$sparePart->id],
    ])->assertSessionHas('success');

    // Try returning more than borrowed (3 > 2)
    $overIn = $this->actingAs($this->admin)->post('/stock-movement', [
        'type' => 'in',
        'pic_name' => 'Rudi Hartono',
        'date' => now()->format('Y-m-d H:i:s'),
        'condition' => 'Normal',
        'location_id' => $location->id,
        'quantity' => 3,
        'spare_part_ids' => [$sparePart->id],
    ]);
    $overIn->assertSessionHasErrors('quantity');
});

it('creates stock out movement using lokasi pemindahan when destination is empty', function () {
    $category = Category::factory()->create();
    $oldLocation = Location::factory()->create(['name' => 'Gudang Lama', 'placement' => 'DAOP 5 Purwokerto']);
    $newLocation = Location::factory()->create(['name' => 'Gudang Baru', 'placement' => 'Stasiun Kroya']);
    $sparePart = SparePart::factory()->create([
        'category_id' => $category->id,
        'location_id' => $oldLocation->id,
        'quantity' => 5,
        'is_available' => true,
    ]);

    $response = $this->actingAs($this->admin)->post('/stock-movement', [
        'type' => 'out',
        'pic_name' => 'Andi Wijaya',
        'date' => now()->format('Y-m-d H:i:s'),
        'location_id' => $newLocation->id,
        'destination' => null,
        'quantity' => 2,
        'spare_part_ids' => [$sparePart->id],
        'notes' => 'Pemindahan antar gudang',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('stock_movements', [
        'spare_part_id' => $sparePart->id,
        'type' => 'out',
        'location_id' => $newLocation->id,
        'destination' => null,
    ]);

    $this->assertDatabaseHas('spare_parts', [
        'id' => $sparePart->id,
        'location_id' => $newLocation->id,
    ]);
});
