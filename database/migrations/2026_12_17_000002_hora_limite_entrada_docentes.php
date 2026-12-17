<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Hora limite de llegada del personal: pasada esa hora, la entrada cuenta como tardanza (minutos desde el limite). */
    public function up(): void
    {
        Schema::table('personal_config', function (Blueprint $table) {
            $table->time('hora_limite_entrada')->default('07:30:00')->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('personal_config', function (Blueprint $table) {
            $table->dropColumn('hora_limite_entrada');
        });
    }
};
