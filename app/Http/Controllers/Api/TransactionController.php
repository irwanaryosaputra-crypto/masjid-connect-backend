<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data transaksi masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data transaksi masjid'
            ], 403);
        }

        // Admin hanya melihat transaksi milik masjidnya sendiri
        $transactions = Transaction::with(['category', 'mosque', 'user'])
            ->where('mosque_id', $user->mosque_id)
            ->orderBy('transaction_date', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data transaksi berhasil diambil',
            'data' => $transactions
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        // Hanya Admin Masjid yang dapat menambahkan transaksi
        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat menambahkan transaksi'
            ], 403);
        }

        $validated = $request->validate([
            'category_id' => 'required|exists:transaction_categories,id',
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string',
            'transaction_date' => 'required|date',
            'proof' => 'nullable|string|max:255',
        ]);

        // mosque_id selalu berasal dari akun Admin
        $mosqueId = $user->mosque_id;

        // Pastikan kategori berasal dari masjid yang sama
        $category = TransactionCategory::where('id', $validated['category_id'])
            ->where('mosque_id', $mosqueId)
            ->first();

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori transaksi tidak ditemukan atau bukan milik masjid Anda'
            ], 404);
        }

        // Pastikan jenis transaksi sesuai dengan kategori
        if ($category->type !== $validated['type']) {
            return response()->json([
                'success' => false,
                'message' => 'Jenis transaksi tidak sesuai dengan kategori'
            ], 422);
        }

        $transaction = Transaction::create([
            'mosque_id' => $mosqueId,
            'category_id' => $category->id,
            'user_id' => $user->id,
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'description' => $validated['description'] ?? null,
            'transaction_date' => $validated['transaction_date'],
            'proof' => $validated['proof'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil ditambahkan',
            'data' => $transaction
        ], 201);
    }

    public function update(Request $request, $id)
{
    $user = $request->user();

    if ($user->role !== 'admin') {
        return response()->json([
            'success' => false,
            'message' => 'Hanya Admin Masjid yang dapat mengubah transaksi'
        ], 403);
    }

    // Cari transaksi yang hanya dimiliki masjid admin
    $transaction = Transaction::where('id', $id)
        ->where('mosque_id', $user->mosque_id)
        ->first();

    if (!$transaction) {
        return response()->json([
            'success' => false,
            'message' => 'Transaksi tidak ditemukan'
        ], 404);
    }

    $validated = $request->validate([
        'category_id' => 'required|exists:transaction_categories,id',
        'type' => 'required|in:income,expense',
        'amount' => 'required|numeric|min:1',
        'description' => 'nullable|string',
        'transaction_date' => 'required|date',
        'proof' => 'nullable|string|max:255',
    ]);

    // Pastikan kategori milik masjid yang sama
    $category = TransactionCategory::where('id', $validated['category_id'])
        ->where('mosque_id', $user->mosque_id)
        ->first();

    if (!$category) {
        return response()->json([
            'success' => false,
            'message' => 'Kategori bukan milik masjid Anda'
        ], 404);
    }

    if ($category->type !== $validated['type']) {
        return response()->json([
            'success' => false,
            'message' => 'Jenis transaksi tidak sesuai dengan kategori'
        ], 422);
    }

    $transaction->update([
        'category_id' => $category->id,
        'type' => $validated['type'],
        'amount' => $validated['amount'],
        'description' => $validated['description'] ?? null,
        'transaction_date' => $validated['transaction_date'],
        'proof' => $validated['proof'] ?? null,
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Transaksi berhasil diperbarui',
        'data' => $transaction->load(['category', 'mosque', 'user'])
    ]);
}

public function destroy(Request $request, $id)
{
    $user = $request->user();

    if ($user->role !== 'admin') {
        return response()->json([
            'success' => false,
            'message' => 'Hanya Admin Masjid yang dapat menghapus transaksi'
        ], 403);
    }

    // Pastikan transaksi milik masjid admin
    $transaction = Transaction::where('id', $id)
        ->where('mosque_id', $user->mosque_id)
        ->first();

    if (!$transaction) {
        return response()->json([
            'success' => false,
            'message' => 'Transaksi tidak ditemukan'
        ], 404);
    }

    $transaction->delete();

    return response()->json([
        'success' => true,
        'message' => 'Transaksi berhasil dihapus'
    ]);
}

}