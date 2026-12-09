<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Gestion de archivos: institucionales, UGEL, para imprimir y recursos / entregas de SIAGIE. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archivos_gestion', function (Blueprint $table) {
            $table->id();
            $table->string('categoria', 20);
            $table->string('tipo', 20)->default('recurso');
            $table->string('titulo');
            $table->text('descripcion')->nullable();
            $table->string('ruta');
            $table->string('nombre_original');
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('tamano')->default(0);
            $table->foreignId('subido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['categoria', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos_gestion');
    }
};
