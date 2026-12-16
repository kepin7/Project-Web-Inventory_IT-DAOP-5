<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Category;
use App\Models\SparePart;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $canViewActivities = $user?->is_active && ($user->isAdmin() || $user->isSuperAdmin());

        $stockCounts = SparePart::selectRaw('COUNT(*) AS total')
            ->selectRaw("COUNT(CASE WHEN is_available = 1 AND COALESCE(quantity, 1) > 0 AND `condition` = 'Normal' THEN 1 END) AS normal")
            ->selectRaw("COUNT(CASE WHEN is_available = 1 AND COALESCE(quantity, 1) > 0 AND `condition` = 'Perbaikan' THEN 1 END) AS repair")
            ->selectRaw("COUNT(CASE WHEN is_available = 1 AND COALESCE(quantity, 1) > 0 AND `condition` = 'Rusak' THEN 1 END) AS broken")
            ->selectRaw('COUNT(CASE WHEN is_available = 0 OR COALESCE(quantity, 1) <= 0 THEN 1 END) AS unavailable')
            ->first();
        $totalSpareParts = (int) $stockCounts->total;

        // Group parts to check availability and repair status
        $groups = DB::query()->fromSub(SparePart::stockGroups(), 'stock_groups')
            ->leftJoin('categories', 'categories.id', '=', 'stock_groups.category_id')
            ->where(function ($query) {
                $query->whereRaw('stock_groups.available_count <= COALESCE(categories.low_stock_threshold, ?)', [Category::DEFAULT_LOW_STOCK_THRESHOLD])
                    ->orWhere('stock_groups.repair_count', '>', 0);
            })
            ->select('stock_groups.*', 'categories.name as category_name', 'categories.low_stock_threshold')
            ->cursor();

        $menipisCount = 0;

        // Tindakan Diperlukan - items with low/zero stock or in repair
        $actionRequiredItems = ['Habis' => [], 'Menipis' => [], 'Perbaikan' => []];

        foreach ($groups as $group) {
            $status = null;
            if ($group->available_count == 0) {
                $status = 'Habis';
            } elseif ($group->available_count <= ($group->low_stock_threshold ?? Category::DEFAULT_LOW_STOCK_THRESHOLD)) {
                $status = 'Menipis';
                $menipisCount++;
            }

            $itemName = trim($group->brand.' '.$group->type) ?: ($group->fallback_name ?? 'Barang');

            if ($status && count($actionRequiredItems[$status]) < 100) {
                $actionRequiredItems[$status][] = [
                    'name' => $itemName,
                    'qty' => (int) $group->available_count,
                    'status' => $status,
                    'category' => $group->category_name ?? '-',
                ];
            }

            if ($group->repair_count > 0 && count($actionRequiredItems['Perbaikan']) < 100) {
                $actionRequiredItems['Perbaikan'][] = [
                    'name' => $itemName . ' (Perbaikan)',
                    'qty' => (int) $group->repair_count,
                    'status' => 'Perbaikan',
                    'category' => $group->category_name ?? '-',
                ];
            }
        }

        $actionRequiredItems = array_slice(array_merge(...array_values($actionRequiredItems)), 0, 100);

        // Aktivitas Terkini - filter by period
        $activityPeriod = $request->query('activity_period');
        $activitiesQuery = Activity::with('category')->latest();

        if ($activityPeriod === 'hari_ini') {
            $activitiesQuery->whereDate('created_at', now()->today());
        } elseif ($activityPeriod === 'minggu_ini') {
            $activitiesQuery->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($activityPeriod === 'bulan_ini') {
            $activitiesQuery->whereMonth('created_at', now()->month)
                            ->whereYear('created_at', now()->year);
        }

        // Retrieve activities (limit to 100 so it doesn't overload, but it's much larger than 10)
        $activities = $canViewActivities ? $activitiesQuery->take(100)->get() : [];
        $allCategories = Category::all();

        $rawCategories = SparePart::join('categories', 'spare_parts.category_id', '=', 'categories.id')
            ->select('categories.name', \DB::raw('count(spare_parts.id) as count'))
            ->groupBy('categories.name')
            ->get();

        // Largest Remainder Method: agar total persentase selalu tepat 100%
        $exactPercentages = $rawCategories->map(function ($item) use ($totalSpareParts) {
            $exact = $totalSpareParts > 0 ? ($item->count / $totalSpareParts) * 100 : 0;

            return [
                'name' => $item->name,
                'count' => $item->count,
                'floor' => (int) floor($exact),
                'remainder' => $exact - floor($exact),
            ];
        });

        $totalFloor = $exactPercentages->sum('floor');
        $remainder = 100 - $totalFloor;

        $categoriesData = $exactPercentages
            ->sortByDesc('remainder')
            ->values()
            ->map(function ($item, $i) use (&$remainder) {
                $percentage = $item['floor'] + ($remainder-- > 0 ? 1 : 0);

                return [
                    'name' => $item['name'],
                    'count' => $item['count'],
                    'percentage' => $percentage,
                ];
            })
            ->sortByDesc('count')
            ->values();

        // Calculate dynamic growth (items added this month vs total)
        $currentMonthCount = SparePart::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
        $growthPercentage = $totalSpareParts > 0 ? round(($currentMonthCount / $totalSpareParts) * 100, 1) : 0;

        // Chart Data Calculation
        $period = $request->query('period', 'minggu_ini');

        $dateStart = now()->startOfWeek();
        $dateEnd = now()->endOfWeek();
        $format = 'D';

        if ($period === 'minggu_lalu') {
            $dateStart = now()->subWeek()->startOfWeek();
            $dateEnd = now()->subWeek()->endOfWeek();
        } elseif ($period === 'bulan_ini') {
            $dateStart = now()->startOfMonth();
            $dateEnd = now()->endOfMonth();
            $format = 'd';
        }

        $labels = [];
        $currentDate = $dateStart->copy();
        while ($currentDate <= $dateEnd) {
            if ($format === 'D') {
                $dayNames = ['Sun' => 'Min', 'Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam', 'Fri' => 'Jum', 'Sat' => 'Sab'];
                $labels[] = $dayNames[$currentDate->format('D')];
            } else {
                $labels[] = $currentDate->format('d/m');
            }
            $currentDate->addDay();
        }

        $movements = StockMovement::whereBetween('date', [$dateStart->format('Y-m-d'), $dateEnd->format('Y-m-d')])
            ->select('date', 'type', \DB::raw('count(id) as quantity'))
            ->groupBy('date', 'type')
            ->get();

        $dataIn = array_fill(0, count($labels), 0);
        $dataOut = array_fill(0, count($labels), 0);

        foreach ($movements as $movement) {
            $movementDate = Carbon::parse($movement->date);
            $index = $dateStart->diffInDays($movementDate);

            if ($index >= 0 && $index < count($labels)) {
                if ($movement->type === 'in') {
                    $dataIn[$index] += $movement->quantity;
                } else {
                    $dataOut[$index] += $movement->quantity;
                }
            }
        }

        $chartData = [
            'labels' => $labels,
            'dataIn' => $dataIn,
            'dataOut' => $dataOut,
            'period' => $period,
            'max' => max(10, max($dataIn) + 10, max($dataOut) + 10), // dynamically set max y-axis
        ];

        return Inertia::render('Dashboard/Index', [
            'totalSpareParts' => $totalSpareParts,
            'normalCount' => (int) $stockCounts->normal,
            'repairCount' => (int) $stockCounts->repair,
            'brokenCount' => (int) $stockCounts->broken,
            'menipisCount' => $menipisCount,
            'habisCount' => (int) $stockCounts->unavailable,
            'categoriesData' => $categoriesData,
            'growthPercentage' => $growthPercentage,
            'chartData' => $chartData,
            'activities' => $activities,
            'allCategories' => $allCategories,
            'selectedActivityPeriod' => $activityPeriod ?? '',
            'actionRequiredItems' => $actionRequiredItems,
        ]);
    }
}
