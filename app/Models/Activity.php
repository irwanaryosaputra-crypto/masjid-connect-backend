<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $table = 'activities';

    protected $fillable = [
        'mosque_id',
        'title',
        'category',
        'description',
        'speaker',
        'location',
        'activity_date',
        'start_time',
        'end_time',
        'image',
        'status',
        'is_displayed_on_tv',
        'created_by',
    ];

    protected $casts = [
        'activity_date' => 'date',
        'is_displayed_on_tv' => 'boolean',
    ];

    public function mosque()
    {
        return $this->belongsTo(Mosque::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}