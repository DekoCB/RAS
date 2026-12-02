<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Comunicados y eventos de agenda (feriados, festividades, actividades).
        Schema::create('comunicados', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 160);
            $table->text('contenido')->nullable();
            // comunicado | feriado | festividad | actividad | urgente
            $table->string('tipo', 20)->default('comunicado');
            $table->date('fecha_evento')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->date('publicar_desde')->nullable();
            $table->date('publicar_hasta')->nullable();
            // todos | estudiantes | docentes
            $table->string('destinatarios', 20)->default('todos');
            $table->boolean('importante')->default(false);
            $table->boolean('activo')->default(true);
            $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['activo', 'fecha_evento']);
        });

        // Citaciones a apoderados/estudiantes agendadas por docentes.
        Schema::create('citaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_escolar_id')->nullable()->constrained('anios_escolares')->nullOnDelete();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->cascadeOnDelete();
            $table->foreignId('docente_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('seccion_id')->nullable()->constrained('secciones')->nullOnDelete();
            $table->date('fecha');
            $table->time('hora');
            $table->string('motivo', 200);
            $table->text('detalle')->nullable();
            // pendiente | confirmada | realizada | no_asistio | cancelada
            $table->string('estado', 20)->default('pendiente');
            $table->timestamp('confirmada_at')->nullable();
            $table->text('resultado')->nullable();
            $table->timestamps();

            $table->index(['estudiante_id', 'fecha']);
        });

        // Justificacion de inasistencias y tardanzas.
        Schema::table('asistencias', function (Blueprint $table) {
            $table->boolean('justificada')->default(false)->after('estado');
            $table->text('justificacion_motivo')->nullable()->after('justificada');
            // pendiente | aprobada | rechazada
            $table->string('justificacion_estado', 15)->nullable()->after('justificacion_motivo');
            $table->string('justificacion_archivo')->nullable()->after('justificacion_estado');
            $table->timestamp('justificacion_solicitada_at')->nullable()->after('justificacion_archivo');
            $table->foreignId('justificacion_resuelta_por')->nullable()->after('justificacion_solicitada_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('justificacion_resuelta_at')->nullable()->after('justificacion_resuelta_por');
            $table->text('justificacion_respuesta')->nullable()->after('justificacion_resuelta_at');
        });
    }

    public function down(): void
    {
        Schema::table('asistencias', function (Blueprint $table) {
            $table->dropConstrainedForeignId('justificacion_resuelta_por');
            $table->dropColumn([
                'justificada', 'justificacion_motivo', 'justificacion_estado', 'justificacion_archivo',
                'justificacion_solicitada_at', 'justificacion_resuelta_at', 'justificacion_respuesta',
            ]);
        });
        Schema::dropIfExists('citaciones');
        Schema::dropIfExists('comunicados');
    }
};
