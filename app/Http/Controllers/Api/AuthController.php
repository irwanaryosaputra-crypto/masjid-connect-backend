<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Mosque;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            // Data masjid
            'mosque_name' => 'required|string|max:255',
            'address' => 'required|string',
            'city' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'mosque_email' => 'nullable|email|max:255',
            'logo' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',

            // Data admin
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $addressQuery = $validated['address'] . ', ' . $validated['city'];

        $geoResponse = Http::withHeaders([
            'User-Agent' => 'MasjidConnect/1.0',
        ])->timeout(10)->get('https://nominatim.openstreetmap.org/search', [
            'q' => $addressQuery,
            'format' => 'json',
            'limit' => 1,
            'countrycodes' => 'id',
            'addressdetails' => 1,
        ]);

        if (!$geoResponse->successful() || empty($geoResponse->json())) {
            return response()->json([
                'success' => false,
                'message' => 'Alamat masjid tidak ditemukan. Silakan periksa kembali alamat dan kota.'
            ], 422);
        }

        $location = $geoResponse->json()[0];

        $latitude = $location['lat'];
        $longitude = $location['lon'];

        $province = strtolower(
    $location['address']['state'] ?? ''
);

$timezone = match (true) {

    // WIB
    str_contains($province, 'sumatera'),
    str_contains($province, 'jawa'),
    str_contains($province, 'banten'),
    str_contains($province, 'jakarta'),
    str_contains($province, 'yogyakarta'),
    str_contains($province, 'kalimantan barat'),
    str_contains($province, 'kalimantan tengah')
        => 'Asia/Jakarta',

    // WITA
    str_contains($province, 'bali'),
    str_contains($province, 'nusa tenggara'),
    str_contains($province, 'sulawesi'),
    str_contains($province, 'kalimantan timur'),
    str_contains($province, 'kalimantan selatan'),
    str_contains($province, 'kalimantan utara')
        => 'Asia/Makassar',

    // WIT
    str_contains($province, 'maluku'),
    str_contains($province, 'papua')
        => 'Asia/Jayapura',

    // Jika wilayah tidak dikenali
    default => 'Asia/Jakarta',
};

        $result = DB::transaction(function () use ($validated, $latitude, $longitude, $timezone) {

            // Membuat data masjid
            $mosque = Mosque::create([
                'name' => $validated['mosque_name'],
                'address' => $validated['address'],
                'city' => $validated['city'],
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['mosque_email'] ?? null,
                'logo' => $validated['logo'] ?? null,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'timezone' => $timezone,
            ]);

            // Membuat akun Admin
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'mosque_id' => $mosque->id,
                'role' => 'admin',
            ]);

            return [
                'mosque' => $mosque,
                'user' => $user,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Masjid dan akun Admin berhasil didaftarkan',
            'data' => [
                'mosque' => [
                    'id' => $result['mosque']->id,
                    'name' => $result['mosque']->name,
                    'address' => $result['mosque']->address,
                    'city' => $result['mosque']->city,
                ],
                'admin' => [
                    'id' => $result['user']->id,
                    'name' => $result['user']->name,
                    'email' => $result['user']->email,
                    'mosque_id' => $result['user']->mosque_id,
                    'role' => $result['user']->role,
                ],
            ]
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah'
            ], 401);
        }

        $token = $user->createToken('masjid-connect-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'mosque_id' => $user->mosque_id,
                'role' => $user->role,
            ],
            'token' => $token
        ]);
    }
}