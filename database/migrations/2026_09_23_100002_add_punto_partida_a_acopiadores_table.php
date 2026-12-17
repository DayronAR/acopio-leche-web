<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acopiadores', function (Blueprint $table) {
            $table->decimal('punto_partida_latitud', 9, 6)->nullable()->after('vehiculo');
            $table->decimal('punto_partida_longitud', 9, 6)->nullable()->after('punto_partida_latitud');
        });
    }

    public function down(): void
    {
        Schema::table('acopiadores', function (Blueprint $table) {
            $table->dropColumn(['punto_partida_latitud', 'punto_partida_longitud']);
        });
    }
};
