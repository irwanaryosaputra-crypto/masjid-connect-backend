<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data operasional masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data pengumuman masjid'
            ], 403);
        }

        // Admin hanya melihat pengumuman milik masjidnya sendiri
        $announcements = Announcement::where('mosque_id', $user->mosque_id)
            ->orderBy('start_date', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data pengumuman berhasil diambil',
            'data' => $announcements
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        // Hanya Admin Masjid yang dapat menambahkan pengumuman
        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat menambahkan pengumuman'
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'image' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'is_published' => 'nullable|boolean',
        ]);

        // mosque_id selalu berasal dari akun Admin
        $announcement = Announcement::create([
            'mosque_id' => $user->mosque_id,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'image' => $validated['image'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'is_published' => $validated['is_published'] ?? true,
            'created_by' => $user->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengumuman berhasil ditambahkan',
            'data' => $announcement
        ], 201);
    }
}