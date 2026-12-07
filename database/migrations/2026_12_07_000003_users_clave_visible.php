<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Copia cifrada de la clave que fijo un administrador. Solo la ve el SuperAdmin.
        // Se borra sola cuando el usuario cambia su propia clave.
        Schema::table('users', function (Blueprint $table) {
            $table->text('clave_visible')->nullable()->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('clave_visible');
        });
    }
};
