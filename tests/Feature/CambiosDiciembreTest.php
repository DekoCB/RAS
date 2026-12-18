<?php

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\AsistenciaDocente;
use App\Models\Comunicado;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Incidencia;
use App\Models\PostulanteDocumento;
use App\Models\User;
use App\Services\HorarioModelo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CambiosDiciembreTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate($rol, 'web'));

        return $user;
    }

    public function test_comunicado_guarda_y_quita_imagenes(): void
    {
        Storage::fake('public');
        $admin = $this->usuario('SuperAdmin');

        $this->actingAs($admin)->post('/comunicados', [
            'titulo' => 'Reunión', 'tipo' => 'comunicado', 'destinatarios' => 'todos',
            'imagenes' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ])->assertSessionHasNoErrors();

        $c = Comunicado::firstOrFail();
        $this->assertCount(2, $c->imagenes);
        Storage::disk('public')->assertExists($c->imagenes[0]);

        $quitar = $c->imagenes[0];
        $this->actingAs($admin)->put("/comunicados/{$c->id}", [
            'titulo' => 'Reunión', 'tipo' => 'comunicado', 'destinatarios' => 'todos', 'quitar' => [$quitar],
        ])->assertSessionHasNoErrors();

        $this->assertCount(1, $c->fresh()->imagenes);
        Storage::disk('public')->assertMissing($quitar);
    }

    public function test_comunicado_rechaza_archivos_que_no_son_imagen(): void
    {
        Storage::fake('public');

        $this->actingAs($this->usuario('SuperAdmin'))->post('/comunicados', [
            'titulo' => 'X', 'tipo' => 'comunicado', 'destinatarios' => 'todos',
            'imagenes' => [UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('imagenes.0');
    }

    public function test_solo_el_administrador_modifica_o_elimina_incidencias(): void
    {
        $anio = AnioEscolar::create(['nombre' => '2026', 'fecha_inicio' => '2026-03-01', 'fecha_fin' => '2026-12-20', 'activo' => true]);
        $alumno = Estudiante::create(['dni' => '12345678', 'nombres' => 'Ana', 'apellidos' => 'Quispe']);
        $inc = Incidencia::create(['anio_escolar_id' => $anio->id, 'estudiante_id' => $alumno->id, 'fecha_reporte' => '2026-11-01',
            'estado' => 'abierta', 'tipo' => 'Conducta', 'gravedad' => 'Leve', 'descripcion' => 'Prueba']);

        $this->actingAs($this->usuario('Secretaria'))->put("/secretaria/incidencias/{$inc->id}", ['estado' => 'superado']);
        $this->assertSame('abierta', $inc->fresh()->estado);

        $this->actingAs($this->usuario('SuperAdmin'))->put("/admin-sistema/incidencias/{$inc->id}", ['estado' => 'reincidente'])->assertRedirect();
        $this->assertSame('reincidente', $inc->fresh()->estado);

        $this->actingAs($this->usuario('SuperAdmin'))->delete("/admin-sistema/incidencias/{$inc->id}")->assertRedirect();
        $this->assertNull(Incidencia::find($inc->id));
    }

    public function test_requisitos_incluyen_partida_y_conducta(): void
    {
        $this->assertArrayHasKey('partida_nacimiento', PostulanteDocumento::OBLIGATORIOS);
        $this->assertArrayHasKey('constancia_conducta', PostulanteDocumento::OBLIGATORIOS);
    }

    public function test_horario_modelo_arma_filas_por_hora(): void
    {
        $h = new \App\Models\Horario(['dia_semana' => 'Lunes', 'hora_inicio' => '13:10:00', 'hora_fin' => '13:55:00']);
        $filas = HorarioModelo::filas(collect([$h]), null, fn () => ['texto' => 'ALGEBRA']);

        $this->assertSame('01:10pm – 01:55pm', $filas[0]['hora']);
        $this->assertSame('ALGEBRA', $filas[0]['celdas']['Lunes'][0]['texto']);
    }

    public function test_se_puede_editar_un_anio_escolar_conservando_sus_periodos(): void
    {
        $admin = $this->usuario('SuperAdmin');
        $datos = [
            'nombre' => '2030', 'tipo_periodo' => 'bimestre', 'fecha_inicio' => '2030-01-01', 'fecha_fin' => '2030-12-31',
            'periodo_0_inicio' => '2030-01-01', 'periodo_0_fin' => '2030-02-28',
            'periodo_1_inicio' => '2030-03-01', 'periodo_1_fin' => '2030-06-30',
            'periodo_2_inicio' => '2030-08-01', 'periodo_2_fin' => '2030-12-31',
            'bimestre_1_inicio' => '2030-03-01', 'bimestre_1_fin' => '2030-05-31',
            'bimestre_2_inicio' => '2030-06-01', 'bimestre_2_fin' => '2030-08-31',
            'bimestre_3_inicio' => '2030-09-01', 'bimestre_3_fin' => '2030-10-31',
            'bimestre_4_inicio' => '2030-11-01', 'bimestre_4_fin' => '2030-12-31',
        ];
        $this->actingAs($admin)->post('/admin-sistema/anios-escolares', $datos)->assertSessionHasNoErrors();
        $anio = AnioEscolar::where('nombre', '2030')->firstOrFail();
        $idPeriodo1 = $anio->periodosAcademicos()->where('orden', 1)->value('id');

        $this->actingAs($admin)->get('/admin-sistema/anios-escolares')->assertOk()->assertSee('Editar');

        $cambios = ['nombre' => '2030-B', 'periodo_1_fin' => '2030-07-15', 'bimestre_2_inicio' => '2030-06-01'] + $datos;
        $this->actingAs($admin)->put("/admin-sistema/anios-escolares/{$anio->id}", $cambios)->assertSessionHasNoErrors();

        $anio->refresh();
        $this->assertSame('2030-B', $anio->nombre);
        $periodo = $anio->periodosAcademicos()->where('orden', 1)->first();
        $this->assertSame($idPeriodo1, $periodo->id);
        $this->assertStringStartsWith('2030-07-15', (string) $periodo->fecha_fin);
        $this->assertSame('2030-B-1', $periodo->codigo);
        $this->assertCount(4, $anio->bimestres);

        $trimestres = ['tipo_periodo' => 'trimestre', 'bimestre_4_inicio' => null, 'bimestre_4_fin' => null] + $cambios;
        $this->actingAs($admin)->put("/admin-sistema/anios-escolares/{$anio->id}", $trimestres)->assertSessionHasNoErrors();
        $this->assertCount(3, $anio->fresh()->bimestres);
    }

    public function test_asistencia_docente_calcula_minutos_de_tardanza_y_consolidado(): void
    {
        $admin = $this->usuario('SuperAdmin');
        $anio = AnioEscolar::create(['nombre' => '2031', 'fecha_inicio' => '2031-03-01', 'fecha_fin' => '2031-12-20', 'activo' => true]);
        $docente = Docente::create(['nombres' => 'Luis', 'apellidos' => 'Mamani', 'dni' => '11112222']);
        $hoy = now('America/Lima')->toDateString();
        // 12:45 UTC = 07:45 en Lima: 15 minutos despues del limite de 07:30.
        $entrada = AsistenciaDocente::create(['anio_escolar_id' => $anio->id, 'docente_id' => $docente->id, 'fecha' => $hoy, 'tipo' => 'ENTRADA']);
        $entrada->forceFill(['created_at' => now('UTC')->setTimeFromTimeString('12:45:00')])->save();

        $this->actingAs($admin)->post('/admin-sistema/asistencias-docentes/limite', ['hora_limite_entrada' => '07:30'])->assertSessionHasNoErrors();

        $this->actingAs($admin)->get('/admin-sistema/asistencias-docentes')->assertOk()->assertSee('+15 min');
        $this->actingAs($admin)->get('/admin-sistema/asistencias-docentes/consolidado')->assertOk()->assertSee('Mamani')->assertSee('15');
        $this->actingAs($admin)->get('/admin-sistema/asistencias-docentes/consolidado/excel')->assertOk();

        $this->actingAs($admin)->post('/admin-sistema/asistencias-docentes/limite', ['hora_limite_entrada' => '08:00']);
        $this->actingAs($admin)->get('/admin-sistema/asistencias-docentes')->assertSee('A tiempo');
    }

    public function test_el_docente_ve_y_abre_los_comunicados_y_el_auxiliar_los_envia(): void
    {
        $auxiliar = $this->usuario('Auxiliar');
        $docente = $this->usuario('Docente');
        foreach (['incidencia.ver', 'incidencia.crear'] as $permiso) {
            Role::findByName('Auxiliar', 'web')->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permiso, 'web'));
        }

        $this->actingAs($auxiliar)->post('/comunicados', ['titulo' => 'Reunion urgente', 'contenido' => 'Sala de profesores', 'tipo' => 'comunicado', 'destinatarios' => 'docentes'])->assertSessionHasNoErrors();
        $this->actingAs($auxiliar)->post('/comunicados', ['titulo' => 'A todos', 'tipo' => 'comunicado', 'destinatarios' => 'todos'])->assertSessionHasErrors('destinatarios');
        $c = Comunicado::firstOrFail();
        $this->actingAs($auxiliar)->get('/comunicados')->assertOk();
        $this->actingAs($auxiliar)->get('/auxiliar/incidencias')->assertOk();

        $this->assertSame(1, Comunicado::sinLeer($docente)->count());
        $this->assertSame('Reunion urgente', \App\Services\AlertasEstudiante::paraPersonal($docente)[0]['titulo']);
        $this->actingAs($docente)->get('/avisos')->assertOk()->assertSee('Reunion urgente');
        $this->actingAs($docente)->get("/avisos/{$c->id}")->assertOk()->assertSee('Sala de profesores');
        $this->assertSame(0, Comunicado::sinLeer($docente)->count());

        $this->actingAs($this->usuario('Secretaria'))->get('/avisos')->assertOk();
        $this->actingAs($this->usuario('Estudiante'))->get('/avisos')->assertForbidden();
    }

    public function test_el_alumno_guarda_su_talla_y_peso(): void
    {
        $user = $this->usuario('Estudiante');
        $alumno = Estudiante::create(['user_id' => $user->id, 'dni' => '55556666', 'nombres' => 'Eva', 'apellidos' => 'Ramos']);

        $this->actingAs($user)->post('/estudiante/medidas', ['talla' => 1.35, 'peso' => 32])->assertSessionHasErrors('talla');
        $this->actingAs($user)->post('/estudiante/medidas', ['talla' => 135, 'peso' => 32.5])->assertSessionHasNoErrors();
        $this->assertSame(135, (int) $alumno->fresh()->talla_cm);
        $this->assertSame(32.5, (float) $alumno->fresh()->peso_kg);
        $this->actingAs($user)->get('/estudiante/dashboard')->assertOk()->assertSee('Mi talla y peso');
        $this->actingAs($this->usuario('Director'))->get('/medidas')->assertOk();
    }
}
