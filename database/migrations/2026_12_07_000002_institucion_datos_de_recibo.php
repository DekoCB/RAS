<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institucion', function (Blueprint $table) {
            $table->string('razon_social')->nullable()->after('sigla');
            $table->string('resoluciones')->nullable()->after('razon_social');
        });

        // Datos que figuran en los recibos y boletas del colegio
        DB::table('institucion')->update([
            'razon_social' => 'ASOC. EDUCATIVA REAL AMERICAN SCHOOL',
            'resoluciones' => 'R.D. N° 2201-2018-DREP|R.D. N° 0022-2020-DREP',
        ]);
    }

    public function down(): void
    {
        Schema::table('institucion', function (Blueprint $table) {
            $table->dropColumn(['razon_social', 'resoluciones']);
        });
    }
};
