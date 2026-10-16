<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Maintenance extends Model
{
    protected $table = 'maintenance';

    protected $fillable = [
        'inventory_id',
        'reported_by',
        'problem',
        'description',
        'image',
        'cost',
        'technician',
        'status',
    ];

    protected $casts = [
        'cost' => 'decimal:2',
    ];

    public function inventory()
    {
        return $this->belongsTo(Inventory::class, 'inventory_id');
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}