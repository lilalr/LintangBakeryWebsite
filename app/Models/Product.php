<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price_per_bal',
        'price_per_kg',
        'cost_price',
        'image',
        'category',
        'sales_channel',
        'stock',
        'min_stock',
    ];

    protected function casts(): array
    {
        return [
            'price_per_bal' => 'integer',
            'price_per_kg' => 'integer',
            'cost_price' => 'decimal:2',
            'stock' => 'integer',
            'min_stock' => 'integer',
        ];
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockMutations(): HasMany
    {
        return $this->hasMany(StockMutation::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Status stok: Aman / Menipis / Habis */
    public function stockStatus(): string
    {
        if ($this->stock <= 0) {
            return 'Habis';
        }

        if ($this->stock <= 10) {
            return 'Menipis';
        }

        return 'Aman';
    }

    public function imageUrl(string $fallback = 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&q=80'): string
    {
        $img = trim((string) $this->image);

        if ($img === '') {
            return $fallback;
        }

        if (Str::startsWith($img, ['http://', 'https://'])) {
            return $img;
        }

        if (Str::startsWith($img, ['storage/', '/storage/'])) {
            return asset(ltrim($img, '/'));
        }

        if (Str::startsWith($img, 'products/')) {
            return asset('storage/' . $img);
        }

        return file_exists(public_path('storage/' . $img))
            ? asset('storage/' . $img)
            : asset(ltrim($img, '/'));
    }

    public function effectivePricePerKg(): int
    {
        if ($this->price_per_kg !== null && $this->price_per_kg > 0) {
            return (int) $this->price_per_kg;
        }

        return (int) round($this->price_per_bal / 3);
    }
}
