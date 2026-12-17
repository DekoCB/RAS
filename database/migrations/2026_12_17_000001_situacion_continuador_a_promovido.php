<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** "Continuador" pasa a llamarse "Promovido"; su I.E. de procedencia es el propio colegio. */
    public function up(): void
    {
        DB::table('matriculas')->where('situacion_alumno', 'Continuador')->whereNull('institucion_procedencia')
            ->update(['institucion_procedencia' => 'Real American School']);
        DB::table('matriculas')->where('situacion_alumno', 'Continuador')->where('institucion_procedencia', '')
            ->update(['institucion_procedencia' => 'Real American School']);
        DB::table('matriculas')->where('situacion_alumno', 'Continuador')->update(['situacion_alumno' => 'Promovido']);
    }

    public function down(): void
    {
        DB::table('matriculas')->where('situacion_alumno', 'Promovido')->update(['situacion_alumno' => 'Continuador']);
    }
};
