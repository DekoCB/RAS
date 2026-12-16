<?php

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\Comunicado;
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
}
