<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('display_contents', function (Blueprint $table) {
            $table->unsignedTinyInteger('scroll_speed')
                ->default(5)
                ->after('duration');
        });
    }

    public function down(): void
    {
        Schema::table('display_contents', function (Blueprint $table) {
            $table->dropColumn('scroll_speed');
        });
    }
};
