<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mosque;
use Illuminate\Http\Request;

class MosqueController extends Controller
{
    // Mengambil semua data masjid
    public function index()
    {
        $mosques = Mosque::all();

        return response()->json([
            'success' => true,
            'message' => 'Data masjid berhasil diambil',
            'data' => $mosques
        ]);
    }

    // Mendaftarkan masjid baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string',
            'city' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'logo' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $mosque = Mosque::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Masjid berhasil didaftarkan',
            'data' => $mosque
        ], 201);
    }
}