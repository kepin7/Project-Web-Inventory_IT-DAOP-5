<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Notification;
use App\Models\SparePart;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class NotifyLowStock extends Command
{
    protected $signature = 'stock:notify';

    protected $description = 'Generate notifications for low and empty stock';

    public function handle(): int
    {
        Cache::lock('stock:notify', 900)->get(function () {
            $now = now();
            $recent = Notification::whereIn('title', ['Stok Habis', 'Stok Menipis'])
                ->where('type', 'stock')
                ->where('created_at', '>=', $now->copy()->subDay())
                ->get(['title', 'message']);

            $notified = [];
            foreach ($recent as $notification) {
                if (preg_match('/^(.*) memiliki stok tersedia \d+ unit\.$/s', $notification->message, $match)) {
                    $notified[$notification->title][$match[1]] = true;
                }
            }

            $groups = DB::query()->fromSub(SparePart::stockGroups(), 'stock_groups')
                ->leftJoin('categories', 'categories.id', '=', 'stock_groups.category_id')
                ->whereRaw('stock_groups.available_count <= COALESCE(categories.low_stock_threshold, ?)', [Category::DEFAULT_LOW_STOCK_THRESHOLD])
                ->select('stock_groups.*')
                ->cursor();

            $rows = [];
            foreach ($groups as $group) {
                $name = trim($group->brand.' '.$group->type) ?: ($group->fallback_name ?? 'Barang');
                $title = $group->available_count <= 0 ? 'Stok Habis' : 'Stok Menipis';
                if (isset($notified[$title][$name])) {
                    continue;
                }

                $notified[$title][$name] = true;
                $rows[] = [
                    'title' => $title,
                    'message' => "{$name} memiliki stok tersedia {$group->available_count} unit.",
                    'type' => 'stock',
                    'link' => '/inventory',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if (count($rows) === 500) {
                    Notification::insert($rows);
                    $rows = [];
                }
            }

            if ($rows !== []) {
                Notification::insert($rows);
            }
        });

        return self::SUCCESS;
    }
}
