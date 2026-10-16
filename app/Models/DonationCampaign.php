<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Mosque;
use App\Models\Donation;

class DonationCampaign extends Model
{
    protected $table = 'donation_campaigns';

    protected $fillable = [
        'mosque_id',
        'title',
        'description',
        'target_amount',
        'start_date',
        'end_date',
        'image',
        'status',
    ];

    protected $casts = [
        'target_amount' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function mosque()
    {
        return $this->belongsTo(Mosque::class);
    }

    public function donations()
    {
        return $this->hasMany(Donation::class, 'campaign_id');
    }
}