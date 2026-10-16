<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrayerSchedule extends Model
{
    protected $table = 'prayer_schedules';

    protected $fillable = [
        'mosque_id',
        'date',
        'imsak',
        'fajr',
        'sunrise',
        'dhuhr',
        'asr',
        'maghrib',
        'isha',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function mosque()
    {
        return $this->belongsTo(Mosque::class);
    }
}