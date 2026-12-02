<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::where('key', $key)->first();
        return $row ? $row->value : $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value]
        );
    }

    public static function defaultMinStock(): int
    {
        return max(1, (int) static::getValue('default_min_stock', 5));
    }

    public static function defaultMaxStock(): int
    {
        $min = static::defaultMinStock();
        return max($min + 1, (int) static::getValue('default_max_stock', 100));
    }

    public static function warehouseName(): string
    {
        return (string) static::getValue('warehouse_name', 'LogisTix Central Warehouse');
    }
}

