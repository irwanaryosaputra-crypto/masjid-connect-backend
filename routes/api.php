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

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);