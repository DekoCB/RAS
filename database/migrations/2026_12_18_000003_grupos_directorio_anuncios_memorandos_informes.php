<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grupos_whatsapp', function (Blueprint $t) {
            $t->foreignId('curso_id')->nullable()->constrained('cursos')->nullOnDelete();
            $t->foreignId('docente_id')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::create('grupo_whatsapp_miembros', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grupo_whatsapp_id')->constrained('grupos_whatsapp')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->unique(['grupo_whatsapp_id', 'user_id']);
        });
        Schema::create('directorio_docentes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('nivel', 20);
            $t->string('detalle', 150)->nullable();
            $t->string('telefono', 30)->nullable();
            $t->unsignedSmallInteger('orden')->default(0);
            $t->timestamps();
            $t->unique(['user_id', 'nivel']);
        });
        Schema::create('anuncios', function (Blueprint $t) {
            $t->id();
            $t->string('titulo', 150);
            $t->string('tipo', 10)->default('anuncio');
            $t->string('publico', 15)->default('todos');
            $t->string('imagen');
            $t->string('enlace', 300)->nullable();
            $t->date('desde')->nullable();
            $t->date('hasta')->nullable();
            $t->boolean('activo')->default(true);
            $t->timestamps();
        });
        Schema::create('memorandos', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 30);
            $t->string('asunto', 200);
            $t->text('cuerpo');
            $t->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('memorando_destinatarios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('memorando_id')->constrained('memorandos')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('nombre', 200);
            $t->timestamp('leido_at')->nullable();
        });
        Schema::create('informe_solicitudes', function (Blueprint $t) {
            $t->id();
            $t->string('titulo', 150);
            $t->date('fecha_limite');
            $t->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('informes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('solicitud_id')->nullable()->constrained('informe_solicitudes')->nullOnDelete();
            $t->string('titulo', 150);
            $t->string('mes', 7);
            $t->string('archivo');
            $t->string('nombre_original', 200);
            $t->string('estado', 15)->default('enviado');
            $t->string('observacion', 500)->nullable();
            $t->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['informes', 'informe_solicitudes', 'memorando_destinatarios', 'memorandos', 'anuncios', 'directorio_docentes', 'grupo_whatsapp_miembros'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
        Schema::table('grupos_whatsapp', function (Blueprint $t) {
            $t->dropConstrainedForeignId('curso_id');
            $t->dropConstrainedForeignId('docente_id');
        });
    }
};
