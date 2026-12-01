
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mosque', function (Blueprint $table) {
            $table->string('mosque_registration_number')
                ->nullable()
                ->after('name');

            $table->string('district')
                ->nullable()
                ->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('mosque', function (Blueprint $table) {
            $table->dropColumn([
                'mosque_registration_number',
                'district',
            ]);
        });
    }
};
