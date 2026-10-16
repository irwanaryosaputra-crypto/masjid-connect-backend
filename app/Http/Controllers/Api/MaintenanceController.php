<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Maintenance;
use App\Models\Inventory;
use Illuminate\Http\Request;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data maintenance masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data maintenance masjid'
            ], 403);
        }

        // Admin hanya melihat maintenance dari inventaris masjidnya sendiri
        $maintenances = Maintenance::with('inventory')
            ->whereHas('inventory', function ($query) use ($user) {
                $query->where('mosque_id', $user->mosque_id);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data maintenance berhasil diambil',
            'data' => $maintenances
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        // Hanya Admin Masjid yang dapat membuat laporan maintenance
        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat menambahkan laporan maintenance'
            ], 403);
        }

        $validated = $request->validate([
            'inventory_id' => 'required|exists:inventories,id',
            'problem' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|string|max:255',
            'cost' => 'nullable|numeric|min:0',
            'technician' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:50',
        ]);

        // Pastikan inventaris milik masjid Admin yang sedang login
        $inventory = Inventory::where('id', $validated['inventory_id'])
            ->where('mosque_id', $user->mosque_id)
            ->first();

        if (!$inventory) {
            return response()->json([
                'success' => false,
                'message' => 'Inventaris tidak ditemukan atau bukan milik masjid Anda'
            ], 404);
        }

        $maintenance = Maintenance::create([
            'inventory_id' => $inventory->id,
            'reported_by' => $user->id,
            'problem' => $validated['problem'],
            'description' => $validated['description'] ?? null,
            'image' => $validated['image'] ?? null,
            'cost' => $validated['cost'] ?? 0,
            'technician' => $validated['technician'] ?? null,
            'status' => $validated['status'] ?? 'reported',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Laporan maintenance berhasil ditambahkan',
            'data' => $maintenance
        ], 201);
    }
}