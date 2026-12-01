<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prayer_schedules', function (Blueprint $table) {
            // Koreksi waktu Ihtiyat (menit)
            $table->json('ihtiyat')->nullable();

            // Jeda Iqamah (menit)
            $table->json('iqamah_delay')->nullable();

            // Pengaturan suara buzzer
            $table->json('buzzer_settings')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prayer_schedules', function (Blueprint $table) {
            $table->dropColumn([
                'ihtiyat',
                'iqamah_delay',
                'buzzer_settings',
            ]);
        });
    }
};