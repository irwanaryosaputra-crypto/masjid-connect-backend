<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data inventaris masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data inventaris masjid'
            ], 403);
        }

        // Admin hanya melihat inventaris milik masjidnya sendiri
        $inventories = Inventory::where('mosque_id', $user->mosque_id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data inventaris berhasil diambil',
            'data' => $inventories
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        // Hanya Admin Masjid yang dapat menambahkan inventaris
        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat menambahkan inventaris'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'quantity' => 'required|integer|min:0',
            'condition' => 'required|in:baik,rusak_ringan,rusak_berat',
            'location' => 'nullable|string|max:255',
            'purchase_date' => 'nullable|date',
            'purchase_price' => 'nullable|numeric|min:0',
            'image' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        // mosque_id selalu berasal dari akun Admin
        $inventory = Inventory::create([
            'mosque_id' => $user->mosque_id,
            'name' => $validated['name'],
            'category' => $validated['category'],
            'quantity' => $validated['quantity'],
            'condition' => $validated['condition'],
            'location' => $validated['location'] ?? null,
            'purchase_date' => $validated['purchase_date'] ?? null,
            'purchase_price' => $validated['purchase_price'] ?? null,
            'image' => $validated['image'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Inventaris berhasil ditambahkan',
            'data' => $inventory
        ], 201);
    }
}