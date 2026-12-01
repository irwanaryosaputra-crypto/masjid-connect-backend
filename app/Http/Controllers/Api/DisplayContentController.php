<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DisplayContent;
use App\Models\PrayerSchedule;
use App\Models\DonationCampaign;
use App\Models\Donation;
use App\Models\Transaction;
use App\Models\Activity;
use App\Models\Mosque;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DisplayContentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data operasional masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data display content masjid'
            ], 403);
        }

        // Admin hanya melihat data milik masjidnya sendiri
        $contents = DisplayContent::where('mosque_id', $user->mosque_id)
            ->orderBy('order_number')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data display content berhasil diambil',
            'data' => $contents
        ]);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();

        // Super Admin tidak boleh melihat data operasional masjid
        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data display content masjid'
            ], 403);
        }

        // Admin hanya dapat melihat data milik masjidnya sendiri
        $displayContent = DisplayContent::where('id', $id)
            ->where('mosque_id', $user->mosque_id)
            ->first();

        if (!$displayContent) {
            return response()->json([
                'success' => false,
                'message' => 'Display content tidak ditemukan atau bukan milik masjid Anda'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail display content berhasil diambil',
            'data' => $displayContent
        ]);
    }

   
public function store(Request $request)
{
    $user = $request->user();

    if ($user->role !== 'admin') {
        return response()->json([
            'success' => false,
            'message' => 'Hanya Admin Masjid yang dapat menambahkan display content'
        ], 403);
    }

    $validated = $request->validate([
        'title' => 'required|string|max:255',
        'content_type' => 'required|in:announcement,activity,donation,poster,running_text,video',
        'content' => 'nullable|string',
        'image' => 'nullable|string|max:255',
        'media_source' => 'nullable|in:local,youtube_live',
        'media_url' => 'nullable|url|max:500',
        'file' => 'nullable|file|mimes:jpg,jpeg,png,mp4|max:20480',
        'duration' => 'nullable|integer|min:1',
        'order_number' => 'nullable|integer|min:0',
        'is_active' => 'nullable|boolean',
        'start_date' => 'nullable|date',
        'end_date' => 'nullable|date|after_or_equal:start_date',
        'scroll_speed' => 'nullable|integer|min:1|max:10',
    ]);

    $localFile = null;
    $image = $validated['image'] ?? null;

    if ($request->hasFile('file')) {
        $file = $request->file('file');

        $localFile = $file->store('digital-signage', 'public');

        if (in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg', 'png'])) {
            $image = $localFile;
        }
    }

    $displayContent = DisplayContent::create([
        'mosque_id' => $user->mosque_id,
        'title' => $validated['title'],
        'content_type' => $validated['content_type'],
        'content' => $validated['content'] ?? null,
        'image' => $image,
        'media_source' => $validated['media_source'] ?? 'local',
        'media_url' => $validated['media_url'] ?? null,
        'local_file' => $localFile ?? ($validated['local_file'] ?? null),
        'duration' => $validated['duration'] ?? 10,
        'scroll_speed' => $validated['scroll_speed'] ?? 5,
        'order_number' => $validated['order_number'] ?? 0,
        'is_active' => $validated['is_active'] ?? true,
        'start_date' => $validated['start_date'] ?? null,
        'end_date' => $validated['end_date'] ?? null,
        'created_by' => $user->id,
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Display content berhasil ditambahkan',
        'data' => $displayContent
    ], 201);
}


    public function update(Request $request, $id)
{
    $user = $request->user();

    if ($user->role !== 'admin') {
        return response()->json([
            'success' => false,
            'message' => 'Hanya Admin Masjid yang dapat mengubah display content'
        ], 403);
    }

    $displayContent = DisplayContent::where('id', $id)
        ->where('mosque_id', $user->mosque_id)
        ->first();

    if (!$displayContent) {
        return response()->json([
            'success' => false,
            'message' => 'Display content tidak ditemukan atau bukan milik masjid Anda'
        ], 404);
    }

    $validated = $request->validate([
        'title' => 'sometimes|required|string|max:255',
        'content_type' => 'sometimes|required|in:announcement,activity,donation,poster,running_text,video',
        'content' => 'nullable|string',
        'image' => 'nullable|string|max:255',
        'media_source' => 'nullable|in:local,youtube_live',
        'media_url' => 'nullable|url|max:500',
        'file' => 'nullable|file|mimes:jpg,jpeg,png,mp4|max:20480',
        'duration' => 'nullable|integer|min:1',
        'order_number' => 'nullable|integer|min:0',
        'is_active' => 'nullable|boolean',
        'start_date' => 'nullable|date',
        'end_date' => 'nullable|date|after_or_equal:start_date',
        'scroll_speed' => 'nullable|integer|min:1|max:10',
    ]);

    $oldFile = $displayContent->local_file;
    $newFile = null;

    // Simpan file baru jika pengguna memilih file.
    if ($request->hasFile('file')) {
        $file = $request->file('file');

        $newFile = $file->store('digital-signage', 'public');

        if (!$newFile) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan file baru.'
            ], 500);
        }

        $validated['local_file'] = $newFile;
        $validated['media_source'] = 'local';

        // Jika file berupa gambar, simpan juga ke kolom image.
        if (in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg', 'png'])) {
            $validated['image'] = $newFile;
            $validated['content_type'] = 'poster';
        } else {
            $validated['image'] = null;
            $validated['content_type'] = 'video';
        }
    }

    $displayContent->update($validated);

    // Hapus file lama setelah database berhasil diperbarui.
    if ($newFile && $oldFile && $oldFile !== $newFile) {
        \Illuminate\Support\Facades\Storage::disk('public')->delete($oldFile);
    }

    return response()->json([
        'success' => true,
        'message' => 'Display content berhasil diperbarui.',
        'data' => $displayContent->fresh()
    ]);
}

public function reorder(Request $request)
{
    $user = $request->user();

    if (!$user || $user->role !== 'admin') {
        return response()->json([
            'success' => false,
            'message' => 'Hanya Admin Masjid yang dapat mengatur urutan media.'
        ], 403);
    }

    $validated = $request->validate([
        'items' => 'required|array|min:1',
        'items.*.id' => 'required|integer|min:1|distinct',
        'items.*.order_number' => 'required|integer|min:0',
    ]);

    try {
        DB::transaction(function () use ($validated, $user) {

            foreach ($validated['items'] as $item) {
                $updated = DisplayContent::where('id', $item['id'])
                    ->where('mosque_id', $user->mosque_id)
                    ->update([
                        'order_number' => $item['order_number']
                    ]);

                if (!$updated) {
                    throw new \Exception(
                        'Media ID ' . $item['id'] . ' tidak ditemukan atau gagal diperbarui.'
                    );
                }
            }

        });

        return response()->json([
            'success' => true,
            'message' => 'Urutan playlist berhasil disimpan.'
        ]);

    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 422);
    }
} 
  public function destroy(Request $request, $id)
{
    $user = $request->user();

    if ($user->role !== 'admin') {
        return response()->json([
            'success' => false,
            'message' => 'Hanya Admin Masjid yang dapat menghapus display content'
        ], 403);
    }

    $displayContent = DisplayContent::where('id', $id)
        ->where('mosque_id', $user->mosque_id)
        ->first();

    if (!$displayContent) {
        return response()->json([
            'success' => false,
            'message' => 'Display content tidak ditemukan atau bukan milik masjid Anda'
        ], 404);
    }

    // Simpan lokasi file sebelum data dihapus.
    $localFile = $displayContent->local_file;

    // Hapus data dari database.
    $displayContent->delete();

    // Hapus file dari storage jika memang ada.
    if ($localFile) {
        \Illuminate\Support\Facades\Storage::disk('public')->delete($localFile);
    }

    return response()->json([
        'success' => true,
        'message' => 'Display content dan file berhasil dihapus.'
    ]);
}



public function tvDisplay(Request $request)
{
    // 1. Ambil admin yang sedang login melalui Sanctum
    $user = $request->user();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Silakan login terlebih dahulu.'
        ], 401);
    }

    // 2. Pastikan hanya admin masjid yang dapat mengakses
    if ($user->role !== 'admin' || !$user->mosque_id) {
        return response()->json([
            'success' => false,
            'message' => 'Anda tidak memiliki akses Digital Signage.'
        ], 403);
    }

    // 3. Ambil masjid berdasarkan akun admin yang login
    $mosque = Mosque::find($user->mosque_id);

    if (!$mosque) {
        return response()->json([
            'success' => false,
            'message' => 'Data masjid tidak ditemukan.'
        ], 404);
    }

    $timezone = $mosque->timezone ?? config('app.timezone');
    $now = Carbon::now($timezone);
    $today = $now->toDateString();

    // 4. Playlist poster dan video aktif
    $contents = DisplayContent::where('mosque_id', $mosque->id)
        ->where('is_active', true)
        ->whereIn('content_type', ['poster', 'video'])
        ->where(function ($query) use ($today) {
            $query->whereNull('start_date')
                ->orWhereDate('start_date', '<=', $today);
        })
        ->where(function ($query) use ($today) {
            $query->whereNull('end_date')
                ->orWhereDate('end_date', '>=', $today);
        })
        ->orderBy('order_number')
        ->get();

    // 5. Running text aktif
    $runningTexts = DisplayContent::where('mosque_id', $mosque->id)
        ->where('content_type', 'running_text')
        ->where('is_active', true)
        ->where(function ($query) use ($today) {
            $query->whereNull('start_date')
                ->orWhereDate('start_date', '<=', $today);
        })
        ->where(function ($query) use ($today) {
            $query->whereNull('end_date')
                ->orWhereDate('end_date', '>=', $today);
        })
        ->orderBy('order_number')
        ->get();

    // 6. Jadwal salat hari ini
    $prayerSchedule = PrayerSchedule::where('mosque_id', $mosque->id)
        ->whereDate('date', $today)
        ->first();

    $defaultIqamah = [
        'fajr' => 15,
        'dhuhr' => 10,
        'asr' => 10,
        'maghrib' => 5,
        'isha' => 10,
    ];

    $iqamahDelay = array_merge(
        $defaultIqamah,
        $prayerSchedule->iqamah_delay ?? []
    );

    $iqamahTimes = [];

    if ($prayerSchedule) {
        foreach (['fajr', 'dhuhr', 'asr', 'maghrib', 'isha'] as $key) {
            $prayerTime = $prayerSchedule->{$key};

            $iqamahTimes[$key] = $prayerTime
                ? Carbon::parse($prayerTime, $timezone)
                    ->addMinutes((int) $iqamahDelay[$key])
                    ->format('H:i')
                : null;
        }
    }

    // 7. Agenda hari ini
$todayActivities = Activity::where('mosque_id', $mosque->id)
    ->whereDate('activity_date', $today)
    ->where('is_displayed_on_tv', true)
    ->whereIn('status', ['active', 'scheduled'])
    ->orderBy('start_time')
    ->get();

    // 8. Laporan kas 7 hari terakhir
$startDate = Carbon::now($timezone)->subDays(7)->toDateString();

$transactions = Transaction::where('mosque_id', $mosque->id)
    ->whereDate('transaction_date', '>=', $startDate)
    ->whereDate('transaction_date', '<=', $today)
    ->get();

$totalIncome = $transactions
    ->where('type', 'income')
    ->sum('amount');

$totalExpense = $transactions
    ->where('type', 'expense')
    ->sum('amount');

$balance = $totalIncome - $totalExpense;

    
    // 9. Program donasi aktif beserta total donasi terverifikasi
    $campaigns = DonationCampaign::where('mosque_id', $mosque->id)
        ->where('status', 'active')
        ->withSum([
            'donations as verified_donations' => function ($query) {
                $query->where('status', 'verified');
            }
        ], 'amount')
        ->get();

    // 10. Total seluruh donasi terverifikasi milik masjid
    $totalDonasiTerverifikasi = Donation::whereHas('campaign', function ($query) use ($mosque) {
        $query->where('mosque_id', $mosque->id);
    })
        ->where('status', 'verified')
        ->sum('amount');


    // 11. Informasi QRIS dan rekening
    $payment = [
        'qris_image' => $mosque->qris_image,
        'bank_name' => $mosque->bank_name,
        'bank_account_number' => $mosque->bank_account_number,
        'bank_account_name' => $mosque->bank_account_name,
    ];

    // 12. Kirim data ke halaman preview
    return response()->json([
        'success' => true,

        'mosque' => [
            'id' => $mosque->id,
            'name' => $mosque->name,
            'address' => $mosque->address,
            'city' => $mosque->city,
            'logo' => $mosque->logo,
        ],

        'data' => $contents,
        'running_texts' => $runningTexts,
        'prayer_schedule' => $prayerSchedule,
        'iqamah_delay' => $iqamahDelay,
        'iqamah_times' => $iqamahTimes,
        'today_activities' => $todayActivities,
        'is_friday' => $now->isFriday(),
        'total_income' => $totalIncome,
        'total_expense' => $totalExpense,
        'balance' => $balance,
        'campaigns' => $campaigns,
        'total_donation_verified' => $totalDonasiTerverifikasi,
        'payment' => $payment,
    ]);
}

}