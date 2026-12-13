<?php

use App\Models\SparePart;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

it('streams inventory CSV with grouped quantities and neutralizes spreadsheet formulas', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    SparePart::factory()->count(2)->create([
        'brand' => '=1+1',
        'type' => null,
        'category_id' => null,
        'quantity' => 2,
    ]);

    $response = $this->actingAs($admin)->get(route('export', 'csv'))->assertOk();
    $csv = $response->streamedContent();
    expect(substr_count($csv, "'=1+1"))->toBe(2)
        ->and(substr_count($csv, 'Aman'))->toBe(2);
});

it('generates the three-sheet XLSX and combined PDF for an administrator', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    SparePart::factory()->create(['brand' => 'PC', 'quantity' => 5]);

    $response = $this->actingAs($admin)->get(route('export', 'xlsx'))->assertOk()->assertDownload();
    $file = $response->baseResponse->getFile()->getPathname();
    expect((new Xlsx())->listWorksheetNames($file))->toHaveCount(3);
    $this->get(route('export', 'pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
});
