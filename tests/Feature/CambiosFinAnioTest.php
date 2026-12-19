<?php

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\Asistencia;
use App\Models\Comunicado;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Models\User;
use App\Services\AlertasEstudiante;
use App\Services\Justificaciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CambiosFinAnioTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol, array $permisos = []): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate($rol, 'web'));
        foreach ($permisos as $p) {
            $user->givePermissionTo(Permission::findOrCreate($p, 'web'));
        }

        return $user;
    }

    private function colegio(): array
    {
        $anio = AnioEscolar::create(['nombre' => '2026', 'activo' => true, 'fecha_inicio' => '2026-03-01', 'fecha_fin' => '2026-12-31']);
        foreach (['Director', 'Secretaria', 'Auxiliar'] as $rol) {
            Role::findOrCreate($rol, 'web');
        }
        $docente = $this->usuario('Docente', ['asistencia.registrar']);
        $filas = [];
        foreach (['Primaria', 'Secundaria'] as $i => $nivel) {
            $grado = Grado::create(['nombre' => "G {$nivel}", 'nivel' => $nivel, 'orden' => $i + 1]);
            $seccion = Seccion::create(['nombre' => 'A', 'grado_id' => $grado->id, 'anio_escolar_id' => $anio->id]);
            DB::table('seccion_cotutores')->insert(['seccion_id' => $seccion->id, 'user_id' => $docente->id]);
            $user = $this->usuario('Estudiante');
            $alumno = Estudiante::create(['user_id' => $user->id, 'dni' => '7000000' . $i, 'nombres' => "Alumno {$nivel}", 'apellidos' => 'Quispe']);
            Matricula::create(['estudiante_id' => $alumno->id, 'anio_escolar_id' => $anio->id, 'grado_id' => $grado->id, 'seccion_id' => $seccion->id, 'estado' => 'activa', 'fecha_matricula' => '2026-03-01']);
            $falta = Asistencia::create(['anio_escolar_id' => $anio->id, 'seccion_id' => $seccion->id, 'estudiante_id' => $alumno->id, 'fecha' => '2026-12-01',
                'estado' => 'ausente', 'justificacion_estado' => 'pendiente', 'justificacion_motivo' => "Motivo de {$nivel}", 'registrado_por' => $docente->id]);
            $filas[$nivel] = compact('seccion', 'user', 'alumno', 'falta');
        }

        return [$anio, $docente, $filas];
    }

    public function test_el_docente_no_ve_las_justificaciones_de_secundaria(): void
    {
        [, $docente, $f] = $this->colegio();
        $f['Secundaria']['falta']->update(['justificacion_destinatario_id' => $docente->id]);

        $this->actingAs($docente)->get('/justificaciones')->assertOk()->assertSee('Motivo de Primaria')->assertDontSee('Motivo de Secundaria');
        $this->actingAs($docente)->post(route('justificaciones.resolver', $f['Secundaria']['falta']), ['accion' => 'aprobar'])->assertForbidden();
        $this->actingAs($docente)->get('/justificaciones/' . $f['Secundaria']['falta']->id . '/archivo')->assertForbidden();
        $this->actingAs($this->usuario('Auxiliar'))->get('/justificaciones')->assertOk()->assertSee('Motivo de Secundaria');

        $this->assertNotContains($docente->id, Justificaciones::destinatarios($f['Secundaria']['seccion'])->pluck('id')->all());
        $this->assertContains($docente->id, Justificaciones::destinatarios($f['Primaria']['seccion'])->pluck('id')->all());
    }

    public function test_el_alumno_ya_matriculado_para_el_proximo_anio_usa_la_seccion_actual(): void
    {
        [, $docente, $f] = $this->colegio();
        $siguiente = AnioEscolar::create(['nombre' => '2027', 'activo' => false, 'fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-12-20']);
        $seccion = $f['Secundaria']['seccion'];
        Matricula::create(['estudiante_id' => $f['Primaria']['alumno']->id, 'anio_escolar_id' => $siguiente->id, 'grado_id' => $seccion->grado_id, 'seccion_id' => $seccion->id, 'estado' => 'activa', 'fecha_matricula' => '2026-12-01']);

        $this->actingAs($f['Primaria']['user'])->get('/estudiante/asistencias')->assertOk()
            ->assertViewHas('destinatarios', fn ($d) => collect($d)->flatten()->pluck('id')->contains($docente->id));
    }

    public function test_el_docente_marca_permiso(): void
    {
        [$anio, $docente, $f] = $this->colegio();

        $this->actingAs($docente)->post(route('docente.asistencias.store'), [
            'anio_escolar_id' => $anio->id, 'seccion_id' => $f['Primaria']['seccion']->id, 'fecha' => '2026-12-02',
            'asistencias' => [['estudiante_id' => $f['Primaria']['alumno']->id, 'estado' => 'permiso']],
        ])->assertSessionHasNoErrors()->assertRedirect(route('docente.asistencias.index'));

        $registro = Asistencia::whereDate('fecha', '2026-12-02')->firstOrFail();
        $this->assertSame('ausente', $registro->estado);
        $this->assertSame('Permiso', $registro->etiquetaDetallada());
        $this->assertFalse($registro->puedeJustificar());
    }

    public function test_la_ventana_solo_muestra_lo_designado_y_una_sola_vez(): void
    {
        [, , $f] = $this->colegio();
        $alumno = $f['Primaria']['user'];
        $admin = $this->usuario('SuperAdmin');

        $this->actingAs($admin)->post(route('comunicados.store'), ['titulo' => 'Clausura', 'tipo' => 'comunicado', 'destinatarios' => 'estudiantes',
            'activo' => 1, 'emergente' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '13:00'])->assertSessionHasNoErrors();
        Comunicado::create(['titulo' => 'Comun', 'tipo' => 'comunicado', 'destinatarios' => 'estudiantes', 'activo' => true, 'importante' => true]);
        $designado = Comunicado::where('titulo', 'Clausura')->firstOrFail();

        $this->assertSame('08:00 – 13:00', $designado->horario());
        $this->assertSame(['Clausura'], array_column(AlertasEstudiante::emergentes($alumno), 'titulo'));
        $tarjetas = array_column(AlertasEstudiante::tarjetas($alumno, true), 'titulo');
        $this->assertContains('Comun', $tarjetas);
        $this->assertNotContains('Clausura', $tarjetas);

        $comun = Comunicado::where('titulo', 'Comun')->value('id');
        $this->actingAs($alumno)->postJson(route('avisos-vistos'), ['claves' => ['comunicado:' . $designado->id, 'comunicado:' . $comun, 'otra cosa']])->assertNoContent();

        $this->assertSame([], AlertasEstudiante::emergentes($alumno));
        $this->assertNotContains('Comun', array_column(AlertasEstudiante::tarjetas($alumno, true), 'titulo'));
        $this->assertSame(2, DB::table('avisos_vistos')->count());
    }

    public function test_el_rol_de_modulo_no_ve_caja_ni_cobranza(): void
    {
        $this->colegio();
        $comedor = $this->usuario('Comedor', ['comedor.ver', 'comedor.registrar']);

        $this->actingAs($comedor)->get(route('comedor.index'))->assertOk()
            ->assertSee('f_nivel')->assertSee('G Secundaria')
            ->assertSee('Comedor R.A.S')->assertDontSee('Cobranza')->assertDontSee('Tesorería')->assertDontSee('Credenciales');
        $this->actingAs($comedor)->get(route('perfil.mio'))->assertOk()->assertDontSee('Cobranza');
    }

    public function test_la_clave_cambiada_por_el_usuario_queda_disponible_para_el_administrador(): void
    {
        $user = $this->usuario('Docente');

        $this->actingAs($user)->put(route('password.update'), ['current_password' => 'password', 'password' => 'MiClave2026x', 'password_confirmation' => 'MiClave2026x'])
            ->assertSessionHasNoErrors();

        $this->assertSame('MiClave2026x', $user->fresh()->claveVisible());
    }
}
