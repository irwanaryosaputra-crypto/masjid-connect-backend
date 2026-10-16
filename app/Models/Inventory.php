<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $table = 'inventories';

    protected $fillable = [
        'mosque_id',
        'name',
        'category',
        'quantity',
        'condition',
        'location',
        'purchase_date',
        'purchase_price',
        'image',
        'description',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'purchase_date' => 'date',
        'purchase_price' => 'decimal:2',
    ];

    public function mosque()
    {
        return $this->belongsTo(Mosque::class);
    }

    public function maintenance()
    {
        return $this->hasMany(Maintenance::class, 'inventory_id');
    }
}