<?php

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\Anuncio;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\GrupoWhatsapp;
use App\Models\Informe;
use App\Models\Matricula;
use App\Models\Memorando;
use App\Models\Seccion;
use App\Models\User;
use App\Services\AlertasEstudiante;
use App\Services\GruposVisibles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CambiosDirectivaTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate($rol, 'web'));

        return $user;
    }

    /** Anio, un grado por nivel con su seccion, y un alumno en Primaria. */
    private function colegio(): array
    {
        $anio = AnioEscolar::create(['nombre' => '2026', 'activo' => true, 'fecha_inicio' => '2026-03-01', 'fecha_fin' => '2026-12-20']);
        $secciones = [];
        foreach (['Inicial', 'Primaria', 'Secundaria'] as $i => $nivel) {
            $grado = Grado::create(['nombre' => "G {$nivel}", 'nivel' => $nivel, 'orden' => $i + 1]);
            $secciones[$nivel] = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'anio_escolar_id' => $anio->id]);
        }
        $user = $this->usuario('Estudiante');
        $alumno = Estudiante::create(['user_id' => $user->id, 'dni' => '11112222', 'nombres' => 'Ana', 'apellidos' => 'Quispe']);
        Matricula::create(['estudiante_id' => $alumno->id, 'anio_escolar_id' => $anio->id, 'grado_id' => $secciones['Primaria']->grado_id, 'seccion_id' => $secciones['Primaria']->id, 'estado' => 'activa', 'fecha_matricula' => '2026-03-01']);

        return [$anio, $secciones, $user];
    }

    public function test_cada_quien_ve_solo_sus_grupos_de_whatsapp(): void
    {
        [$anio, $secciones, $alumno] = $this->colegio();
        $docente = $this->usuario('Docente');
        DB::table('seccion_cotutores')->insert(['seccion_id' => $secciones['Primaria']->id, 'user_id' => $docente->id]);
        foreach (['Inicial', 'Primaria', 'Secundaria'] as $nivel) {
            GrupoWhatsapp::create(['nombre' => "Docentes {$nivel}", 'tipo' => 'docentes', 'nivel' => $nivel]);
        }
        $elegido = GrupoWhatsapp::create(['nombre' => 'Comision', 'tipo' => 'docentes']);
        $padres = GrupoWhatsapp::create(['nombre' => 'Padres Primaria', 'tipo' => 'padres', 'grado_id' => $secciones['Primaria']->grado_id, 'nivel' => 'Primaria']);
        $ver = fn (User $u) => GruposVisibles::filtrar($u, GrupoWhatsapp::with(['grado', 'miembros'])->get())->pluck('nombre')->sort()->values()->all();

        $this->assertSame(['Comision', 'Docentes Primaria'], $ver($docente));
        $elegido->miembros()->attach($this->usuario('Docente')->id);
        $this->assertSame(['Docentes Primaria'], $ver($docente));
        $this->assertSame(['Padres Primaria'], $ver($alumno));

        $admin = $this->usuario('SuperAdmin');
        $this->actingAs($admin)->get('/grupos-whatsapp')->assertOk()->assertSee('Docente del curso');
        $this->actingAs($admin)->post('/grupos-whatsapp', ['nombre' => 'X', 'tipo' => 'docentes', 'nivel' => 'Inicial', 'grado_id' => $padres->grado_id])->assertSessionHasErrors('grado_id');
        $this->actingAs($admin)->post('/grupos-whatsapp', ['nombre' => 'Mate', 'tipo' => 'docentes', 'nivel' => 'Secundaria', 'docente_id' => $docente->id, 'miembros' => [$docente->id]])->assertSessionHasNoErrors();
        $this->assertContains('Mate', $ver($docente));
    }

    public function test_directorio_muestra_al_alumno_solo_su_nivel(): void
    {
        [, , $alumno] = $this->colegio();
        $admin = $this->usuario('SuperAdmin');
        $primaria = $this->usuario('Docente');
        $secundaria = $this->usuario('Docente');
        $this->actingAs($admin)->post('/directorio-docentes', ['docentes' => [$primaria->id], 'nivel' => 'Primaria'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/directorio-docentes', ['docentes' => [$secundaria->id], 'nivel' => 'Secundaria'])->assertSessionHasNoErrors();
        $this->actingAs($alumno)->get('/directorio-docentes')->assertOk()->assertSee($primaria->name)->assertDontSee($secundaria->name);
        $this->actingAs($alumno)->post('/directorio-docentes', [])->assertForbidden();
    }

    public function test_noticias_emergentes_programadas(): void
    {
        Storage::fake('local');
        [, , $alumno] = $this->colegio();
        $admin = $this->usuario('SuperAdmin');
        $this->actingAs($admin)->post('/anuncios', ['titulo' => 'Aniversario', 'tipo' => 'anuncio', 'publico' => 'todos', 'imagen' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/anuncios', ['titulo' => 'Futuro', 'tipo' => 'anuncio', 'publico' => 'todos', 'desde' => now()->addMonth()->toDateString(), 'imagen' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasNoErrors();
        $this->actingAs($admin)->get('/anuncios')->assertOk()->assertSee('Futuro');
        $titulos = array_column(AlertasEstudiante::diapositivas($alumno, false), 'titulo');
        $this->assertContains('Aniversario', $titulos);
        $this->assertNotContains('Futuro', $titulos);
        $this->actingAs($alumno)->get('/estudiante/dashboard')->assertOk()->assertSee('ntNoticias')->assertSee('Directorio de docentes');
        $this->actingAs($alumno)->get('/anuncios/' . Anuncio::first()->id . '/imagen')->assertOk();
        $this->actingAs($alumno)->get('/anuncios')->assertForbidden();
    }

    public function test_memorandos_llegan_solo_a_los_elegidos(): void
    {
        $director = $this->usuario('Director');
        $docente = $this->usuario('Docente');
        $otro = $this->usuario('Docente');
        $this->actingAs($director)->post('/memorandos', ['asunto' => 'Puntualidad', 'cuerpo' => 'Llegar a la hora.', 'destinatarios' => ['u:' . $docente->id]])->assertSessionHasNoErrors();
        $memo = Memorando::firstOrFail();
        $this->assertStringStartsWith('N° 001-', $memo->numero);
        $this->assertSame('1 memorando(s) sin leer', AlertasEstudiante::paraPersonal($docente)[0]['titulo']);
        $this->actingAs($docente)->get('/memorandos')->assertOk()->assertSee('Puntualidad');
        $this->actingAs($docente)->get("/memorandos/{$memo->id}")->assertOk()->assertSee('Llegar a la hora.');
        $this->assertNotNull($memo->destinatarios()->first()->leido_at);
        $this->actingAs($otro)->get("/memorandos/{$memo->id}")->assertForbidden();
        $this->actingAs($docente)->post('/memorandos', [])->assertForbidden();
        $this->actingAs($director)->get('/memorandos')->assertOk()->assertSee('leído por 1 de 1');
    }

    public function test_el_docente_sube_informes_y_direccion_los_revisa(): void
    {
        Storage::fake('local');
        $director = $this->usuario('Director');
        $docente = $this->usuario('Docente');
        $this->actingAs($director)->post('/informes/solicitudes', ['titulo' => 'Informe de diciembre', 'fecha_limite' => now()->addWeek()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('Falta entregar: Informe de diciembre', AlertasEstudiante::paraPersonal($docente)[0]['titulo']);
        $this->actingAs($docente)->post('/informes', ['titulo' => 'Mi informe', 'mes' => '2026-12', 'archivo' => UploadedFile::fake()->create('informe.pdf', 100, 'application/pdf')])->assertSessionHasNoErrors();
        $informe = Informe::firstOrFail();
        $this->actingAs($director)->get('/informes')->assertOk()->assertSee('Mi informe');
        $this->actingAs($director)->patch("/informes/{$informe->id}", ['estado' => 'recibido'])->assertSessionHasNoErrors();
        $this->actingAs($docente)->get("/informes/{$informe->id}/descargar")->assertOk();
        $this->actingAs($this->usuario('Docente'))->get("/informes/{$informe->id}/descargar")->assertForbidden();
        $this->actingAs($docente)->delete("/informes/{$informe->id}")->assertForbidden();
    }
}
