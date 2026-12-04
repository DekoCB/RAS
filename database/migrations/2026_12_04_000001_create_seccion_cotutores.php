<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cotutores: apoyan al tutor de una seccion (asistencia, citaciones, incidencias) sin dictar un curso propio.
        Schema::create('seccion_cotutores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seccion_id')->constrained('secciones')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['seccion_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seccion_cotutores');
    }
};
