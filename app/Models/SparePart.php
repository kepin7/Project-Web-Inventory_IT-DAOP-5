<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SparePart extends Model
{
    /** @use HasFactory<\Database\Factories\SparePartFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function groupedStockStatus(): string
    {
        $quantity = $this->grouped_stock_quantity ?? self::where([
            'category_id' => $this->category_id,
            'brand' => $this->brand,
            'type' => $this->type,
            'is_available' => true,
        ])->selectRaw('SUM(COALESCE(quantity, 1)) AS available_quantity')->value('available_quantity');

        if ($quantity <= 0) {
            return 'Habis';
        }

        $threshold = $this->category?->low_stock_threshold ?? Category::DEFAULT_LOW_STOCK_THRESHOLD;

        return $quantity <= $threshold ? 'Menipis' : 'Aman';
    }

    public function scopeWithGroupedStockQuantity(Builder $query): Builder
    {
        $totals = self::select('category_id', 'brand', 'type')
            ->selectRaw('SUM(COALESCE(quantity, 1)) AS quantity')
            ->where('is_available', true)
            ->groupBy('category_id', 'brand', 'type');

        return $query->leftJoinSub($totals, 'stock_totals', function ($join) {
            foreach (['category_id', 'brand', 'type'] as $column) {
                $join->where(function ($match) use ($column) {
                    $match->whereColumn("spare_parts.{$column}", "stock_totals.{$column}")
                        ->orWhere(fn ($missing) => $missing->whereNull("spare_parts.{$column}")->whereNull("stock_totals.{$column}"));
                });
            }
        })->select('spare_parts.*')
            ->selectRaw('COALESCE(stock_totals.quantity, 0) AS grouped_stock_quantity');
    }

    public static function stockGroups(): Builder
    {
        return self::select('brand', 'type', 'category_id')
            ->selectRaw('SUM(CASE WHEN is_available = 1 THEN COALESCE(quantity, 1) ELSE 0 END) AS available_count')
            ->selectRaw("SUM(CASE WHEN `condition` = 'Perbaikan' THEN 1 ELSE 0 END) AS repair_count")
            ->selectRaw('MIN(inventory_number) AS fallback_name')
            ->groupBy('brand', 'type', 'category_id');
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }
}
