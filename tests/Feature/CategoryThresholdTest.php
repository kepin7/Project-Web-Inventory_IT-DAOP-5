<?php

use App\Models\Category;
use App\Models\Notification;
use App\Models\SparePart;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('applies the category threshold to inventory filters, dashboard and exports', function () {
    $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
    $this->actingAs($admin)->post(route('category.store'), [
        'name' => 'PC',
        'low_stock_threshold' => 5,
    ])->assertSessionHasNoErrors();

    $pc = Category::where('name', 'PC')->firstOrFail();
    $other = Category::factory()->create();
    $stock = [
        'category_id' => $pc->id,
        'brand' => 'Test',
        'type' => 'PC',
        'condition' => 'Normal',
    ];
    $low = SparePart::factory()->create($stock + ['quantity' => 5]);
    SparePart::factory()->create(['type' => 'PC Pro', 'quantity' => 6] + $stock);
    SparePart::factory()->create(['category_id' => $other->id, 'quantity' => 5] + $stock);
    $empty = SparePart::factory()->create(['type' => 'PC Mini', 'quantity' => 0] + $stock);

    $this->get(route('inventory', ['status' => 'menipis', 'sort_by' => 'category']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('spareParts.data', 1)
            ->where('spareParts.data.0.id', $low->id));
    $this->get(route('inventory', ['status' => 'habis']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('spareParts.data', 1)
            ->where('spareParts.data.0.id', $empty->id)
            ->where('spareParts.data.0.quantity', 0));
    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('menipisCount', 1));
    expect(Notification::where('type', 'stock')->exists())->toBeFalse();
    $this->artisan('stock:notify')->assertSuccessful();
    $this->artisan('stock:notify')->assertSuccessful();
    expect(Notification::where('type', 'stock')->where('title', 'Stok Menipis')->count())->toBe(1);
    $this->assertDatabaseHas('notifications', ['title' => 'Stok Menipis', 'message' => 'Test PC memiliki stok tersedia 5 unit.']);
    expect($low->groupedStockStatus())->toBe('Menipis');

    $this->put(route('category.update', $pc), [
        'name' => 'PC',
        'low_stock_threshold' => 4,
    ])->assertSessionHasNoErrors();
    expect($low->fresh()->groupedStockStatus())->toBe('Aman');
    $this->get(route('inventory', ['status' => 'menipis']))
        ->assertInertia(fn (Assert $page) => $page->has('spareParts.data', 0));
});

it('rejects invalid category thresholds', function () {
    $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);

    $this->actingAs($admin)->post(route('category.store'), [
        'name' => 'PC',
        'low_stock_threshold' => -1,
    ])->assertSessionHasErrors('low_stock_threshold');
});
