<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Mosque;
use App\Models\PrayerSchedule;
use Carbon\Carbon;

class ActivateFridayKhutbahMode extends Command
{
    protected $signature = 'app:activate-friday-khutbah-mode
    {--test : Simulasi aktivasi}
    {--test-time= : Waktu simulasi format HH:MM}
    {--mosque= : Nama masjid yang akan diuji}';
    

    protected $description = 'Mengaktifkan mode Khotbah otomatis pada hari Jumat';

    
public function handle()
{
    $isTest = $this->option('test');

    $mosqueQuery = Mosque::where('friday_auto_mode', true);

if ($this->option('mosque')) {
    $mosqueQuery->where('name', $this->option('mosque'));
}

$mosques = $mosqueQuery->get();

    foreach ($mosques as $mosque) {
        $timezone = $mosque->timezone ?? 'Asia/Jakarta';
        $now = Carbon::now($timezone);

if ($this->option('test-time')) {
    $now = Carbon::parse(
        $now->toDateString() . ' ' . $this->option('test-time'),
        $timezone
    );

    $this->info('Waktu simulasi: ' . $now->format('H:i'));
}

        if (!$isTest && $now->dayOfWeek !== Carbon::FRIDAY) {
            continue;
        }

        $today = $now->toDateString();

        $schedule = PrayerSchedule::where('mosque_id', $mosque->id)
            ->whereDate('date', $today)
            ->first();

        if (!$schedule || !$schedule->dhuhr) {
            continue;
        }

        $dhuhrTime = Carbon::parse(
            $today . ' ' . $schedule->dhuhr,
            $timezone
        );

        $activationTime = $dhuhrTime->copy()->subMinutes(5);


        if ($now->greaterThanOrEqualTo($activationTime)
            && $now->lessThan($dhuhrTime)
            && !$schedule->friday_khutbah_mode) {

            $schedule->update([
                'friday_khutbah_mode' => true,
            ]);

            $this->info("Mode Khotbah aktif: {$mosque->name}");
        }

        if ($now->greaterThanOrEqualTo($dhuhrTime)
            && $schedule->friday_khutbah_mode) {

            $schedule->update([
                'friday_khutbah_mode' => false,
            ]);

            $this->info("Mode Khotbah nonaktif: {$mosque->name}");
        }
    }

    return self::SUCCESS;
}

}
