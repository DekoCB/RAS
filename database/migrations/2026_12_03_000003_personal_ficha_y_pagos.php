<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('docentes', function (Blueprint $table) {
            $table->decimal('sueldo', 10, 2)->default(0)->after('tipo_contrato');
            $table->string('cuenta', 40)->nullable()->after('sueldo');
            $table->string('afp', 60)->nullable()->after('cuenta');
            $table->string('seguro', 60)->nullable()->after('afp');
            $table->date('fecha_planilla')->nullable()->after('seguro');
            $table->date('fecha_cese')->nullable()->after('fecha_planilla');
            $table->string('motivo_cese')->nullable()->after('fecha_cese');
            $table->text('observacion')->nullable()->after('motivo_cese');
        });

        // Adelantos, pagos, prestamos y descuentos del personal. Cada adelanto, pago o prestamo
        // genera un egreso en ingresos_egresos para que el contador lo vea.
        Schema::create('personal_pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipo', 20); // adelanto | pago | prestamo | descuento
            $table->date('fecha');
            $table->string('detalle')->nullable();
            $table->decimal('monto', 10, 2);
            $table->string('metodo_pago', 30)->nullable();
            $table->unsignedBigInteger('ingreso_egreso_id')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'fecha']);
        });

        // Reglas para descontar tardanzas y faltas del sueldo mensual.
        Schema::create('personal_config', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tolerancia_min')->default(10);
            $table->unsignedSmallInteger('dias_mes')->default(30);
            $table->decimal('horas_dia', 4, 1)->default(8);
            $table->boolean('descontar_tardanza')->default(true);
            $table->boolean('descontar_falta')->default(true);
            $table->timestamps();
        });
        DB::table('personal_config')->insert(['created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_config');
        Schema::dropIfExists('personal_pagos');
        Schema::table('docentes', function (Blueprint $table) {
            $table->dropColumn(['sueldo', 'cuenta', 'afp', 'seguro', 'fecha_planilla', 'fecha_cese', 'motivo_cese', 'observacion']);
        });
    }
};
