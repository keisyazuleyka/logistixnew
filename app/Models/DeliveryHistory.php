<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryHistory extends Model
{
    protected $fillable = [
        'transaction_id',
        'updated_by',
        'status',
        'delivery_personnel_name',
        'notes',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

