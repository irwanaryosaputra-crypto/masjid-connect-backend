<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mosque', function (Blueprint $table) {
            $table->string('tv_access_token', 64)->nullable()->unique()->after('timezone');
        });
    }

    public function down(): void
    {
        Schema::table('mosque', function (Blueprint $table) {
            $table->dropUnique(['tv_access_token']);
            $table->dropColumn('tv_access_token');
        });
    }
};
