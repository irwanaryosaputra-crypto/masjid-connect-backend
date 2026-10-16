<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TransactionCategory;
use Illuminate\Http\Request;

class TransactionCategoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data transaksi masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data kategori transaksi masjid'
            ], 403);
        }

        // Admin hanya melihat kategori milik masjidnya sendiri
        $categories = TransactionCategory::where('mosque_id', $user->mosque_id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data kategori transaksi berhasil diambil',
            'data' => $categories
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        // Hanya Admin Masjid yang dapat membuat kategori
        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat menambahkan kategori transaksi'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:income,expense',
        ]);

        // mosque_id selalu mengikuti akun Admin
        $category = TransactionCategory::create([
            'mosque_id' => $user->mosque_id,
            'name' => $validated['name'],
            'type' => $validated['type'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kategori transaksi berhasil ditambahkan',
            'data' => $category
        ], 201);
    }
}