<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asistencias', function (Blueprint $table) {
            // Hora de ingreso y de salida registradas con el escaner QR.
            $table->time('hora_ingreso')->nullable()->after('estado');
            $table->time('hora_salida')->nullable()->after('hora_ingreso');
        });
    }

    public function down(): void
    {
        Schema::table('asistencias', function (Blueprint $table) {
            $table->dropColumn(['hora_ingreso', 'hora_salida']);
        });
    }
};
