<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DisplayContent extends Model
{
    protected $table = 'display_contents';

    protected $fillable = [
    'mosque_id',
    'title',
    'content_type',
    'content',
    'image',
    'media_source',
    'media_url',
    'local_file',
    'duration',
    'order_number',
    'is_active',
    'start_date',
    'end_date',
    'created_by',
    'scroll_speed',
];

    protected $casts = [
        'duration' => 'integer',
        'scroll_speed' => 'integer',
        'order_number' => 'integer',
        'is_active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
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