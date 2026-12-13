<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Location;
use App\Models\Notification;
use App\Models\SparePart;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InventoryExcelService
{
    public const TEMPLATE_CODE = 'INV_DAOP5_SPAREPART_V2';
    public const DATA_SHEET_NAME = 'Data_Barang';
    public const REF_SHEET_NAME = 'Referensi';
    public const META_SHEET_NAME = '_template_meta';
    public const UNASSIGNED_PLACEMENT_LABEL = 'Belum Ditempatkan';

    public const EXPECTED_HEADERS = [
        'Merk',
        'Tipe',
        'Serial Number',
        'Nomor Inventaris',
        'Kategori',
        'Area Penempatan',
        'Gudang',
        'Kondisi',
        'Quantity',
        'Keterangan',
    ];

    /**
     * Build the official Excel import template with cascading Area Penempatan -> Gudang dropdowns and hidden signature.
     */
    public function buildTemplateSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $generatedAt = now()->toIso8601String();
        $signature = $this->computeSignature(self::TEMPLATE_CODE, $generatedAt);

        $spreadsheet->getProperties()
            ->setCreator('Sistem Inventaris IT DAOP 5')
            ->setTitle('Template Import Barang Inventaris')
            ->setSubject('Template Resmi Import Barang IT DAOP 5 Purwokerto')
            ->setCustomProperty('X-Inventory-Template', $signature);

        // 1. Main Data Sheet
        $dataSheet = $spreadsheet->getActiveSheet();
        $dataSheet->setTitle(self::DATA_SHEET_NAME);

        $headers = self::EXPECTED_HEADERS;
        foreach ($headers as $idx => $header) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $dataSheet->setCellValue("{$colLetter}1", $header);
        }

        // Header styling
        $dataSheet->getStyle('A1:J1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E1B4B'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '312E81'],
                ],
            ],
        ]);
        $dataSheet->getRowDimension(1)->setRowHeight(28);
        $dataSheet->freezePane('A2');

        // Column widths
        $widths = [
            'A' => 20, // Merk
            'B' => 22, // Tipe
            'C' => 22, // Serial Number
            'D' => 24, // Nomor Inventaris
            'E' => 22, // Kategori
            'F' => 26, // Area Penempatan
            'G' => 26, // Gudang
            'H' => 16, // Kondisi
            'I' => 12, // Quantity
            'J' => 32, // Keterangan
        ];
        foreach ($widths as $col => $width) {
            $dataSheet->getColumnDimension($col)->setWidth($width);
        }

        // Format Serial Number & Inventory Number columns as Text
        $maxTemplateRows = 300;
        $dataSheet->getStyle("C2:D{$maxTemplateRows}")
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_TEXT);

        // 2. Reference Sheet (Hidden)
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle(self::REF_SHEET_NAME);
        $refSheet->setCellValue('A1', 'Kategori');
        $refSheet->setCellValue('B1', 'Area_Penempatan');
        $refSheet->setCellValue('C1', 'Kondisi');

        $categories = Category::orderBy('name')->pluck('name')->values();
        foreach ($categories as $i => $name) {
            $refSheet->setCellValue('A' . ($i + 2), $name);
        }

        $activeLocations = Location::where('status', 'aktif')
            ->orderBy('placement')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Group active warehouses by Area Penempatan
        $locationsByPlacement = [];
        foreach ($activeLocations as $loc) {
            $areaLabel = ($loc->placement !== null && trim($loc->placement) !== '')
                ? trim($loc->placement)
                : self::UNASSIGNED_PLACEMENT_LABEL;
            $locationsByPlacement[$areaLabel][] = $loc->name;
        }

        $areaList = array_keys($locationsByPlacement);
        $colIdx = 4; // Start from column D for per-area warehouse lists + Named Ranges

        foreach ($areaList as $i => $areaLabel) {
            $refSheet->setCellValue('B' . ($i + 2), $areaLabel);

            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $refSheet->setCellValue("{$colLetter}1", $areaLabel);

            $warehouses = $locationsByPlacement[$areaLabel];
            foreach ($warehouses as $wIdx => $warehouseName) {
                $refSheet->setCellValue($colLetter . ($wIdx + 2), $warehouseName);
            }

            $endRow = count($warehouses) + 1;
            $rangeName = $this->toExcelRangeName($areaLabel);
            $spreadsheet->addNamedRange(
                new NamedRange($rangeName, $refSheet, "\${$colLetter}\$2:\${$colLetter}\${$endRow}")
            );

            $colIdx++;
        }

        $conditions = ['Normal', 'Perbaikan', 'Rusak'];
        foreach ($conditions as $i => $cond) {
            $refSheet->setCellValue('C' . ($i + 2), $cond);
        }
        $refSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        // Apply Excel Data Validation (Dropdowns & Cascading Gudang) on Data_Barang
        $catCount = $categories->count();
        $areaCount = count($areaList);

        for ($row = 2; $row <= $maxTemplateRows; $row++) {
            if ($catCount > 0) {
                $catValidation = $dataSheet->getCell("E{$row}")->getDataValidation();
                $catValidation->setType(DataValidation::TYPE_LIST);
                $catValidation->setErrorStyle(DataValidation::STYLE_STOP);
                $catValidation->setAllowBlank(false);
                $catValidation->setShowInputMessage(true);
                $catValidation->setShowErrorMessage(true);
                $catValidation->setShowDropDown(true);
                $catValidation->setPromptTitle('Pilih Kategori');
                $catValidation->setPrompt('Pilih kategori sesuai daftar master.');
                $catValidation->setErrorTitle('Kategori Tidak Valid');
                $catValidation->setError('Silakan pilih kategori dari dropdown.');
                $catValidation->setFormula1("='" . self::REF_SHEET_NAME . "'!\$A\$2:\$A\$" . ($catCount + 1));
            }

            if ($areaCount > 0) {
                $areaValidation = $dataSheet->getCell("F{$row}")->getDataValidation();
                $areaValidation->setType(DataValidation::TYPE_LIST);
                $areaValidation->setErrorStyle(DataValidation::STYLE_STOP);
                $areaValidation->setAllowBlank(false);
                $areaValidation->setShowInputMessage(true);
                $areaValidation->setShowErrorMessage(true);
                $areaValidation->setShowDropDown(true);
                $areaValidation->setPromptTitle('Pilih Area Penempatan');
                $areaValidation->setPrompt('Pilih area penempatan gudang terlebih dahulu (misal: DAOP 5 Purwokerto).');
                $areaValidation->setErrorTitle('Area Penempatan Tidak Valid');
                $areaValidation->setError('Silakan pilih area penempatan dari dropdown.');
                $areaValidation->setFormula1("='" . self::REF_SHEET_NAME . "'!\$B\$2:\$B\$" . ($areaCount + 1));

                // Cascading dropdown for Gudang based on selected Area Penempatan in column F
                $gudangValidation = $dataSheet->getCell("G{$row}")->getDataValidation();
                $gudangValidation->setType(DataValidation::TYPE_LIST);
                $gudangValidation->setErrorStyle(DataValidation::STYLE_STOP);
                $gudangValidation->setAllowBlank(false);
                $gudangValidation->setShowInputMessage(true);
                $gudangValidation->setShowErrorMessage(true);
                $gudangValidation->setShowDropDown(true);
                $gudangValidation->setPromptTitle('Pilih Gudang');
                $gudangValidation->setPrompt('Pilih Area Penempatan di kolom F terlebih dahulu, lalu pilih gudangnya di sini.');
                $gudangValidation->setErrorTitle('Gudang Tidak Valid');
                $gudangValidation->setError('Silakan pilih gudang yang sesuai dengan Area Penempatan.');
                $gudangValidation->setFormula1(
                    '=INDIRECT("AREA_"&SUBSTITUTE(SUBSTITUTE(SUBSTITUTE(SUBSTITUTE(SUBSTITUTE(SUBSTITUTE(TRIM(F' . $row . ')," ","_"),"-","_"),"/","_"),".","_"),"(","_"),")","_"))'
                );
            }

            $condValidation = $dataSheet->getCell("H{$row}")->getDataValidation();
            $condValidation->setType(DataValidation::TYPE_LIST);
            $condValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $condValidation->setAllowBlank(false);
            $condValidation->setShowInputMessage(true);
            $condValidation->setShowErrorMessage(true);
            $condValidation->setShowDropDown(true);
            $condValidation->setPromptTitle('Pilih Kondisi');
            $condValidation->setPrompt('Pilih: Normal, Perbaikan, atau Rusak.');
            $condValidation->setErrorTitle('Kondisi Tidak Valid');
            $condValidation->setError('Kondisi harus Normal, Perbaikan, atau Rusak.');
            $condValidation->setFormula1('"Normal,Perbaikan,Rusak"');

            $qtyValidation = $dataSheet->getCell("I{$row}")->getDataValidation();
            $qtyValidation->setType(DataValidation::TYPE_WHOLE);
            $qtyValidation->setOperator(DataValidation::OPERATOR_GREATERTHANOREQUAL);
            $qtyValidation->setFormula1('1');
            $qtyValidation->setAllowBlank(true);
            $qtyValidation->setShowErrorMessage(true);
            $qtyValidation->setErrorTitle('Quantity Tidak Valid');
            $qtyValidation->setError('Quantity harus berupa angka bulat minimal 1.');
        }

        // 3. Very Hidden Signature Metadata Sheet
        $metaSheet = $spreadsheet->createSheet();
        $metaSheet->setTitle(self::META_SHEET_NAME);
        $metaSheet->setCellValue('A1', 'template_code');
        $metaSheet->setCellValue('B1', self::TEMPLATE_CODE);
        $metaSheet->setCellValue('A2', 'generated_at');
        $metaSheet->setCellValue('B2', $generatedAt);
        $metaSheet->setCellValue('A3', 'signature');
        $metaSheet->setCellValue('B3', $signature);
        $metaSheet->setSheetState(Worksheet::SHEETSTATE_VERYHIDDEN);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Validate an uploaded Excel file against template signature, headers, and row rules, then import atomically.
     *
     * @return int Number of imported items
     */
    public function importUploadedFile(UploadedFile $file): int
    {
        $path = $file->getRealPath();

        // Layer 1: Verify real Excel format (Xlsx / Xls) via PhpSpreadsheet reader identification
        try {
            $readerType = IOFactory::identify($path);
            if (!in_array($readerType, ['Xlsx', 'Xls'], true)) {
                throw ValidationException::withMessages([
                    'file' => 'Format file tidak valid. Hanya mendukung file Excel (.xlsx atau .xls).',
                ]);
            }
            $reader = IOFactory::createReader($readerType);
            $reader->setLoadSheetsOnly([self::DATA_SHEET_NAME, self::META_SHEET_NAME]);
            $reader->setReadDataOnly(true);
            $reader->setReadEmptyCells(false);
            $spreadsheet = $reader->load($path);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'file' => 'File tidak dapat dibaca sebagai dokumen Excel yang valid.',
            ]);
        }

        // Layer 2: Verify hidden template signature (_template_meta)
        $this->assertValidTemplateSignature($spreadsheet);

        // Layer 3: Verify sheet name and exact header columns
        $dataSheet = $spreadsheet->getSheetByName(self::DATA_SHEET_NAME);
        if (!$dataSheet) {
            throw ValidationException::withMessages([
                'file' => "Sheet '" . self::DATA_SHEET_NAME . "' tidak ditemukan. Harap gunakan template resmi tanpa mengubah nama sheet.",
            ]);
        }

        $actualHeaders = [];
        for ($col = 1; $col <= count(self::EXPECTED_HEADERS); $col++) {
            $colLetter = Coordinate::stringFromColumnIndex($col);
            $val = trim((string) $dataSheet->getCell("{$colLetter}1")->getValue());
            $actualHeaders[] = mb_strtolower($val);
        }
        $expectedLower = array_map(fn ($h) => mb_strtolower($h), self::EXPECTED_HEADERS);

        if ($actualHeaders !== $expectedLower) {
            throw ValidationException::withMessages([
                'file' => 'Struktur kolom header tidak sesuai dengan template resmi terbaru. Silakan unduh ulang template dari halaman Inventaris.',
            ]);
        }

        // Layer 4: Parse and validate all data rows
        $highestRow = $dataSheet->getHighestDataRow();
        $categoriesByName = Category::all()->keyBy(fn ($c) => mb_strtolower(trim($c->name)));
        $locationsByName = Location::all()->keyBy(fn ($l) => mb_strtolower(trim($l->name)));
        $validConditions = [
            'normal' => 'Normal',
            'perbaikan' => 'Perbaikan',
            'rusak' => 'Rusak',
        ];

        $rowsToInsert = [];
        $rowErrors = [];

        for ($row = 2; $row <= $highestRow; $row++) {
            $brand = $this->cleanCellValue($dataSheet->getCell("A{$row}")->getValue());
            $type = $this->cleanCellValue($dataSheet->getCell("B{$row}")->getValue());
            $serialNumber = $this->cleanCellValue($dataSheet->getCell("C{$row}")->getValue());
            $inventoryNumber = $this->cleanCellValue($dataSheet->getCell("D{$row}")->getValue());
            $categoryName = $this->cleanCellValue($dataSheet->getCell("E{$row}")->getValue());
            $areaName = $this->cleanCellValue($dataSheet->getCell("F{$row}")->getValue());
            $warehouseName = $this->cleanCellValue($dataSheet->getCell("G{$row}")->getValue());
            $conditionRaw = $this->cleanCellValue($dataSheet->getCell("H{$row}")->getValue());
            $quantityRaw = $dataSheet->getCell("I{$row}")->getValue();
            $description = $this->cleanCellValue($dataSheet->getCell("J{$row}")->getValue());

            // Skip completely empty rows
            if (
                $brand === null && $type === null && $serialNumber === null &&
                $inventoryNumber === null && $categoryName === null &&
                $areaName === null && $warehouseName === null &&
                $conditionRaw === null && ($quantityRaw === null || trim((string) $quantityRaw) === '') &&
                $description === null
            ) {
                continue;
            }

            if ($brand === null && $type === null && $serialNumber === null && $inventoryNumber === null) {
                $rowErrors[] = "Baris {$row}: Minimal isi salah satu dari Merk, Tipe, Serial Number, atau Nomor Inventaris.";
            }

            // Category check
            $categoryId = null;
            if ($categoryName === null) {
                $rowErrors[] = "Baris {$row}: Kolom Kategori wajib diisi.";
            } else {
                $cat = $categoriesByName->get(mb_strtolower($categoryName));
                if (!$cat) {
                    $rowErrors[] = "Baris {$row}: Kategori '{$categoryName}' tidak ditemukan di master kategori.";
                } else {
                    $categoryId = $cat->id;
                }
            }

            // Area Penempatan & Gudang check
            $locationId = null;
            if ($areaName === null) {
                $rowErrors[] = "Baris {$row}: Kolom Area Penempatan wajib diisi.";
            }
            if ($warehouseName === null) {
                $rowErrors[] = "Baris {$row}: Kolom Gudang wajib diisi.";
            } else {
                $loc = $locationsByName->get(mb_strtolower($warehouseName));
                if (!$loc) {
                    $rowErrors[] = "Baris {$row}: Gudang '{$warehouseName}' tidak ditemukan di daftar lokasi.";
                } elseif ($loc->status !== 'aktif') {
                    $rowErrors[] = "Baris {$row}: Gudang '{$warehouseName}' berstatus non-aktif.";
                } else {
                    $actualArea = ($loc->placement !== null && trim($loc->placement) !== '')
                        ? trim($loc->placement)
                        : self::UNASSIGNED_PLACEMENT_LABEL;

                    if ($areaName !== null && mb_strtolower($areaName) !== mb_strtolower($actualArea)) {
                        $rowErrors[] = "Baris {$row}: Gudang '{$loc->name}' berada di Area Penempatan '{$actualArea}', bukan '{$areaName}'.";
                    } else {
                        $locationId = $loc->id;
                    }
                }
            }

            // Condition check
            $condition = null;
            if ($conditionRaw === null) {
                $rowErrors[] = "Baris {$row}: Kolom Kondisi wajib diisi (Normal, Perbaikan, atau Rusak).";
            } else {
                $condKey = mb_strtolower($conditionRaw);
                if (!isset($validConditions[$condKey])) {
                    $rowErrors[] = "Baris {$row}: Kondisi '{$conditionRaw}' tidak valid. Pilihan: Normal, Perbaikan, Rusak.";
                } else {
                    $condition = $validConditions[$condKey];
                }
            }

            // Quantity check
            $quantity = 1;
            if ($quantityRaw !== null && trim((string) $quantityRaw) !== '') {
                if (!is_numeric($quantityRaw) || (int) $quantityRaw != $quantityRaw || (int) $quantityRaw < 1) {
                    $rowErrors[] = "Baris {$row}: Quantity harus berupa angka bulat minimal 1.";
                } else {
                    $quantity = (int) $quantityRaw;
                }
            }

            $rowsToInsert[] = [
                'brand' => $brand,
                'type' => $type,
                'serial_number' => $serialNumber,
                'inventory_number' => $inventoryNumber,
                'category_id' => $categoryId,
                'location_id' => $locationId,
                'condition' => $condition,
                'quantity' => $quantity,
                'description' => $description,
                'is_available' => true,
            ];
        }

        if (count($rowsToInsert) === 0 && count($rowErrors) === 0) {
            throw ValidationException::withMessages([
                'file' => 'Template Excel masih kosong. Silakan isi minimal 1 baris data barang.',
            ]);
        }

        if (count($rowErrors) > 0) {
            $previewErrors = array_slice($rowErrors, 0, 8);
            if (count($rowErrors) > 8) {
                $remaining = count($rowErrors) - 8;
                $previewErrors[] = "...dan {$remaining} kesalahan baris lainnya.";
            }

            throw ValidationException::withMessages([
                'file' => implode("\n", $previewErrors),
            ]);
        }

        $spreadsheet->disconnectWorksheets();

        DB::transaction(function () use ($rowsToInsert) {
            $timestamp = now();
            foreach (array_chunk($rowsToInsert, 500) as $rows) {
                SparePart::insert(array_map(fn ($row) => $row + [
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ], $rows));
            }

            $count = count($rowsToInsert);
            Activity::create([
                'user_name' => auth()->user()->name ?? 'Sistem',
                'action' => 'created',
                'description' => "Mengimport {$count} data barang ke inventaris via Excel",
                'item_name' => "{$count} Barang (Import Excel)",
            ]);

            Notification::create([
                'title' => 'Import Inventaris Berhasil',
                'message' => "{$count} data barang berhasil diimport dari template Excel.",
                'type' => 'activity',
                'link' => '/inventory',
            ]);
        });

        return count($rowsToInsert);
    }

    private function toExcelRangeName(string $areaLabel): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9]/', '_', trim($areaLabel));
        return 'AREA_' . $sanitized;
    }

    private function assertValidTemplateSignature(Spreadsheet $spreadsheet): void
    {
        $metaSheet = $spreadsheet->getSheetByName(self::META_SHEET_NAME);
        if (!$metaSheet) {
            throw ValidationException::withMessages([
                'file' => 'File Excel ditolak! File bukan berasal dari template resmi sistem. Silakan unduh template dari halaman Inventaris.',
            ]);
        }

        $code = trim((string) $metaSheet->getCell('B1')->getValue());
        $generatedAt = trim((string) $metaSheet->getCell('B2')->getValue());
        $signature = trim((string) $metaSheet->getCell('B3')->getValue());

        if ($code !== self::TEMPLATE_CODE || $generatedAt === '' || $signature === '') {
            throw ValidationException::withMessages([
                'file' => 'Template versi lama atau signature rusak. Silakan unduh ulang template resmi terbaru.',
            ]);
        }

        $expected = $this->computeSignature($code, $generatedAt);
        if (!hash_equals($expected, $signature)) {
            throw ValidationException::withMessages([
                'file' => 'Signature template tidak valid! Harap gunakan template resmi yang diunduh dari aplikasi ini.',
            ]);
        }
    }

    private function computeSignature(string $templateCode, string $generatedAt): string
    {
        return hash_hmac('sha256', "{$templateCode}|{$generatedAt}", (string) config('app.key'));
    }

    private function cleanCellValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);
        return $trimmed === '' ? null : $trimmed;
    }
}
