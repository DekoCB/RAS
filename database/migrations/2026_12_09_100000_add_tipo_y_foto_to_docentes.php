<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tipo de personal (docente, administrativo, limpieza...) y foto para el personal sin usuario del sistema. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('docentes', function (Blueprint $table) {
            $table->string('tipo_personal', 30)->nullable()->after('user_id');
            $table->string('foto_path')->nullable()->after('observacion');
        });
    }

    public function down(): void
    {
        Schema::table('docentes', function (Blueprint $table) {
            $table->dropColumn(['tipo_personal', 'foto_path']);
        });
    }
};
