<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    public const LEVEL_OUT_OF_STOCK = 'Stok Habis';
    public const LEVEL_LOW_STOCK = 'Stok Menipis';
    public const LEVEL_IN_STOCK = 'Stok Tersedia';

    public const STOCK_LEVELS = [
        self::LEVEL_IN_STOCK,
        self::LEVEL_LOW_STOCK,
        self::LEVEL_OUT_OF_STOCK,
    ];

    protected $fillable = [
        'kode_barang',
        'nama_barang',
        'kategori',
        'category_id',
        'deskripsi',
        'supplier_id',
        'harga',
        'stok',
        'min_stok',
        'max_stok',
        'stock_alert_state',
    ];

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'item_id');
    }

    public function transactionHistories()
    {
        return $this->hasMany(TransactionHistory::class, 'item_id');
    }

    public function stockAdjustments()
    {
        return $this->hasMany(StockAdjustment::class, 'item_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function effectiveMinStock(?int $globalMin = null): int
    {
        if ($this->min_stok !== null) {
            return (int) $this->min_stok;
        }
        return $globalMin ?? SystemSetting::defaultMinStock();
    }

    public function effectiveMaxStock(?int $globalMax = null, ?int $globalMin = null): int
    {
        $min = $this->effectiveMinStock($globalMin);
        if ($this->max_stok !== null) {
            return max($min + 1, (int) $this->max_stok);
        }
        return max($min + 1, $globalMax ?? SystemSetting::defaultMaxStock());
    }

    public function getStockLevel(?int $globalMin = null, ?int $globalMax = null): string
    {
        $qty = (int) $this->stok;
        $min = $this->effectiveMinStock($globalMin);

        if ($qty <= 0) {
            return self::LEVEL_OUT_OF_STOCK;
        }
        if ($qty <= $min) {
            return self::LEVEL_LOW_STOCK;
        }
        return self::LEVEL_IN_STOCK;
    }

    public function getStockLevelAttribute(): string
    {
        return $this->getStockLevel();
    }
}
