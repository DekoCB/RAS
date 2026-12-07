<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Registro auxiliar por bimestre: competencias y capacidades de cada curso y las notas (0-20) por capacidad. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $table->string('nivel', 20);
            $table->unsignedTinyInteger('orden')->default(1);
            $table->string('nombre', 400);
            $table->timestamps();
            $table->index(['curso_id', 'nivel']);
        });

        Schema::create('capacidades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competencia_id')->constrained('competencias')->cascadeOnDelete();
            $table->unsignedTinyInteger('orden')->default(1);
            $table->string('nombre', 400);
            $table->timestamps();
        });

        Schema::create('registro_notas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_escolar_id')->constrained('anios_escolares')->cascadeOnDelete();
            $table->unsignedTinyInteger('bimestre');
            $table->foreignId('seccion_id')->constrained('secciones')->cascadeOnDelete();
            $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->cascadeOnDelete();
            $table->foreignId('capacidad_id')->constrained('capacidades')->cascadeOnDelete();
            $table->unsignedTinyInteger('valor')->nullable();
            $table->foreignId('registrado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['bimestre', 'seccion_id', 'curso_id', 'estudiante_id', 'capacidad_id'], 'registro_notas_unico');
            $table->index(['anio_escolar_id', 'bimestre', 'seccion_id', 'curso_id'], 'registro_notas_busqueda');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registro_notas');
        Schema::dropIfExists('capacidades');
        Schema::dropIfExists('competencias');
    }
};
