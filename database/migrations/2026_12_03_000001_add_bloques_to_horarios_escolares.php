<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('horarios_escolares', function (Blueprint $table) {
            $table->json('bloques')->nullable()->after('recreo_despues_de');
        });
    }

    public function down(): void
    {
        Schema::table('horarios_escolares', function (Blueprint $table) {
            $table->dropColumn('bloques');
        });
    }
};
