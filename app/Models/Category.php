<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    /** @use HasFactory<\Database\Factories\CategoryFactory> */
    use HasFactory;

    public const DEFAULT_LOW_STOCK_THRESHOLD = 3;

    protected $guarded = ['id'];

    public function spareParts()
    {
        return $this->hasMany(SparePart::class);
    }
}
