<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mosque extends Model
{
    protected $table = 'mosque';

    protected $fillable = [
        'name',
        'mosque_registration_number',
        'address',
        'city',
        'district',
        'phone',
        'email',
        'logo',
        'latitude',
        'longitude',
        'timezone',
        'tv_access_token',
        'qris_image',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'friday_khatib',
        'friday_imam',
        'friday_auto_mode',
    ];

    public function users()
{
    return $this->hasMany(\App\Models\User::class, 'mosque_id');
}
}
