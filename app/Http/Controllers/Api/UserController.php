<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data user masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data user masjid'
            ], 403);
        }

        // Admin hanya melihat user dari masjidnya sendiri
        $users = User::where('mosque_id', $user->mosque_id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data users berhasil diambil',
            'data' => $users
        ]);
    }
}