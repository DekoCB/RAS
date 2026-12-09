<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grupos_whatsapp', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('tipo', 20); // alumnos, padres, docentes, coordinadores
            $table->string('nivel', 20)->nullable(); // Inicial, Primaria, Secundaria
            $table->foreignId('grado_id')->nullable()->constrained('grados')->nullOnDelete();
            $table->string('enlace', 300)->nullable(); // enlace de invitacion del grupo, creado en WhatsApp
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grupos_whatsapp');
    }
};
