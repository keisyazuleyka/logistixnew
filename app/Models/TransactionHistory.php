<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionHistory extends Model
{
    protected $fillable = [
        'transaction_id',
        'transaction_code',
        'transaction_type',
        'item_id',
        'product_name',
        'product_code',
        'quantity',
        'previous_stock',
        'new_stock',
        'user_id',
        'user_name',
        'user_role',
        'supplier_id',
        'supplier_name',
        'delivery_personnel_name',
        'delivery_company',
        'delivery_contact',
        'delivery_reference',
        'status',
        'notes',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $history) {
            foreach (['transaction_code', 'transaction_type', 'quantity', 'previous_stock', 'new_stock', 'item_id'] as $immutableField) {
                if ($history->isDirty($immutableField)) {
                    $history->{$immutableField} = $history->getOriginal($immutableField);
                }
            }
        });
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }
}

