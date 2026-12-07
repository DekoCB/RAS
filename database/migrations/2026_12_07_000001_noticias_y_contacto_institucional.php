<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institucion', function (Blueprint $table) {
            $table->string('whatsapp', 40)->nullable()->after('telefono_adicional');
            $table->string('direccion')->nullable()->after('ciudad');
            $table->string('referencia_direccion')->nullable()->after('direccion');
            $table->string('horario_atencion')->nullable()->after('email');
            $table->string('instagram_url')->nullable();
            $table->string('tiktok_url')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('messenger_url')->nullable();
            $table->string('mapa_imagen')->nullable();
        });

        Schema::create('noticias', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->string('categoria', 40)->default('Aviso');
            $table->text('resumen')->nullable();
            $table->text('contenido')->nullable();
            $table->string('imagen')->nullable();
            $table->string('enlace')->nullable();
            $table->date('fecha')->nullable();
            $table->boolean('destacada')->default(false);
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('noticias');
        Schema::table('institucion', function (Blueprint $table) {
            $table->dropColumn(['whatsapp', 'direccion', 'referencia_direccion', 'horario_atencion', 'instagram_url', 'tiktok_url', 'facebook_url', 'messenger_url', 'mapa_imagen']);
        });
    }
};
