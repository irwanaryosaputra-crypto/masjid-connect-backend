<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Controller;
use App\Models\Mosque;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
            'phone' => 'nullable|string|max:50',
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

    // Mengambil seluruh pengaturan masjid milik Admin
    public function paymentSettings(Request $request)
    {
        $user = $request->user();

        if (!$user || $user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat mengakses pengaturan.'
            ], 403);
        }

        $mosque = Mosque::find($user->mosque_id);

        if (!$mosque) {
            return response()->json([
                'success' => false,
                'message' => 'Data masjid tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan masjid berhasil diambil.',
            'data' => [
                'id' => $mosque->id,
                'name' => $mosque->name,
                'address' => $mosque->address,
                'city' => $mosque->city,
                'phone' => $mosque->phone,
                'email' => $mosque->email,
                'logo' => $mosque->logo,
                'logo_url' => $mosque->logo
                    ? asset('storage/' . $mosque->logo)
                    : null,
                'latitude' => $mosque->latitude,
                'longitude' => $mosque->longitude,
                'timezone' => $mosque->timezone,

                'qris_image' => $mosque->qris_image,
                'qris_image_url' => $mosque->qris_image
                    ? asset('storage/' . $mosque->qris_image)
                    : null,

                'bank_name' => $mosque->bank_name,
                'bank_account_number' => $mosque->bank_account_number,
                'bank_account_name' => $mosque->bank_account_name,
            ]
        ]);
    }

    // Memperbarui seluruh pengaturan masjid milik Admin
    public function updatePaymentSettings(Request $request)
    {
        $user = $request->user();

        if (!$user || $user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat mengubah pengaturan.'
            ], 403);
        }

        $mosque = Mosque::find($user->mosque_id);

        if (!$mosque) {
            return response()->json([
                'success' => false,
                'message' => 'Data masjid tidak ditemukan.'
            ], 404);
        }

        $validated = $request->validate([
            // Identitas masjid
            'name' => 'sometimes|required|string|max:255',
            'address' => 'sometimes|required|string',
            'city' => 'sometimes|nullable|string|max:100',
            'phone' => 'sometimes|nullable|string|max:50',
            'email' => 'sometimes|nullable|email|max:255',

            // Lokasi
            'latitude' => 'sometimes|nullable|numeric|between:-90,90',
            'longitude' => 'sometimes|nullable|numeric|between:-180,180',
            'timezone' => 'sometimes|nullable|string|max:50',

            // Rekening
            'bank_name' => 'sometimes|nullable|string|max:100',
            'bank_account_number' => 'sometimes|nullable|string|max:50',
            'bank_account_name' => 'sometimes|nullable|string|max:255',

            // File
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'qris_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // Simpan identitas dan lokasi
        $fields = [
            'name',
            'address',
            'city',
            'phone',
            'email',
            'latitude',
            'longitude',
            'timezone',
            'bank_name',
            'bank_account_number',
            'bank_account_name',
        ];

        foreach ($fields as $field) {
            if (array_key_exists($field, $validated)) {
                $mosque->{$field} = $validated[$field];
            }
        }

        // Upload logo baru
        if ($request->hasFile('logo')) {
            $newLogo = $request->file('logo')
                ->store('mosque-logos', 'public');

            if ($mosque->logo) {
                Storage::disk('public')->delete($mosque->logo);
            }

            $mosque->logo = $newLogo;
        }

        // Upload QRIS baru
        if ($request->hasFile('qris_image')) {
            $newQris = $request->file('qris_image')
                ->store('mosque-qris', 'public');

            if ($mosque->qris_image) {
                Storage::disk('public')->delete($mosque->qris_image);
            }

            $mosque->qris_image = $newQris;
        }

        $mosque->save();

        return response()->json([
            'success' => true,
            'message' => 'Seluruh pengaturan masjid berhasil diperbarui.',
            'data' => [
                'id' => $mosque->id,
                'name' => $mosque->name,
                'address' => $mosque->address,
                'city' => $mosque->city,
                'phone' => $mosque->phone,
                'email' => $mosque->email,
                'logo' => $mosque->logo,
                'logo_url' => $mosque->logo
                    ? asset('storage/' . $mosque->logo)
                    : null,
                'latitude' => $mosque->latitude,
                'longitude' => $mosque->longitude,
                'timezone' => $mosque->timezone,
                'qris_image' => $mosque->qris_image,
                'qris_image_url' => $mosque->qris_image
                    ? asset('storage/' . $mosque->qris_image)
                    : null,
                'bank_name' => $mosque->bank_name,
                'bank_account_number' => $mosque->bank_account_number,
                'bank_account_name' => $mosque->bank_account_name,
            ]
        ]);
    }

    // Mengambil seluruh data masjid khusus Super Admin
    public function superAdminIndex()
    {
        $mosques = Mosque::with('users')->get();

        return response()->json([
            'success' => true,
            'message' => 'Data masjid berhasil diambil.',
            'data' => $mosques
        ]);
    }

    // Mendaftarkan masjid sekaligus membuat akun Admin
    public function superAdminStore(Request $request)
    {
        $validated = $request->validate([
            // Identitas masjid
            'name' => 'required|string|max:255',
            'address' => 'required|string',
            'city' => 'required|string|max:100',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',

            // Lokasi masjid
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'timezone' => 'required|in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura',

            // Akun Admin
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email|max:255|unique:users,email',
            'admin_password' => 'required|string|min:8',
        ]);

        $result = DB::transaction(function () use ($validated) {

            $mosque = Mosque::create([
                'name' => $validated['name'],
                'address' => $validated['address'],
                'city' => $validated['city'],
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'timezone' => $validated['timezone'],
            ]);

            $admin = User::create([
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => $validated['admin_password'],
                'mosque_id' => $mosque->id,
                'role' => 'admin',
            ]);

            return [
                'mosque' => $mosque,
                'admin' => $admin,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Masjid dan akun Admin berhasil didaftarkan.',
            'data' => [
                'mosque' => $result['mosque'],
                'admin' => $result['admin'],
            ]
        ], 201);
    }

}
