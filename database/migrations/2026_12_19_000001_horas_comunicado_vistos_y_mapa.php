<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const MAPA = 'https://www.google.com/maps/place/COLEGIO+REAL+AMERICAN+SCHOOL/data=!4m2!3m1!1s0x9167f3b5d182c0dd:0x268c448d1681a412';

    public function up(): void
    {
        Schema::table('comunicados', function (Blueprint $t) {
            $t->time('hora_inicio')->nullable();
            $t->time('hora_fin')->nullable();
            $t->boolean('emergente')->default(false);
        });

        // Lo que cada usuario ya vio en la ventana o las tarjetas de avisos.
        Schema::create('avisos_vistos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('clave', 40);
            $t->timestamp('visto_at')->nullable();
            $t->unique(['user_id', 'clave']);
        });

        // Ubicacion real del colegio en la sede principal de la web.
        if ($id = DB::table('sedes')->orderBy('id')->value('id')) {
            DB::table('sedes')->where('id', $id)->whereNull('mapa_url')->update(['mapa_url' => self::MAPA]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_vistos');
        Schema::table('comunicados', fn (Blueprint $t) => $t->dropColumn(['hora_inicio', 'hora_fin', 'emergente']));
    }
};
