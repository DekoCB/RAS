<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proveedores', function (Blueprint $table) {
            $table->id();
            $table->string('tipo_documento', 10)->default('RUC'); // DNI | RUC
            $table->string('documento', 15)->nullable()->unique();
            $table->string('alias', 80)->nullable();
            $table->string('nombre');
            $table->string('direccion')->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::create('proveedor_cuentas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')->constrained('proveedores')->cascadeOnDelete();
            $table->string('banco', 80);
            $table->string('numero', 40);
            $table->string('cci', 40)->nullable();
            $table->string('titular')->nullable();
            $table->string('moneda', 10)->default('PEN');
            $table->timestamps();
        });

        Schema::table('ingresos_egresos', function (Blueprint $table) {
            $table->foreignId('proveedor_id')->nullable()->after('docente_curso')->constrained('proveedores')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ingresos_egresos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proveedor_id');
        });
        Schema::dropIfExists('proveedor_cuentas');
        Schema::dropIfExists('proveedores');
    }
};
