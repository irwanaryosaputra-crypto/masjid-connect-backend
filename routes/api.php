<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\MosqueController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\PrayerScheduleController;
use App\Http\Controllers\Api\DonationCampaignController;
use App\Http\Controllers\Api\DonationController;
use App\Http\Controllers\Api\TransactionCategoryController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\MaintenanceController;
use App\Http\Controllers\Api\DisplayContentController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->get('/profile', function (Request $request) {
    return response()->json([
        'success' => true,
        'message' => 'Data profile berhasil diambil',
        'data' => $request->user()
    ]);
});

Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/activities',
    [ActivityController::class, 'index']
);
Route::middleware(['auth:sanctum', 'role:admin'])->post(
    '/activities',
    [ActivityController::class, 'store']
);

Route::middleware(['auth:sanctum', 'role:admin'])->put(
    '/activities/{id}',
    [ActivityController::class, 'update']
);

Route::middleware(['auth:sanctum', 'role:admin'])->delete(
    '/activities/{id}',
    [ActivityController::class, 'destroy']
);

Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/announcements',
    [AnnouncementController::class, 'index']
);
Route::middleware(['auth:sanctum', 'role:admin'])->post(
    '/announcements',
    [AnnouncementController::class, 'store']
);

Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/prayer-schedules',
    [PrayerScheduleController::class, 'index']
);
Route::middleware(['auth:sanctum', 'role:admin'])->post(
    '/prayer-schedules',
    [PrayerScheduleController::class, 'store']
);
Route::middleware(['auth:sanctum', 'role:admin'])->post(
    '/prayer-schedules/generate-today',
    [PrayerScheduleController::class, 'generateToday']
);
Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/prayer-schedules/today',
    [PrayerScheduleController::class, 'today']
);

Route::middleware(['auth:sanctum', 'role:admin'])
    ->post('/prayer-schedules/settings', [PrayerScheduleController::class, 'saveSettings']);

Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/donation-campaigns',
    [DonationCampaignController::class, 'index']
);
Route::middleware(['auth:sanctum', 'role:admin'])->post(
    '/donation-campaigns',
    [DonationCampaignController::class, 'store']
);

Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/donations',
    [DonationController::class, 'index']
);
Route::middleware(['auth:sanctum', 'role:admin'])->post(
    '/donations',
    [DonationController::class, 'store']
);

Route::middleware(['auth:sanctum', 'role:admin'])->put(
    '/donations/{id}',
    [DonationController::class, 'update']
);

Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/transaction-categories',
    [TransactionCategoryController::class, 'index']
);
Route::middleware(['auth:sanctum', 'role:admin'])->post(
    '/transaction-categories',
    [TransactionCategoryController::class, 'store']
);

Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/transactions',
    [TransactionController::class, 'index']
);

Route::middleware(['auth:sanctum', 'role:admin'])->post(
    '/transactions',
    [TransactionController::class, 'store']
);

Route::middleware(['auth:sanctum', 'role:admin'])->put(
    '/transactions/{id}',
    [TransactionController::class, 'update']
);

Route::middleware(['auth:sanctum', 'role:admin'])->delete(
    '/transactions/{id}',
    [TransactionController::class, 'destroy']
);

Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/inventories',
    [InventoryController::class, 'index']
);
Route::middleware(['auth:sanctum', 'role:admin'])->post(
    '/inventories',
    [InventoryController::class, 'store']
);

Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/maintenances',
    [MaintenanceController::class, 'index']
);
Route::middleware(['auth:sanctum', 'role:admin'])->post(
    '/maintenances',
    [MaintenanceController::class, 'store']
);

Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/tv/display',
    [DisplayContentController::class, 'tvDisplay']
);

// Android TV mengirim heartbeat
Route::post('/tv/heartbeat', function (Request $request) {
    $request->validate([
        'token' => 'required|string|size:64',
    ]);

    $mosque = \App\Models\Mosque::where(
        'tv_access_token',
        $request->input('token')
    )->first();

    if (!$mosque) {
        return response()->json([
            'success' => false,
            'message' => 'Token TV tidak valid.'
        ], 401);
    }

    \Illuminate\Support\Facades\Cache::put(
        'tv_last_seen_' . $mosque->id,
        now('Asia/Makassar')->timestamp,
        now()->addSeconds(30)
    );

    return response()->json([
        'success' => true,
        'message' => 'Heartbeat TV berhasil diterima'
    ]);
});

// Dashboard admin memeriksa status TV
Route::middleware(['auth:sanctum', 'role:admin'])
    ->get('/signage/status', function (Request $request) {
        $mosqueId = $request->user()->mosque_id;

        $lastSeen = \Illuminate\Support\Facades\Cache::get(
            'tv_last_seen_' . $mosqueId
        );

        $connected = $lastSeen !== null
            && $lastSeen >= now('Asia/Makassar')->subSeconds(15)->timestamp;

        return response()->json([
            'success' => true,
            'connected' => $connected,
            'last_seen' => $lastSeen
                ? \Carbon\Carbon::createFromTimestamp(
                    $lastSeen,
                    'Asia/Makassar'
                )->toDateTimeString()
                : null,
        ]);
    });

Route::middleware('auth:sanctum')->get(
    '/display-contents',
    [DisplayContentController::class, 'index']
);
Route::middleware(['auth:sanctum', 'role:admin'])->post(
    '/display-contents',
    [DisplayContentController::class, 'store']
);

Route::middleware('auth:sanctum')->get(
    '/display-contents/{id}',
    [DisplayContentController::class, 'show']
);

Route::middleware(['auth:sanctum', 'role:admin'])->put(
    '/display-contents/reorder',
    [DisplayContentController::class, 'reorder']
);

Route::middleware(['auth:sanctum', 'role:admin'])->put(
    '/display-contents/{id}',
    [DisplayContentController::class, 'update']
);

Route::middleware(['auth:sanctum', 'role:admin'])->delete(
    '/display-contents/{id}',
    [DisplayContentController::class, 'destroy']
);

Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/users',
    [UserController::class, 'index']
);

Route::middleware(['auth:sanctum', 'role:admin'])->get(
    '/my-mosque',
    function (Request $request) {
        $mosque = \App\Models\Mosque::find($request->user()->mosque_id);

        if (!$mosque) {
            return response()->json([
                'success' => false,
                'message' => 'Data masjid tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data masjid berhasil diambil',
            'data' => $mosque
        ]);
    }
);


Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    // Mengambil pengaturan pembayaran masjid
    Route::get(
        '/my-mosque/payment-settings',
        [MosqueController::class, 'paymentSettings']
    );

    // Menyimpan atau memperbarui pengaturan pembayaran
    Route::post(
        '/my-mosque/payment-settings',
        [MosqueController::class, 'updatePaymentSettings']
    );

    Route::post('/prayer-schedules/friday-settings', [PrayerScheduleController::class, 'saveFridaySettings']);
});



Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// ======================================
// SUPER ADMIN API
// ======================================
Route::middleware(['auth:sanctum', 'role:super_admin'])
    ->prefix('super-admin')
    ->group(function () {

        // Mengambil seluruh data masjid
        Route::get('/mosques', [
            MosqueController::class,
            'superAdminIndex'
        ]);

        // Mendaftarkan masjid sekaligus akun Admin
        Route::post('/mosques', [
            MosqueController::class,
            'superAdminStore'
        ]);

    });