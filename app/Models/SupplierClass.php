<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierClass extends Model
{
    protected $fillable = ['name', 'description', 'badge_color'];

    public function suppliers()
    {
        return $this->hasMany(Supplier::class, 'supplier_class_id');
    }
}

