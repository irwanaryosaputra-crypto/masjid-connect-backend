<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\DonationCampaign;
use Illuminate\Http\Request;

class DonationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data donasi masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data donasi masjid'
            ], 403);
        }

        // Admin hanya melihat donasi dari campaign milik masjidnya
        $donations = Donation::whereHas('campaign', function ($query) use ($user) {
            $query->where('mosque_id', $user->mosque_id);
        })
        ->orderBy('donated_at', 'desc')
        ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data donasi berhasil diambil',
            'data' => $donations
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        // Hanya Admin Masjid yang dapat menambahkan donasi
        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat menambahkan donasi'
            ], 403);
        }

        $validated = $request->validate([
            'campaign_id' => 'required|exists:donation_campaigns,id',
            'amount' => 'required|numeric|min:1',
            'donor_name' => 'nullable|string|max:255',
            'is_anonymous' => 'nullable|boolean',
            'payment_method' => 'required|string|max:100',
            'proof' => 'nullable|string|max:255',
            'donated_at' => 'nullable|date',
        ]);

        // Pastikan campaign benar-benar milik masjid Admin yang login
        $campaign = DonationCampaign::where('id', $validated['campaign_id'])
            ->where('mosque_id', $user->mosque_id)
            ->first();

        if (!$campaign) {
            return response()->json([
                'success' => false,
                'message' => 'Campaign donasi tidak ditemukan atau bukan milik masjid Anda'
            ], 404);
        }

        $donation = Donation::create([
            'campaign_id' => $campaign->id,
            'amount' => $validated['amount'],
            'donor_name' => $validated['donor_name'] ?? null,
            'is_anonymous' => $validated['is_anonymous'] ?? false,
            'payment_method' => $validated['payment_method'],
            'proof' => $validated['proof'] ?? null,
            'status' => 'pending',
            'donated_at' => $validated['donated_at'] ?? now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Donasi berhasil ditambahkan dan menunggu verifikasi',
            'data' => $donation
        ], 201);
    }
}