<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        // Quien ya abrio cada comunicado (para avisar solo de los nuevos).
        Schema::create('comunicado_lecturas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comunicado_id')->constrained('comunicados')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('leido_at')->nullable();
            $table->unique(['comunicado_id', 'user_id']);
        });

        Schema::table('estudiantes', function (Blueprint $table) {
            $table->unsignedSmallInteger('talla_cm')->nullable();
            $table->decimal('peso_kg', 5, 1)->nullable();
            $table->date('medidas_fecha')->nullable();
        });

        // El auxiliar tambien registra incidencias.
        $rol = Role::where('name', 'Auxiliar')->first();
        if ($rol) {
            foreach (['incidencia.ver', 'incidencia.crear'] as $nombre) {
                $rol->givePermissionTo(Permission::findOrCreate($nombre, $rol->guard_name));
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('comunicado_lecturas');
        Schema::table('estudiantes', function (Blueprint $table) {
            $table->dropColumn(['talla_cm', 'peso_kg', 'medidas_fecha']);
        });
    }
};
