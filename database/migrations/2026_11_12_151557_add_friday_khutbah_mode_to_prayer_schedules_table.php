<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prayer_schedules', function (Blueprint $table) {
            $table->boolean('friday_khutbah_mode')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('prayer_schedules', function (Blueprint $table) {
            $table->dropColumn('friday_khutbah_mode');
        });
    }
};