<?php

use App\Models\Category;
use App\Models\Location;
use App\Models\SparePart;
use App\Models\User;
use App\Services\InventoryExcelService;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $this->category = Category::factory()->create(['name' => 'Switch']);
    $this->location = Location::factory()->create([
        'name' => 'Gudang Workshop',
        'placement' => 'DAOP 5 Purwokerto',
        'status' => 'aktif',
    ]);
});

function createUploadedXlsxFromSpreadsheet(Spreadsheet $spreadsheet, string $filename = 'test.xlsx'): UploadedFile
{
    $tempPath = tempnam(sys_get_temp_dir(), 'inv_test_') . '.xlsx';
    $writer = new Xlsx($spreadsheet);
    $writer->save($tempPath);

    return new UploadedFile(
        $tempPath,
        $filename,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true
    );
}

it('allows authenticated admin to download official excel template with area and warehouse dropdowns', function () {
    $response = $this->actingAs($this->admin)->get('/inventory/import/template');

    $response->assertStatus(200);
    $content = $response->streamedContent();

    $tempPath = tempnam(sys_get_temp_dir(), 'dl_tpl_') . '.xlsx';
    file_put_contents($tempPath, $content);

    $spreadsheet = IOFactory::load($tempPath);
    @unlink($tempPath);

    expect($spreadsheet->getSheetByName(InventoryExcelService::DATA_SHEET_NAME))->not->toBeNull();
    expect($spreadsheet->getSheetByName(InventoryExcelService::REF_SHEET_NAME))->not->toBeNull();

    $metaSheet = $spreadsheet->getSheetByName(InventoryExcelService::META_SHEET_NAME);
    expect($metaSheet)->not->toBeNull();
    expect($metaSheet->getCell('B1')->getValue())->toBe(InventoryExcelService::TEMPLATE_CODE);
    expect($spreadsheet->getNamedRange('AREA_DAOP_5_Purwokerto'))->not->toBeNull();
});

it('prevents downloading template when no active locations exist', function () {
    Location::query()->delete();

    $response = $this->actingAs($this->admin)->get('/inventory/import/template');

    $response->assertRedirect();
    $response->assertSessionHas('error');
});

it('imports spare parts from valid filled official template with area penempatan and gudang', function () {
    $service = app(InventoryExcelService::class);
    $spreadsheet = $service->buildTemplateSpreadsheet();

    $sheet = $spreadsheet->getSheetByName(InventoryExcelService::DATA_SHEET_NAME);
    $sheet->setCellValue('A2', 'Cisco');
    $sheet->setCellValue('B2', 'Catalyst 2960');
    $sheet->setCellValue('C2', 'SN-CISCO-001');
    $sheet->setCellValue('D2', 'INV-DAOP5-001');
    $sheet->setCellValue('E2', 'Switch');
    $sheet->setCellValue('F2', 'DAOP 5 Purwokerto');
    $sheet->setCellValue('G2', 'Gudang Workshop');
    $sheet->setCellValue('H2', 'Normal');
    $sheet->setCellValue('I2', 3);
    $sheet->setCellValue('J2', 'Stok cadangan stasiun');

    $uploadedFile = createUploadedXlsxFromSpreadsheet($spreadsheet, 'Template_Import_Inventaris_DAOP5.xlsx');

    $response = $this->actingAs($this->admin)->post('/inventory/import', [
        'file' => $uploadedFile,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('spare_parts', [
        'brand' => 'Cisco',
        'type' => 'Catalyst 2960',
        'serial_number' => 'SN-CISCO-001',
        'inventory_number' => 'INV-DAOP5-001',
        'category_id' => $this->category->id,
        'location_id' => $this->location->id,
        'condition' => 'Normal',
        'quantity' => 3,
    ]);
});

it('rejects row when gudang does not match the selected area penempatan', function () {
    Location::factory()->create([
        'name' => 'Gudang Kroya',
        'placement' => 'Stasiun Kroya',
        'status' => 'aktif',
    ]);

    $service = app(InventoryExcelService::class);
    $spreadsheet = $service->buildTemplateSpreadsheet();

    $sheet = $spreadsheet->getSheetByName(InventoryExcelService::DATA_SHEET_NAME);
    $sheet->setCellValue('A2', 'Cisco');
    $sheet->setCellValue('E2', 'Switch');
    $sheet->setCellValue('F2', 'Stasiun Kroya'); // Wrong area for Gudang Workshop
    $sheet->setCellValue('G2', 'Gudang Workshop');
    $sheet->setCellValue('H2', 'Normal');
    $sheet->setCellValue('I2', 1);

    $uploadedFile = createUploadedXlsxFromSpreadsheet($spreadsheet, 'mismatch_area.xlsx');

    $response = $this->actingAs($this->admin)->post('/inventory/import', [
        'file' => $uploadedFile,
    ]);

    $response->assertSessionHasErrors('file');
    expect(SparePart::where('brand', 'Cisco')->exists())->toBeFalse();
});

it('rejects non-excel files such as csv', function () {
    $csvFile = UploadedFile::fake()->createWithContent('barang.csv', "Merk,Tipe\nCisco,Switch");

    $response = $this->actingAs($this->admin)->post('/inventory/import', [
        'file' => $csvFile,
    ]);

    $response->assertSessionHasErrors('file');
});

it('rejects custom excel file not created from official template', function () {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle(InventoryExcelService::DATA_SHEET_NAME);
    foreach (InventoryExcelService::EXPECTED_HEADERS as $idx => $header) {
        $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
        $sheet->setCellValue("{$col}1", $header);
    }
    $sheet->setCellValue('A2', 'Mikrotik');
    $sheet->setCellValue('E2', 'Switch');
    $sheet->setCellValue('F2', 'DAOP 5 Purwokerto');
    $sheet->setCellValue('G2', 'Gudang Workshop');
    $sheet->setCellValue('H2', 'Normal');
    $sheet->setCellValue('I2', 1);

    $uploadedFile = createUploadedXlsxFromSpreadsheet($spreadsheet, 'buatan_sendiri.xlsx');

    $response = $this->actingAs($this->admin)->post('/inventory/import', [
        'file' => $uploadedFile,
    ]);

    $response->assertSessionHasErrors('file');
    $this->assertDatabaseMissing('spare_parts', ['brand' => 'Mikrotik']);
});

it('rejects template with tampered signature or altered headers', function () {
    $service = app(InventoryExcelService::class);
    $spreadsheet = $service->buildTemplateSpreadsheet();

    // Tamper signature
    $metaSheet = $spreadsheet->getSheetByName(InventoryExcelService::META_SHEET_NAME);
    $metaSheet->setCellValue('B3', 'tampered_signature_123');

    $uploadedFile = createUploadedXlsxFromSpreadsheet($spreadsheet, 'tampered.xlsx');

    $response = $this->actingAs($this->admin)->post('/inventory/import', [
        'file' => $uploadedFile,
    ]);

    $response->assertSessionHasErrors('file');
});

it('rolls back entire import if any row has invalid category or condition', function () {
    $service = app(InventoryExcelService::class);
    $spreadsheet = $service->buildTemplateSpreadsheet();

    $sheet = $spreadsheet->getSheetByName(InventoryExcelService::DATA_SHEET_NAME);
    // Row 2: valid
    $sheet->setCellValue('A2', 'ValidBrand');
    $sheet->setCellValue('E2', 'Switch');
    $sheet->setCellValue('F2', 'DAOP 5 Purwokerto');
    $sheet->setCellValue('G2', 'Gudang Workshop');
    $sheet->setCellValue('H2', 'Normal');
    $sheet->setCellValue('I2', 2);

    // Row 3: invalid category
    $sheet->setCellValue('A3', 'InvalidBrand');
    $sheet->setCellValue('E3', 'KategoriTidakAda');
    $sheet->setCellValue('F3', 'DAOP 5 Purwokerto');
    $sheet->setCellValue('G3', 'Gudang Workshop');
    $sheet->setCellValue('H3', 'Normal');
    $sheet->setCellValue('I3', 1);

    $uploadedFile = createUploadedXlsxFromSpreadsheet($spreadsheet, 'partial_invalid.xlsx');

    $response = $this->actingAs($this->admin)->post('/inventory/import', [
        'file' => $uploadedFile,
    ]);

    $response->assertSessionHasErrors('file');
    expect(SparePart::where('brand', 'ValidBrand')->exists())->toBeFalse();
});
