<?php

namespace App\Console\Commands;

use App\Models\Mosque;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class GeocodeMosques extends Command
{
    protected $signature = 'app:geocode-mosques';

    protected $description = 'Mengisi koordinat latitude dan longitude masjid yang belum memiliki koordinat';

    public function handle()
    {
        $this->info('Memulai proses geocoding masjid...');

        $mosques = Mosque::where(function ($query) {
            $query->whereNull('latitude')
                ->orWhereNull('longitude');
        })->get();

        if ($mosques->isEmpty()) {
            $this->info('Semua masjid sudah memiliki koordinat.');
            return Command::SUCCESS;
        }

        foreach ($mosques as $mosque) {

            $this->info("Mencari lokasi: {$mosque->name}");

            $address = trim(
                $mosque->address . ', ' . $mosque->city . ', Indonesia'
            );

            try {

                $response = Http::withHeaders([
                    'User-Agent' => 'MasjidConnect/1.0'
                ])->timeout(15)->get(
                    'https://nominatim.openstreetmap.org/search',
                    [
                        'q' => $address,
                        'format' => 'json',
                        'limit' => 1,
                        'countrycodes' => 'id',
                    ]
                );

                if (!$response->successful()) {
                    $this->error(
                        "Gagal menghubungi layanan geocoding untuk {$mosque->name}"
                    );
                    continue;
                }

                $results = $response->json();

                if (empty($results)) {
                    $this->warn(
                        "Lokasi tidak ditemukan: {$address}"
                    );
                    continue;
                }

                $location = $results[0];

                $mosque->update([
                    'latitude' => $location['lat'],
                    'longitude' => $location['lon'],
                ]);

                $this->info(
                    "✓ Berhasil: {$mosque->name} → {$location['lat']}, {$location['lon']}"
                );

                // Beri jeda agar tidak terlalu cepat mengakses Nominatim
                sleep(1);

            } catch (\Throwable $e) {

                $this->error(
                    "Error {$mosque->name}: {$e->getMessage()}"
                );
            }
        }

        $this->info('Proses geocoding selesai.');

        return Command::SUCCESS;
    }
}