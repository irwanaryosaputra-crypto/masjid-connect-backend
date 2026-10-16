<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionCategory extends Model
{
    protected $table = 'transaction_categories';

    protected $fillable = [
        'mosque_id',
        'name',
        'type',
    ];

    public function mosque()
    {
        return $this->belongsTo(Mosque::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'category_id');
    }
}