<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anios_escolares', function (Blueprint $table) {
            // 'bimestre' (4 bimestres) o 'trimestre' (3 trimestres)
            $table->string('tipo_periodo', 20)->default('bimestre')->after('nombre');
        });
    }

    public function down(): void
    {
        Schema::table('anios_escolares', function (Blueprint $table) {
            $table->dropColumn('tipo_periodo');
        });
    }
};
