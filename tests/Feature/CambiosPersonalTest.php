<?php

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\Estudiante;
use App\Models\GaleriaCarpeta;
use App\Models\SolicitudPermiso;
use App\Models\User;
use App\Services\AlertasEstudiante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CambiosPersonalTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate($rol, 'web'));

        return $user;
    }

    public function test_cumpleanos_se_llena_en_el_perfil_y_avisa_al_personal(): void
    {
        $docente = $this->usuario('Docente');
        $this->actingAs($docente)->get('/mi-perfil')->assertOk()->assertSee('Mi cumpleaños');
        $this->actingAs($docente)->post('/mi-perfil/cumpleanos', ['fecha_nacimiento' => now('America/Lima')->subYears(30)->toDateString()])->assertSessionHasNoErrors();

        $secretaria = $this->usuario('Secretaria');
        $admin = $this->usuario('SuperAdmin');
        Role::findByName('SuperAdmin', 'web')->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('documento.ver', 'web'));
        $this->actingAs($admin)->get('/documentos/cumpleanos')->assertOk()->assertSee($docente->name);
        $this->assertSame('Hoy es cumpleaños de ' . $docente->name, AlertasEstudiante::paraPersonal($secretaria)[0]['titulo']);
        $this->actingAs($secretaria)->get('/avisos')->assertOk()->assertSee('Hoy es cumpleaños de');
        $this->actingAs($this->usuario('Estudiante'))->post('/mi-perfil/cumpleanos', ['fecha_nacimiento' => '2000-01-01'])->assertForbidden();
    }

    public function test_el_docente_pide_permiso_y_direccion_responde(): void
    {
        Storage::fake('local');
        $docente = $this->usuario('Docente');
        $director = $this->usuario('Director');
        $this->actingAs($docente)->post('/solicitudes-permiso', ['desde' => '2026-12-21', 'hasta' => '2026-12-21', 'motivo' => 'Cita medica', 'adjunto' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();
        $s = SolicitudPermiso::firstOrFail();
        $this->actingAs($docente)->patch("/solicitudes-permiso/{$s->id}", ['estado' => 'aprobado'])->assertForbidden();
        $this->actingAs($this->usuario('Docente'))->get("/solicitudes-permiso/{$s->id}/adjunto")->assertForbidden();
        $this->actingAs($director)->get('/solicitudes-permiso')->assertOk()->assertSee('Cita medica');
        $this->actingAs($director)->patch("/solicitudes-permiso/{$s->id}", ['estado' => 'aprobado'])->assertSessionHasNoErrors();
        $this->assertSame('aprobado', $s->fresh()->estado);
        $this->actingAs($docente)->get('/solicitudes-permiso')->assertOk()->assertSee('Aprobado por');
    }

    public function test_galeria_es_solo_para_el_personal(): void
    {
        Storage::fake('local');
        $docente = $this->usuario('Docente');
        $this->actingAs($docente)->post('/galeria', ['nombre' => 'Aniversario'])->assertSessionHasNoErrors();
        $carpeta = GaleriaCarpeta::firstOrFail();
        $this->actingAs($docente)->post("/galeria/{$carpeta->id}", ['fotos' => [UploadedFile::fake()->image('a.jpg', 3000, 2000)]])->assertSessionHasNoErrors();
        $foto = $carpeta->fotos()->firstOrFail();
        Storage::disk('local')->assertExists($foto->ruta);
        $this->actingAs($docente)->get('/galeria')->assertOk()->assertSee('Aniversario');
        $this->actingAs($docente)->get("/galeria/{$carpeta->id}")->assertOk();
        $this->actingAs($this->usuario('Secretaria'))->delete("/galeria/foto/{$foto->id}")->assertForbidden();
        $this->actingAs($this->usuario('Estudiante'))->get("/galeria/foto/{$foto->id}")->assertForbidden();
        $this->actingAs($this->usuario('Director'))->delete("/galeria/{$carpeta->id}")->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($foto->ruta);
    }

    public function test_horarios_opcionales_y_consulta_para_auxiliar_y_secretaria(): void
    {
        $admin = $this->usuario('SuperAdmin');
        $this->actingAs($admin)->post('/admin-sistema/asistencias-docentes/limite', ['hora_limite_entrada' => '', 'hora_limite_salida' => '14:30'])->assertSessionHasNoErrors();
        $this->assertNull(DB::table('personal_config')->value('hora_limite_entrada'));
        $this->assertSame('14:30:00', DB::table('personal_config')->value('hora_limite_salida'));
        $this->actingAs($admin)->get('/admin-sistema/asistencias-docentes')->assertOk()->assertSee('Hora de salida');

        foreach (['Auxiliar', 'Secretaria'] as $rol) {
            $u = $this->usuario($rol);
            $this->actingAs($u)->get('/asistencia-docente')->assertOk()->assertDontSee('Guardar horarios');
            $this->actingAs($u)->get('/asistencia-docente/consolidado')->assertOk();
            $this->actingAs($u)->post('/admin-sistema/asistencias-docentes/limite', [])->assertForbidden();
        }
        $this->actingAs($this->usuario('Docente'))->get('/asistencia-docente')->assertForbidden();
    }

    public function test_direccion_consulta_las_notas(): void
    {
        AnioEscolar::create(['nombre' => '2026', 'activo' => true, 'fecha_inicio' => '2026-03-01', 'fecha_fin' => '2026-12-20']);
        $this->actingAs($this->usuario('SuperAdmin'))->get('/notas-docentes')->assertOk()->assertSee('solo para consulta');
        $this->actingAs($this->usuario('Docente'))->get('/notas-docentes')->assertForbidden();
    }

    public function test_la_asistencia_usa_la_seccion_elegida_y_no_la_ultima_de_la_lista(): void
    {
        $anio = AnioEscolar::create(['nombre' => '2026', 'activo' => true, 'fecha_inicio' => '2026-03-01', 'fecha_fin' => '2026-12-20']);
        $grado = \App\Models\Grado::create(['nombre' => '1ro', 'nivel' => 'Secundaria', 'orden' => 1]);
        [$a, $b] = collect(['A', 'B'])->map(fn ($n) => \App\Models\Seccion::create(['nombre' => $n, 'grado_id' => $grado->id, 'anio_escolar_id' => $anio->id]))->all();
        $alumno = Estudiante::create(['dni' => '11112222', 'nombres' => 'Ana', 'apellidos' => 'Quispe']);
        \App\Models\Matricula::create(['estudiante_id' => $alumno->id, 'anio_escolar_id' => $anio->id, 'grado_id' => $grado->id, 'seccion_id' => $a->id, 'estado' => 'activa', 'fecha_matricula' => '2026-03-01']);
        $auxiliar = $this->usuario('Auxiliar');
        foreach (['asistencia.ver', 'asistencia.registrar'] as $permiso) {
            Role::findByName('Auxiliar', 'web')->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permiso, 'web'));
        }

        $this->actingAs($auxiliar)->get("/auxiliar/asistencias/create?seccion_id={$a->id}")->assertOk()
            ->assertSee('name="seccion_id" value="' . $a->id . '"', false);
        $this->actingAs($auxiliar)->post('/auxiliar/asistencias', ['anio_escolar_id' => $anio->id, 'seccion_id' => $b->id, 'fecha' => '2026-12-18',
            'asistencias' => [['estudiante_id' => $alumno->id, 'estado' => 'presente']]])->assertSessionHasErrors('seccion_id');
        $this->assertSame(0, DB::table('asistencias')->count());
    }
}
