<?php

namespace App\Console\Commands;

use App\Models\Mosque;
use App\Models\PrayerSchedule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class GeneratePrayerSchedules extends Command
{
    protected $signature = 'app:generate-prayer-schedules';

    protected $description = 'Generate jadwal salat otomatis untuk semua masjid';

    public function handle()
    {
        $this->info('Memulai generate jadwal salat...');

        $mosques = Mosque::whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get();

        if ($mosques->isEmpty()) {
            $this->warn('Tidak ada masjid yang memiliki koordinat.');
            return Command::SUCCESS;
        }

        foreach ($mosques as $mosque) {

            $timezone = $mosque->timezone ?? 'Asia/Jakarta';

            $this->info(
                "Memproses: {$mosque->name} ({$timezone})"
            );

            try {

                $localDate = Carbon::now($timezone)->toDateString();

                $response = Http::timeout(15)->get(
                    "https://api.aladhan.com/v1/timings/{$localDate}",
                    [
                        'latitude' => $mosque->latitude,
                        'longitude' => $mosque->longitude,
                        'method' => 20,
                    ]
                );

                if (!$response->successful()) {
                    $this->error(
                        "Gagal mengambil jadwal untuk {$mosque->name}"
                    );
                    continue;
                }

                $result = $response->json();

                if (!isset($result['data']['timings'])) {
                    $this->error(
                        "Data jadwal tidak tersedia untuk {$mosque->name}"
                    );
                    continue;
                }

                $timings = $result['data']['timings'];

                PrayerSchedule::updateOrCreate(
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

                $this->info(
                    "✓ Berhasil: {$mosque->name}"
                );

            } catch (\Throwable $e) {

                $this->error(
                    "Error {$mosque->name}: {$e->getMessage()}"
                );
            }
        }

        $this->info('Generate jadwal salat selesai.');

        return Command::SUCCESS;
    }
}