<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mosque extends Model
{
    protected $table = 'mosque';

    protected $fillable = [
        'name',
        'address',
        'city',
        'phone',
        'email',
        'logo',
        'latitude',
        'longitude',
        'timezone',
    ];
}