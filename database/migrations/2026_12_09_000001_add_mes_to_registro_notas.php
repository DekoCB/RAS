<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Mes (3 a 12) en que se registro cada nota, para filtrar el registro auxiliar por mes. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registro_notas', function (Blueprint $table) {
            $table->unsignedTinyInteger('mes')->nullable()->after('bimestre');
        });

        DB::table('registro_notas')->orderBy('id')->each(function ($r) {
            $m = (int) date('n', strtotime($r->updated_at ?? 'now'));
            DB::table('registro_notas')->where('id', $r->id)->update(['mes' => $m >= 3 ? $m : 3]);
        });
    }

    public function down(): void
    {
        Schema::table('registro_notas', function (Blueprint $table) {
            $table->dropColumn('mes');
        });
    }
};
