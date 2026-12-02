<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    public const CLASSIFICATIONS = [
        'Prioritas',
        'Reguler',
        'Lokal',
        'Internasional',
        'Cadangan',
    ];

    protected $fillable = [
        'kode_supplier',
        'nama_supplier',
        'klasifikasi',
        'supplier_class_id',
        'kontak_person',
        'telepon',
        'email',
        'alamat',
        'status',
    ];

    public function supplierClass()
    {
        return $this->belongsTo(SupplierClass::class, 'supplier_class_id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'supplier_id');
    }

    public function items()
    {
        return $this->hasMany(Item::class, 'supplier_id');
    }

    public function getClassNameAttribute(): string
    {
        return $this->supplierClass->name ?? $this->klasifikasi ?? 'Reguler';
    }
}
