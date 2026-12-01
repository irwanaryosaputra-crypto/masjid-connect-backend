<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mosque', function (Blueprint $table) {
            $table->string('friday_khatib')->nullable();
            $table->string('friday_imam')->nullable();
            $table->boolean('friday_auto_mode')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('mosque', function (Blueprint $table) {
            $table->dropColumn([
                'friday_khatib',
                'friday_imam',
                'friday_auto_mode',
            ]);
        });
    }
};