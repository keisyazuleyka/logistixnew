<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    public const DELIVERY_STATUSES = [
        'Menunggu Picking',
        'Picking',
        'Packing',
        'Siap Kirim',
        'Dalam Pengiriman',
        'Terkirim',
        'Gagal / Retur',
    ];

    public const CONDITIONS = [
        'Baik',
        'Rusak Sebagian',
        'Cacat Kemasan',
    ];

    public const TRANSACTION_STATUSES = [
        'pending',
        'diproses',
        'selesai',
        'dibatalkan',
    ];

    protected $fillable = [
        'transaction_code',
        'user_id',
        'item_id',
        'supplier_id',
        'jenis',
        'jumlah',
        'keterangan',
        'kondisi_barang',
        'status_transaksi',
        'picked_by',
        'picked_at',
        'packed_by',
        'packed_at',
        'delivery_personnel_name',
        'delivery_company',
        'delivery_contact',
        'staff_logistic_id',
        'delivery_date',
        'shipment_reference',
        'destination',
        'delivery_status',
        'delivery_notes',
        'proof_of_delivery',
    ];

    protected function casts(): array
    {
        return [
            'picked_at' => 'datetime',
            'packed_at' => 'datetime',
            'delivery_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // Enforce immutability of transaction_code after creation
        static::updating(function (Transaction $transaction) {
            if ($transaction->isDirty('transaction_code') && $transaction->getOriginal('transaction_code') !== null) {
                $transaction->transaction_code = $transaction->getOriginal('transaction_code');
            }
        });
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function staffLogistic()
    {
        return $this->belongsTo(User::class, 'staff_logistic_id');
    }

    public function picker()
    {
        return $this->belongsTo(User::class, 'picked_by');
    }

    public function packer()
    {
        return $this->belongsTo(User::class, 'packed_by');
    }

    public function deliveryHistories()
    {
        return $this->hasMany(DeliveryHistory::class, 'transaction_id')->latest();
    }

    public function history()
    {
        return $this->hasOne(TransactionHistory::class, 'transaction_id');
    }
}
