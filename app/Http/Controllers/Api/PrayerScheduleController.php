<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PrayerSchedule;
use Illuminate\Http\Request;
use App\Models\Mosque;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class PrayerScheduleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data operasional masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data jadwal salat masjid'
            ], 403);
        }

        // Admin hanya melihat jadwal milik masjidnya sendiri
        $schedules = PrayerSchedule::where('mosque_id', $user->mosque_id)
            ->orderBy('date', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data jadwal salat berhasil diambil',
            'data' => $schedules
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        // Hanya Admin Masjid yang dapat menambahkan jadwal
        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat menambahkan jadwal salat'
            ], 403);
        }

        $validated = $request->validate([
            'date' => 'required|date',
            'imsak' => 'required',
            'fajr' => 'required',
            'sunrise' => 'required',
            'dhuhr' => 'required',
            'asr' => 'required',
            'maghrib' => 'required',
            'isha' => 'required',
        ]);

        // mosque_id selalu berasal dari akun Admin
        $schedule = PrayerSchedule::create([
            'mosque_id' => $user->mosque_id,
            'date' => $validated['date'],
            'imsak' => $validated['imsak'],
            'fajr' => $validated['fajr'],
            'sunrise' => $validated['sunrise'],
            'dhuhr' => $validated['dhuhr'],
            'asr' => $validated['asr'],
            'maghrib' => $validated['maghrib'],
            'isha' => $validated['isha'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Jadwal salat berhasil ditambahkan',
            'data' => $schedule
        ], 201);
    }

    public function generateToday(Request $request)
{
    $user = $request->user();

    // Hanya Admin Masjid
    if ($user->role !== 'admin') {
        return response()->json([
            'success' => false,
            'message' => 'Hanya Admin Masjid yang dapat membuat jadwal salat'
        ], 403);
    }

    // Ambil data masjid dari akun admin
    $mosque = Mosque::find($user->mosque_id);

    if (!$mosque) {
        return response()->json([
            'success' => false,
            'message' => 'Data masjid tidak ditemukan'
        ], 404);
    }

    // Pastikan koordinat tersedia
    if (!$mosque->latitude || !$mosque->longitude) {
        return response()->json([
            'success' => false,
            'message' => 'Koordinat latitude dan longitude masjid belum tersedia'
        ], 422);
    }

    // Ambil timezone masjid
    $timezone = $mosque->timezone ?? 'Asia/Jakarta';

    // Nama timezone untuk ditampilkan
    $timezoneLabel = match ($timezone) {
        'Asia/Jakarta' => 'WIB',
        'Asia/Makassar' => 'WITA',
        'Asia/Jayapura' => 'WIT',
        default => 'WIB',
    };

    // Tentukan tanggal berdasarkan waktu lokal masjid
    $localDate = Carbon::now($timezone)->toDateString();

    // Ambil jadwal dari API AlAdhan sesuai tanggal lokal
    $response = Http::timeout(15)->get(
        "https://api.aladhan.com/v1/timings/{$localDate}",
        [
            'latitude' => $mosque->latitude,
            'longitude' => $mosque->longitude,
            'method' => 20,
        ]
    );

    if (!$response->successful()) {
        return response()->json([
            'success' => false,
            'message' => 'Gagal mengambil jadwal salat dari API'
        ], 502);
    }

    $result = $response->json();

    if (!isset($result['data']['timings'])) {
        return response()->json([
            'success' => false,
            'message' => 'Data jadwal salat tidak tersedia'
        ], 502);
    }

    $timings = $result['data']['timings'];

    // Simpan atau perbarui jadwal
    $schedule = PrayerSchedule::updateOrCreate(
        [
            'mosque_id' => $mosque->id,
            'date' => $localDate,
        ],
        [
            'imsak' => $timings['Imsak'],
            'fajr' => $timings['Fajr'],
            'sunrise' => $timings['Sunrise'],
            'dhuhr' => $timings['Dhuhr'],
            'asr' => $timings['Asr'],
            'maghrib' => $timings['Maghrib'],
            'isha' => $timings['Isha'],
        ]
    );

    return response()->json([
        'success' => true,
        'message' => 'Jadwal salat hari ini berhasil diperbarui',
        'data' => [
            'date' => $localDate,
            'timezone' => $timezoneLabel,
            'imsak' => $schedule->imsak,
            'fajr' => $schedule->fajr,
            'sunrise' => $schedule->sunrise,
            'dhuhr' => $schedule->dhuhr,
            'asr' => $schedule->asr,
            'maghrib' => $schedule->maghrib,
            'isha' => $schedule->isha,
            'ihtiyat' => $schedule->ihtiyat ?? [],
            'iqamah_delay' => $schedule->iqamah_delay ?? [],
            'buzzer_settings' => $schedule->buzzer_settings ?? [],
        ]
    ]);
}
public function today(Request $request)
{
    $user = $request->user();

    // Super Admin tidak boleh melihat data operasional masjid
    if ($user->role === 'super_admin') {
        return response()->json([
            'success' => false,
            'message' => 'Super Admin tidak memiliki akses ke jadwal salat masjid'
        ], 403);
    }

    // Ambil data masjid milik Admin
    $mosque = Mosque::find($user->mosque_id);

    if (!$mosque) {
        return response()->json([
            'success' => false,
            'message' => 'Data masjid tidak ditemukan'
        ], 404);
    }

    // Gunakan timezone masing-masing masjid
    $timezone = $mosque->timezone ?? 'Asia/Jakarta';
    $timezoneLabel = match ($timezone) {
    'Asia/Jakarta' => 'WIB',
    'Asia/Makassar' => 'WITA',
    'Asia/Jayapura' => 'WIT',
    default => 'WIB',
};

    // Tentukan tanggal berdasarkan waktu lokal masjid
    $today = Carbon::now($timezone)->toDateString();

    // Ambil jadwal hari ini milik masjid tersebut
    $schedule = PrayerSchedule::where('mosque_id', $mosque->id)
        ->whereDate('date', $today)
        ->first();

    if (!$schedule) {
        return response()->json([
            'success' => false,
            'message' => 'Jadwal salat hari ini belum tersedia'
        ], 404);
    }

    return response()->json([
        'success' => true,
        'message' => 'Jadwal salat hari ini berhasil diambil',
        'data' => [
            'date' => $schedule->date->format('Y-m-d'),
            'timezone' => $timezoneLabel,
            'imsak' => $schedule->imsak,
            'fajr' => $schedule->fajr,
            'sunrise' => $schedule->sunrise,
            'dhuhr' => $schedule->dhuhr,
            'asr' => $schedule->asr,
            'maghrib' => $schedule->maghrib,
            'isha' => $schedule->isha,
            'ihtiyat' => $schedule->ihtiyat ?? [],
            'iqamah_delay' => $schedule->iqamah_delay ?? [],
            'buzzer_settings' => $schedule->buzzer_settings ?? [],
            'friday_khutbah_mode' => (bool) $schedule->friday_khutbah_mode,
            'friday_khatib' => $mosque->friday_khatib,
            'friday_imam' => $mosque->friday_imam,
            'friday_auto_mode' => (bool) $mosque->friday_auto_mode,
        ]
    ]);
}


public function saveSettings(Request $request)
{
    $user = $request->user();

    if ($user->role !== 'admin') {
        return response()->json([
            'success' => false,
            'message' => 'Hanya Admin Masjid yang dapat mengubah pengaturan jadwal salat'
        ], 403);
    }

    $validated = $request->validate([
        'ihtiyat' => 'required|array',
        'ihtiyat.*' => 'required|integer|min:-30|max:30',

        'iqamah_delay' => 'required|array',
        'iqamah_delay.*' => 'required|integer|min:0|max:120',

        'buzzer_settings' => 'required|array',
        'buzzer_settings.*' => 'required|string|max:50',
    ]);

    $mosque = Mosque::find($user->mosque_id);

    if (!$mosque) {
        return response()->json([
            'success' => false,
            'message' => 'Data masjid tidak ditemukan'
        ], 404);
    }

    $timezone = $mosque->timezone ?? 'Asia/Jakarta';
    $today = Carbon::now($timezone)->toDateString();

    $schedule = PrayerSchedule::where('mosque_id', $mosque->id)
        ->whereDate('date', $today)
        ->first();

    if (!$schedule) {
        return response()->json([
            'success' => false,
            'message' => 'Jadwal salat hari ini belum tersedia. Silakan sinkronisasi terlebih dahulu.'
        ], 404);
    }

    $schedule->update([
        'ihtiyat' => $validated['ihtiyat'],
        'iqamah_delay' => $validated['iqamah_delay'],
        'buzzer_settings' => $validated['buzzer_settings'],
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Pengaturan jadwal salat berhasil disimpan',
        'data' => $schedule
    ]);
}

public function saveFridaySettings(Request $request)
{
    $user = $request->user();

    if ($user->role !== 'admin') {
        return response()->json([
            'success' => false,
            'message' => 'Hanya Admin Masjid yang dapat mengubah pengaturan Salat Jumat'
        ], 403);
    }

    $validated = $request->validate([
        'friday_khatib' => 'nullable|string|max:255',
        'friday_imam' => 'nullable|string|max:255',
        'friday_auto_mode' => 'required|boolean',
    ]);

    $mosque = Mosque::find($user->mosque_id);

    if (!$mosque) {
        return response()->json([
            'success' => false,
            'message' => 'Data masjid tidak ditemukan'
        ], 404);
    }

    $mosque->update($validated);

    return response()->json([
        'success' => true,
        'message' => 'Pengaturan khusus Salat Jumat berhasil disimpan',
        'data' => [
            'friday_khatib' => $mosque->friday_khatib,
            'friday_imam' => $mosque->friday_imam,
            'friday_auto_mode' => $mosque->friday_auto_mode,
        ]
    ]);
}

}