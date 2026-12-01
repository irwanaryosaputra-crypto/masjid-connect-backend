<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mosque', function (Blueprint $table) {
            $table->string('qris_image')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_account_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mosque', function (Blueprint $table) {
            $table->dropColumn([
                'qris_image',
                'bank_name',
                'bank_account_number',
                'bank_account_name',
            ]);
        });
    }
};