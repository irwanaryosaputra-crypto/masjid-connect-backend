<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DisplayContent;
use Illuminate\Http\Request;

class DisplayContentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data operasional masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data display content masjid'
            ], 403);
        }

        // Admin hanya melihat data milik masjidnya sendiri
        $contents = DisplayContent::where('mosque_id', $user->mosque_id)
            ->orderBy('order_number')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data display content berhasil diambil',
            'data' => $contents
        ]);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data operasional masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data display content masjid'
            ], 403);
        }

        // Admin hanya dapat melihat data milik masjidnya sendiri
        $displayContent = DisplayContent::where('id', $id)
            ->where('mosque_id', $user->mosque_id)
            ->first();

        if (!$displayContent) {
            return response()->json([
                'success' => false,
                'message' => 'Display content tidak ditemukan atau bukan milik masjid Anda'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail display content berhasil diambil',
            'data' => $displayContent
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        // Seharusnya sudah dibatasi RoleMiddleware,
        // tetapi tetap diberi pengamanan di controller.
        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat menambahkan display content'
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content_type' => 'required|in:announcement,activity,donation,poster,running_text,video',
            'content' => 'nullable|string',
            'image' => 'nullable|string|max:255',
            'media_source' => 'nullable|in:local,youtube_live',
            'media_url' => 'nullable|url|max:500',
            'local_file' => 'nullable|string|max:255',
            'duration' => 'nullable|integer|min:1',
            'order_number' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        // mosque_id SELALU diambil dari akun admin.
        // Admin tidak boleh menentukan mosque_id sendiri.
        $mosqueId = $user->mosque_id;

        $displayContent = DisplayContent::create([
            'mosque_id' => $mosqueId,
            'title' => $validated['title'],
            'content_type' => $validated['content_type'],
            'content' => $validated['content'] ?? null,
            'image' => $validated['image'] ?? null,
            'media_source' => $validated['media_source'] ?? null,
            'media_url' => $validated['media_url'] ?? null,
            'local_file' => $validated['local_file'] ?? null,
            'duration' => $validated['duration'] ?? 10,
            'order_number' => $validated['order_number'] ?? 0,
            'is_active' => $validated['is_active'] ?? true,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'created_by' => $user->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Display content berhasil ditambahkan',
            'data' => $displayContent
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();

        // Admin hanya dapat mengubah display content
        // milik masjidnya sendiri.
        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat mengubah display content'
            ], 403);
        }

        $displayContent = DisplayContent::where('id', $id)
            ->where('mosque_id', $user->mosque_id)
            ->first();

        if (!$displayContent) {
            return response()->json([
                'success' => false,
                'message' => 'Display content tidak ditemukan atau bukan milik masjid Anda'
            ], 404);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'content_type' => 'sometimes|required|in:announcement,activity,donation,poster,running_text,video',
            'content' => 'nullable|string',
            'image' => 'nullable|string|max:255',
            'media_source' => 'nullable|in:local,youtube_live',
            'media_url' => 'nullable|url|max:500',
            'local_file' => 'nullable|string|max:255',
            'duration' => 'nullable|integer|min:1',
            'order_number' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $displayContent->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Display content berhasil diperbarui',
            'data' => $displayContent
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        // Admin hanya dapat menghapus display content
        // milik masjidnya sendiri.
        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat menghapus display content'
            ], 403);
        }

        $displayContent = DisplayContent::where('id', $id)
            ->where('mosque_id', $user->mosque_id)
            ->first();

        if (!$displayContent) {
            return response()->json([
                'success' => false,
                'message' => 'Display content tidak ditemukan atau bukan milik masjid Anda'
            ], 404);
        }

        $displayContent->delete();

        return response()->json([
            'success' => true,
            'message' => 'Display content berhasil dihapus'
        ]);
    }
}