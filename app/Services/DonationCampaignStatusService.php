<?php

namespace App\Services;

use App\Models\Donation;
use App\Models\DonationCampaign;

class DonationCampaignStatusService
{
    public function sync(int $campaignId): void
    {
        $campaign = DonationCampaign::find($campaignId);

        if (!$campaign) {
            return;
        }

        $totalTerkumpul = Donation::where('campaign_id', $campaignId)
            ->where('status', 'verified')
            ->sum('amount');

        $target = (float) $campaign->target_amount;

        if ($target > 0 && $totalTerkumpul >= $target) {
            $campaign->update([
                'status' => 'completed'
            ]);
        } elseif ($campaign->status === 'completed') {
            $campaign->update([
                'status' => 'active'
            ]);
        }
    }
}
