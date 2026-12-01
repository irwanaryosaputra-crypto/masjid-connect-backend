<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data kegiatan masjid'
            ], 403);
        }

        $activities = Activity::where('mosque_id', $user->mosque_id)
            ->orderBy('activity_date', 'desc')
            ->orderBy('start_time', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data kegiatan berhasil diambil',
            'data' => $activities
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat menambahkan kegiatan'
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'speaker' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'activity_date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'nullable',
            'image' => 'nullable|string|max:255',
            'status' => 'nullable|in:scheduled,ongoing,completed,cancelled',
            'is_displayed_on_tv' => 'nullable|boolean',
        ]);

        $activity = Activity::create([
            'mosque_id' => $user->mosque_id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'speaker' => $validated['speaker'] ?? null,
            'location' => $validated['location'] ?? null,
            'activity_date' => $validated['activity_date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'] ?? null,
            'image' => $validated['image'] ?? null,
            'status' => $validated['status'] ?? 'scheduled',
            'is_displayed_on_tv' => $validated['is_displayed_on_tv'] ?? false,
            'created_by' => $user->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kegiatan berhasil ditambahkan',
            'data' => $activity
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();

        $activity = Activity::where('mosque_id', $user->mosque_id)
            ->find($id);

        if (!$activity) {
            return response()->json([
                'success' => false,
                'message' => 'Kegiatan tidak ditemukan atau bukan milik masjid Anda'
            ], 404);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'speaker' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'activity_date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'nullable',
            'image' => 'nullable|string|max:255',
            'status' => 'nullable|in:scheduled,ongoing,completed,cancelled',
            'is_displayed_on_tv' => 'nullable|boolean',
        ]);

        $activity->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kegiatan berhasil diperbarui',
            'data' => $activity->fresh()
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        $activity = Activity::where('mosque_id', $user->mosque_id)
            ->find($id);

        if (!$activity) {
            return response()->json([
                'success' => false,
                'message' => 'Kegiatan tidak ditemukan atau bukan milik masjid Anda'
            ], 404);
        }

        $activity->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kegiatan berhasil dihapus'
        ]);
    }
}
