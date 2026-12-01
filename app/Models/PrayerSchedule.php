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
        'ihtiyat',
        'iqamah_delay',
        'buzzer_settings',
        'friday_khutbah_mode',
    ];

    protected $casts = [
        'date' => 'date',
        'ihtiyat' => 'array',
        'iqamah_delay' => 'array',
        'buzzer_settings' => 'array',
    ];

    public function mosque()
    {
        return $this->belongsTo(Mosque::class);
    }
}
