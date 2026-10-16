<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DonationCampaign;
use Illuminate\Http\Request;

class DonationCampaignController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data operasional masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data campaign donasi masjid'
            ], 403);
        }

        // Admin hanya melihat campaign milik masjidnya sendiri
        $campaigns = DonationCampaign::where('mosque_id', $user->mosque_id)
            ->orderBy('start_date', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data campaign donasi berhasil diambil',
            'data' => $campaigns
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        // Hanya Admin Masjid yang dapat membuat campaign
        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat menambahkan campaign donasi'
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'target_amount' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'image' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,completed,cancelled',
        ]);

        // mosque_id selalu berasal dari akun Admin
        $campaign = DonationCampaign::create([
            'mosque_id' => $user->mosque_id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'target_amount' => $validated['target_amount'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'image' => $validated['image'] ?? null,
            'status' => $validated['status'] ?? 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Campaign donasi berhasil ditambahkan',
            'data' => $campaign
        ], 201);
    }
}