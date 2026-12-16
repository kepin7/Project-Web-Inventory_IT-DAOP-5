<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Location;
use App\Models\Notification;
use App\Models\SparePart;
use App\Services\InventoryExcelService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $query = SparePart::with(['category', 'location']);
        $request->validate([
            'search' => 'nullable|string|max:255',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
            'sort_dir' => 'nullable|in:asc,desc',
        ]);

        // Filter by Search
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('brand', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('inventory_number', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('location', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by Category
        if ($request->has('category') && $request->category != '') {
            $query->where('category_id', $request->category);
        }

        // Filter by Location
        if ($request->has('location') && $request->location != '') {
            $query->where('location_id', $request->location);
        }

        // Filter by Condition
        if ($request->has('condition') && $request->condition != '') {
            $query->where('condition', $request->condition);
        }

        // Filter by Date Start
        if ($request->has('date_start') && $request->date_start != '') {
            $query->where('spare_parts.created_at', '>=', $request->date_start);
        }

        // Filter by Date End
        if ($request->has('date_end') && $request->date_end != '') {
            $query->where('spare_parts.created_at', '<', Carbon::parse($request->date_end)->addDay()->toDateString());
        }

        $status = $request->query('status');
        if ($status === 'habis') {
            $query->where(function ($query) {
                $query->where('spare_parts.is_available', false)
                    ->orWhere('spare_parts.quantity', '<=', 0);
            });
        } elseif (in_array($status, ['aman', 'menipis'], true)) {
            $operator = $status === 'menipis' ? '<=' : '>';
            $threshold = Category::select('low_stock_threshold')
                ->whereColumn('categories.id', 'spare_parts.category_id')
                ->toSql();

            $query->where('spare_parts.is_available', true)
                ->whereRaw('COALESCE(spare_parts.quantity, 1) > 0')
                ->whereRaw(
                    "COALESCE(spare_parts.quantity, 1) {$operator} COALESCE(({$threshold}), ?)",
                    [Category::DEFAULT_LOW_STOCK_THRESHOLD]
                );
        }

        // Sorting
        $sortBy = $request->has('sort_by') && $request->sort_by != '' ? $request->sort_by : 'created_at';
        $sortDir = $request->has('sort_dir') && $request->sort_dir != '' ? $request->sort_dir : 'desc';

        if ($sortBy == 'category') {
            $query->join('categories', 'spare_parts.category_id', '=', 'categories.id')
                ->orderBy('categories.name', $sortDir)
                ->select('spare_parts.*');
        } elseif ($sortBy == 'location') {
            $query->join('locations', 'spare_parts.location_id', '=', 'locations.id')
                ->orderBy('locations.name', $sortDir)
                ->select('spare_parts.*');
        } elseif ($sortBy == 'brand') {
            $query->orderBy('brand', $sortDir)->orderBy('type', $sortDir);
        } else {
            // Include created_at, serial_number, condition, etc.
            // Check if it's a valid column to avoid SQL injection
            $validColumns = ['id', 'created_at', 'brand', 'serial_number', 'condition', 'inventory_number'];
            if (in_array($sortBy, $validColumns)) {
                $query->orderBy($sortBy, $sortDir);
            } else {
                $query->orderBy('created_at', 'desc');
            }
        }

        $spareParts = $query->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $locations = Location::where('status', 'aktif')
            ->orderBy('placement')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('Inventory/Index', [
            'spareParts' => $spareParts,
            'defaultLowStockThreshold' => Category::DEFAULT_LOW_STOCK_THRESHOLD,
            'categories' => $categories,
            'locations' => $locations,
            'filters' => $request->only(['search', 'category', 'location', 'condition', 'date_start', 'date_end', 'sort_by', 'sort_dir', 'status']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'location_id' => 'required|exists:locations,id',
            'brand' => 'nullable|string|max:255',
            'type' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:255',
            'inventory_number' => 'nullable|string|max:255',
            'condition' => 'required|in:Normal,Perbaikan,Rusak',
            'quantity' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'image' => 'nullable|image|max:5120', // maks 5MB
        ]);

        $validated['quantity'] = $validated['quantity'] ?? 1;
        $validated['is_available'] = $validated['quantity'] > 0;

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('spare_parts', 'public');
        }

        $sparePart = SparePart::create($validated);

        $itemName = trim(($validated['brand'] ?? '') . ' ' . ($validated['type'] ?? ''));
        if (empty($itemName)) {
            $itemName = $validated['inventory_number'] ?? 'Barang';
        }

        Activity::create([
            'user_name' => auth()->user()->name ?? 'Sistem',
            'action' => 'created',
            'description' => "Menambahkan {$itemName} ke inventaris",
            'category_id' => $validated['category_id'],
            'item_name' => $itemName,
        ]);

        Notification::create([
            'title' => 'Barang Ditambahkan',
            'message' => "{$itemName} berhasil ditambahkan ke inventaris.",
            'type' => 'activity',
            'link' => '/inventory',
        ]);

        return redirect()->back()->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update(Request $request, SparePart $sparePart)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'location_id' => 'required|exists:locations,id',
            'brand' => 'nullable|string|max:255',
            'type' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:255',
            'inventory_number' => 'nullable|string|max:255',
            'condition' => 'required|in:Normal,Perbaikan,Rusak',
            'quantity' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'image' => 'nullable|image|max:5120',
        ]);

        $validated['quantity'] = $validated['quantity'] ?? 1;
        $validated['is_available'] = $validated['quantity'] > 0;

        if ($request->hasFile('image')) {
            if ($sparePart->image) {
                Storage::disk('public')->delete($sparePart->image);
            }
            $validated['image'] = $request->file('image')->store('spare_parts', 'public');
        }

        $oldItemName = trim(($sparePart->brand ?? '') . ' ' . ($sparePart->type ?? ''));
        if (empty($oldItemName)) {
            $oldItemName = $sparePart->inventory_number ?? 'Barang';
        }

        $sparePart->update($validated);

        $newItemName = trim(($validated['brand'] ?? '') . ' ' . ($validated['type'] ?? ''));
        if (empty($newItemName)) {
            $newItemName = $validated['inventory_number'] ?? $oldItemName;
        }

        Activity::create([
            'user_name' => auth()->user()->name ?? 'Sistem',
            'action' => 'updated',
            'description' => "Memperbarui data {$newItemName}",
            'category_id' => $validated['category_id'],
            'item_name' => $newItemName,
        ]);

        Notification::create([
            'title' => 'Data Barang Diperbarui',
            'message' => "Data {$newItemName} berhasil diperbarui.",
            'type' => 'activity',
            'link' => '/inventory',
        ]);

        return redirect()->back()->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(SparePart $sparePart)
    {
        $itemName = trim(($sparePart->brand ?? '') . ' ' . ($sparePart->type ?? ''));
        if (empty($itemName)) {
            $itemName = $sparePart->inventory_number ?? 'Barang';
        }
        $categoryId = $sparePart->category_id;

        if ($sparePart->image) {
            Storage::disk('public')->delete($sparePart->image);
        }
        $sparePart->delete();

        Activity::create([
            'user_name' => auth()->user()->name ?? 'Sistem',
            'action' => 'deleted',
            'description' => "Menghapus {$itemName} dari inventaris",
            'category_id' => $categoryId,
            'item_name' => $itemName,
        ]);

        Notification::create([
            'title' => 'Barang Dihapus',
            'message' => "{$itemName} berhasil dihapus dari inventaris.",
            'type' => 'activity',
            'link' => '/inventory',
        ]);

        return redirect()->back()->with('success', 'Barang berhasil dihapus.');
    }

    public function downloadTemplate(InventoryExcelService $excelService)
    {
        if (Category::count() === 0 || Location::where('status', 'aktif')->count() === 0) {
            return redirect()->back()->with('error', 'Harap buat Kategori dan minimal 1 Area Penempatan beserta Gudang aktif terlebih dahulu sebelum mengunduh template Excel.');
        }

        $spreadsheet = $excelService->buildTemplateSpreadsheet();
        $fileName = 'Template_Import_Inventaris_DAOP5.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request, InventoryExcelService $excelService)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:5120',
        ], [
            'file.required' => 'Silakan pilih file Excel yang akan diimport.',
            'file.mimes' => 'Format file tidak didukung. Hanya file Excel (.xlsx atau .xls) yang diperbolehkan.',
            'file.max' => 'Ukuran file maksimal 5MB.',
        ]);

        $importedCount = $excelService->importUploadedFile($request->file('file'));

        return redirect()->back()->with('success', "Berhasil mengimport {$importedCount} barang dari Excel.");
    }
}
