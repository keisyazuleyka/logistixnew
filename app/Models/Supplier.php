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
        'kontak_person',
        'telepon',
        'email',
        'alamat',
        'status',
    ];

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'supplier_id');
    }
}

