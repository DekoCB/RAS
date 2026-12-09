<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asistencias', function (Blueprint $table) {
            // A quien dirige el alumno su justificacion (docente, director, auxiliar u otro personal); null = cualquiera del personal.
            $table->foreignId('justificacion_destinatario_id')->nullable()->after('justificacion_resuelta_por')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('asistencias', function (Blueprint $table) {
            $table->dropConstrainedForeignId('justificacion_destinatario_id');
        });
    }
};
