<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->date('fecha_nacimiento')->nullable());

        // Ambas horas limite son opcionales: vacia = no se mide.
        Schema::table('personal_config', function (Blueprint $t) {
            $t->time('hora_limite_entrada')->nullable()->default('07:30:00')->change();
            $t->time('hora_limite_salida')->nullable();
        });

        Schema::table('citaciones', fn (Blueprint $t) => $t->string('imagen')->nullable());

        Schema::create('galeria_carpetas', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 120);
            $t->string('descripcion', 255)->nullable();
            $t->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('galeria_fotos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('carpeta_id')->constrained('galeria_carpetas')->cascadeOnDelete();
            $t->string('ruta');
            $t->foreignId('subido_por')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('solicitudes_permiso', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->date('desde');
            $t->date('hasta');
            $t->string('motivo', 150);
            $t->text('detalle')->nullable();
            $t->string('adjunto')->nullable();
            $t->string('estado', 15)->default('pendiente');
            $t->string('respuesta', 500)->nullable();
            $t->foreignId('resuelto_por')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('resuelto_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_permiso');
        Schema::dropIfExists('galeria_fotos');
        Schema::dropIfExists('galeria_carpetas');
        Schema::table('citaciones', fn (Blueprint $t) => $t->dropColumn('imagen'));
        Schema::table('personal_config', fn (Blueprint $t) => $t->dropColumn('hora_limite_salida'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('fecha_nacimiento'));
    }
};
