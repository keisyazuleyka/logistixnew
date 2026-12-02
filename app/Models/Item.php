<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    public const LEVEL_OUT_OF_STOCK = 'OUT OF STOCK';
    public const LEVEL_LOW_STOCK = 'LOW STOCK';
    public const LEVEL_NORMAL_STOCK = 'NORMAL STOCK';
    public const LEVEL_OVERSTOCK = 'OVERSTOCK';

    public const STOCK_LEVELS = [
        self::LEVEL_OUT_OF_STOCK,
        self::LEVEL_LOW_STOCK,
        self::LEVEL_NORMAL_STOCK,
        self::LEVEL_OVERSTOCK,
    ];

    protected $fillable = [
        'kode_barang',
        'nama_barang',
        'kategori',
        'harga',
        'stok',
        'min_stok',
        'max_stok',
    ];

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'item_id');
    }

    public function stockAdjustments()
    {
        return $this->hasMany(StockAdjustment::class, 'item_id');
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
        $max = $this->effectiveMaxStock($globalMax, $globalMin);

        if ($qty <= 0) {
            return self::LEVEL_OUT_OF_STOCK;
        }
        if ($qty <= $min) {
            return self::LEVEL_LOW_STOCK;
        }
        if ($qty > $max) {
            return self::LEVEL_OVERSTOCK;
        }
        return self::LEVEL_NORMAL_STOCK;
    }

    public function getStockLevelAttribute(): string
    {
        return $this->getStockLevel();
    }
}
