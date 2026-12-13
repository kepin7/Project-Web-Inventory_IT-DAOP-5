<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Notification;
use App\Models\SparePart;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
            'search' => 'nullable|string|max:255',
            'type' => 'nullable|in:in,out',
        ]);
        $dateStart = $filters['date_start'] ?? null;
        $dateEnd = isset($filters['date_end']) ? Carbon::parse($filters['date_end'])->addDay()->toDateString() : null;
        $search = $filters['search'] ?? null;
        $typeFilter = $filters['type'] ?? null;

        $movementsQuery = StockMovement::with(['sparePart', 'location'])
            ->select('transaction_id', 'type', 'pic_name', 'reference', 'contract_number', 'notes', 'condition', 'location_id', 'destination',
                \DB::raw('MAX(id) as id'),
                \DB::raw('MAX(date) as date'),
                \DB::raw('MAX(spare_part_id) as spare_part_id'),
                \DB::raw('COALESCE(SUM(quantity), COUNT(id)) as quantity')
            )
            ->groupBy('transaction_id', 'type', 'pic_name', 'reference', 'contract_number', 'notes', 'condition', 'location_id', 'destination')
            ->orderBy('date', 'desc');

        if ($dateStart) {
            $movementsQuery->where('date', '>=', $dateStart);
        }
        if ($dateEnd) {
            $movementsQuery->where('date', '<', $dateEnd);
        }
        if ($search) {
            $movementsQuery->where(function ($q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                  ->orWhere('pic_name', 'like', "%{$search}%")
                  ->orWhere('destination', 'like', "%{$search}%")
                  ->orWhere('contract_number', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhereHas('sparePart', function ($q2) use ($search) {
                      $q2->where('brand', 'like', "%{$search}%")
                         ->orWhere('type', 'like', "%{$search}%");
                  });
            });
        }
        if ($typeFilter) {
            $movementsQuery->where('type', $typeFilter);
        }

        $movements = $movementsQuery->paginate(15)->withQueryString();

        // Custom counting logic for transactions (not individual items) based on period
        $summaryQuery = StockMovement::select('type')
            ->selectRaw('COUNT(DISTINCT transaction_id) AS transaction_count')
            ->groupBy('type');

        if ($dateStart) {
            $summaryQuery->where('date', '>=', $dateStart);
        }
        if ($dateEnd) {
            $summaryQuery->where('date', '<', $dateEnd);
        }

        $counts = $summaryQuery->pluck('transaction_count', 'type');

        $summary = [
            'in' => (int) ($counts['in'] ?? 0),
            'out' => (int) ($counts['out'] ?? 0),
        ];

        $locations = \App\Models\Location::where('status', 'aktif')
            ->orderBy('placement')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('StockMovement/Index', [
            'movements' => $movements,
            'summary' => $summary,
            'categories' => fn () => Category::orderBy('name')->get(['id', 'name']),
            'locations' => $locations,
            'filters' => $filters,
        ]);
    }

    public function items(Request $request)
    {
        $filters = $request->validate([
            'type' => 'required|in:in,out',
            'search' => 'nullable|string|max:255',
            'category_id' => 'nullable|integer',
            'cursor' => 'nullable|string|max:512',
        ]);

        $items = SparePart::with('category:id,name')
            ->select('id', 'brand', 'type', 'serial_number', 'inventory_number', 'condition', 'category_id', 'quantity', 'is_available');

        if (isset($filters['category_id'])) {
            $items->where('category_id', $filters['category_id']);
        }

        foreach (preg_split('/\s+/u', trim($filters['search'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $term) {
            $search = "%{$term}%";
            $items->where(function ($query) use ($search) {
                $query->where('brand', 'like', $search)
                    ->orWhere('type', 'like', $search)
                    ->orWhere('serial_number', 'like', $search)
                    ->orWhere('inventory_number', 'like', $search)
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', $search));
            });
        }

        if ($filters['type'] === 'out') {
            $items->where('is_available', true)->whereRaw('COALESCE(quantity, 1) > 0');
        } else {
            $netBorrowed = StockMovement::selectRaw("COALESCE(SUM(CASE WHEN type = 'out' THEN quantity ELSE -quantity END), 0)")
                ->whereColumn('spare_part_id', 'spare_parts.id');

            $items->selectSub($netBorrowed, 'net_borrowed')
                ->where(fn ($query) => $query->where('is_available', false)->orWhere($netBorrowed, '>', 0));
        }

        $page = $items->orderBy('id')->cursorPaginate(30)->through(function (SparePart $item) {
            $item->available_quantity = $item->is_available ? max(0, (int) ($item->quantity ?? 1)) : 0;
            $item->borrowed_quantity = max(0, (int) $item->net_borrowed);
            if ($item->borrowed_quantity === 0 && ! $item->is_available) {
                $item->borrowed_quantity = max(1, (int) ($item->quantity ?? 1));
            }
            unset($item->net_borrowed);

            return $item;
        });

        return response()->json($page);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:in,out',
            'pic_name' => 'required|string|max:255',
            'date' => 'required|date',
            'notes' => 'nullable|string',
            'condition' => 'required_if:type,in|nullable|string|max:255',
            'contract_number' => 'nullable|string|max:255',
            'quantity' => 'nullable|integer|min:1',
            'spare_part_ids' => 'required|array|min:1',
            'spare_part_ids.*' => 'integer|distinct|exists:spare_parts,id',
            'location_id' => 'required_if:type,in|nullable|exists:locations,id',
            'destination' => [
                Rule::requiredIf(fn () => $request->input('type') === 'out' && empty($request->input('location_id'))),
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $transactionId = 'TRX-'.strtoupper(\Str::random(12));
        $contractNumber = $validated['contract_number'] ?? $request->input('reference') ?? null;
        $quantity = (int) ($validated['quantity'] ?? 1);
        $hasDestination = !empty(trim((string) ($validated['destination'] ?? '')));
        $effectiveLocationId = $validated['type'] === 'in'
            ? $validated['location_id']
            : (!$hasDestination ? ($validated['location_id'] ?? null) : null);
        $effectiveDestination = $validated['type'] === 'out' && empty($effectiveLocationId)
            ? ($validated['destination'] ?? null)
            : null;

        DB::transaction(function () use ($validated, $transactionId, $contractNumber, $quantity, $effectiveLocationId, $effectiveDestination) {
            $sparePartIds = $validated['spare_part_ids'];
            sort($sparePartIds, SORT_NUMERIC);
            foreach ($sparePartIds as $sparePartId) {
                $sparePart = SparePart::lockForUpdate()->findOrFail($sparePartId);
                $itemName = trim(($sparePart->brand ?? '') . ' ' . ($sparePart->type ?? ''));
                if (empty($itemName)) {
                    $itemName = $sparePart->inventory_number ?? 'Barang';
                }

                $outSum = (int) $sparePart->stockMovements()->where('type', 'out')->sum('quantity');
                $inSum = (int) $sparePart->stockMovements()->where('type', 'in')->sum('quantity');
                $netBorrowed = max(0, $outSum - $inSum);
                $isLegacyUnavailable = ($netBorrowed === 0 && !$sparePart->is_available);
                $borrowedQty = $isLegacyUnavailable ? max(1, (int) ($sparePart->quantity ?? 1)) : $netBorrowed;
                $availableQty = $sparePart->is_available ? max(0, (int) ($sparePart->quantity ?? 1)) : 0;

                if ($validated['type'] === 'out') {
                    if ($availableQty <= 0) {
                        throw ValidationException::withMessages([
                            'spare_part_ids' => "Barang '{$itemName}' tidak tersedia (stok 0) sehingga tidak dapat dipinjam / Stock Out.",
                        ]);
                    }
                    if ($quantity > $availableQty) {
                        throw ValidationException::withMessages([
                            'quantity' => "Jumlah keluar ({$quantity}) melebihi stok tersedia ({$availableQty} unit) untuk '{$itemName}'.",
                        ]);
                    }
                } else {
                    if ($borrowedQty <= 0) {
                        throw ValidationException::withMessages([
                            'spare_part_ids' => "Barang '{$itemName}' belum pernah dipinjam sehingga tidak dapat dilakukan Stock In (pengembalian).",
                        ]);
                    }
                    if ($quantity > $borrowedQty) {
                        throw ValidationException::withMessages([
                            'quantity' => "Jumlah pengembalian ({$quantity}) melebihi jumlah yang sedang dipinjam ({$borrowedQty} unit) untuk '{$itemName}'.",
                        ]);
                    }
                }

                StockMovement::create([
                    'transaction_id' => $transactionId,
                    'spare_part_id' => $sparePartId,
                    'type' => $validated['type'],
                    'quantity' => $quantity,
                    'date' => $validated['date'],
                    'pic_name' => $validated['pic_name'],
                    'notes' => $validated['notes'] ?? null,
                    'condition' => $validated['condition'] ?? null,
                    'location_id' => $effectiveLocationId,
                    'destination' => $effectiveDestination,
                    'contract_number' => $contractNumber,
                    'reference' => $contractNumber ?? 'N/A',
                ]);

                // Update ketersediaan barang, jumlah, dan kondisi berdasarkan tipe transaksi
                $updateData = [];

                if ($validated['type'] === 'in') {
                    $updateData['is_available'] = true;
                    if (!empty($validated['condition'])) {
                        $updateData['condition'] = $validated['condition'];
                    }
                    if (!empty($effectiveLocationId)) {
                        $updateData['location_id'] = $effectiveLocationId;
                    }
                    if ($isLegacyUnavailable) {
                        $updateData['quantity'] = max(1, (int) ($sparePart->quantity ?? 1));
                    } else {
                        $updateData['quantity'] = (int) ($sparePart->quantity ?? 0) + $quantity;
                    }
                } else {
                    if (!empty($effectiveLocationId)) {
                        $updateData['location_id'] = $effectiveLocationId;
                    }
                    $newQty = max(0, $availableQty - $quantity);
                    $updateData['quantity'] = $newQty;
                    $updateData['is_available'] = $newQty > 0;
                }

                $sparePart->update($updateData);

                $typeLabel = $validated['type'] === 'in' ? 'masuk' : 'keluar';

                Activity::create([
                    'user_name' => auth()->user()->name ?? 'Sistem',
                    'action' => $validated['type'] === 'in' ? 'stock_in' : 'stock_out',
                    'description' => "Stok {$typeLabel} ({$quantity} unit): {$itemName} ({$transactionId})",
                    'category_id' => $sparePart->category_id,
                    'item_name' => $itemName,
                ]);
            }

            $typeLabel = $validated['type'] === 'in' ? 'Masuk' : 'Keluar';

            Notification::create([
                'title' => "Stok {$typeLabel}",
                'message' => "Transaksi {$transactionId} dicatat: stok {$typeLabel} untuk " . count($validated['spare_part_ids']) . " barang (" . ($quantity * count($validated['spare_part_ids'])) . " unit).",
                'type' => 'activity',
                'link' => '/stock-movement',
            ]);
        });

        return redirect()->back()->with('success', 'Transaksi pergerakan stok berhasil dicatat.');
    }

    public function show($transaction_id)
    {
        $movements = StockMovement::with(['sparePart.category', 'location'])
            ->where('transaction_id', $transaction_id)
            ->get();

        return response()->json($movements);
    }
}
