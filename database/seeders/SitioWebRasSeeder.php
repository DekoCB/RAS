<?php

namespace Database\Seeders;

use App\Models\Institucion;
use App\Models\Noticia;
use Illuminate\Database\Seeder;

/**
 * Contacto oficial y noticias iniciales del sitio web, tomados de la pagina de
 * Facebook y de los afiches 2027 del colegio. Se puede repetir sin duplicar.
 */
class SitioWebRasSeeder extends Seeder
{
    public function run(): void
    {
        $inst = Institucion::actual();
        $inst->forceFill([
            'ciudad' => 'Juliaca',
            'direccion' => 'Av. Normal N.º 545, Urb. Las Mercedes, Juliaca – San Román – Puno',
            'referencia_direccion' => 'A media cuadra del mercado Las Mercedes',
            'telefono_central' => '956 763 778',
            'telefono_secundaria' => null,
            'telefono_adicional' => null,
            'whatsapp' => '956 763 778',
            'email' => 'colegioreal_juliaca@hotmail.com',
            'horario_atencion' => 'Lunes a viernes, de 8:00 a. m. a 2:00 p. m.',
            'instagram_url' => 'https://www.instagram.com/realamericanschooloficial',
            'tiktok_url' => 'https://www.tiktok.com/@realamericanschool',
            'facebook_url' => 'https://www.facebook.com/RealAmericanSchool',
            'messenger_url' => 'https://m.me/RealAmericanSchool',
            'mapa_imagen' => 'images/noticias/ubicacion-mapa.webp',
        ])->save();

        // El colegio funciona en una sola sede (Juliaca). Los locales que venian cargados eran del
        // repositorio original: se reemplazan por la sede real y los demas quedan inactivos.
        $primera = \Illuminate\Support\Facades\DB::table('sedes')->orderBy('id')->first();
        $sede = [
            'nombre' => 'Sede Juliaca', 'direccion' => 'Av. Normal N.º 545, Urb. Las Mercedes', 'referencia' => 'Sede principal',
            'telefono' => '956 763 778', 'niveles' => json_encode(['Inicial', 'Primaria', 'Secundaria']), 'activo' => 1, 'orden' => 1, 'updated_at' => now(),
        ];
        if ($primera) {
            \Illuminate\Support\Facades\DB::table('sedes')->where('id', $primera->id)->update($sede);
            \Illuminate\Support\Facades\DB::table('sedes')->where('id', '!=', $primera->id)->update(['activo' => 0]);
        } else {
            \Illuminate\Support\Facades\DB::table('sedes')->insert($sede + ['created_at' => now()]);
        }

        // Horarios de ingreso y salida segun los cuadros de horario oficiales
        foreach (['Inicial' => ['08:30', '13:00'], 'Primaria' => ['07:45', '13:30'], 'Secundaria' => ['07:30', '14:00']] as $nivel => [$ingreso, $salida]) {
            \Illuminate\Support\Facades\DB::table('horarios_institucionales')->where('nivel', $nivel)->whereNull('grado_id')->update([
                'hora_ingreso' => $ingreso . ':00', 'hora_salida' => $salida . ':00', 'almuerzo_inicio' => null, 'almuerzo_fin' => null, 'updated_at' => now(),
            ]);
        }

        $noticias = [
            ['Matrículas abiertas 2027', 'Admisión', 'Inicial, Primaria y Secundaria. Vacantes limitadas: asegura hoy su lugar para el 2027.',
                "Matrículas abiertas 2027 en Inicial (3, 4 y 5 años), Primaria (1.º a 6.º) y Secundaria (1.º a 5.º).\nFormación integral, docentes calificados y acompañamiento permanente en cada etapa. Vacantes limitadas.\nInformes e inscripciones por WhatsApp o en nuestra sede de Juliaca.",
                'matriculas-2027-banner', '2026-12-01', true],
            ['Convocatoria docente 2027', 'Convocatoria', 'Buscamos nuevos talentos para educar en todas las áreas y niveles.',
                "Súmate a nuestro equipo. Convocatoria 2027 en todas las áreas y niveles: Inicial, Primaria y Secundaria.\nRequisitos: título universitario y/o pedagógico, experiencia profesional en su área y/o nivel, competencias pedagógicas y digitales, responsabilidad y trabajo en equipo, CV documentado y proactividad.\nEnvía tu CV a colegioreal_juliaca@hotmail.com o por WhatsApp al 956 763 778.",
                'convocatoria-docente-2027', '2026-12-02', false],
            ['Formación integral y excelencia académica', 'Admisión', 'Educación con valores y excelencia académica. Admisión 2027 abierta.',
                "Educación con valores, docentes calificados y acompañamiento permanente. Proceso de matrícula disponible para Inicial, Primaria y Secundaria.",
                'matriculas-2027-formacion-integral', '2026-11-28', false],
            ['Inglés y comunicación', 'Programas', 'Fortalecemos el idioma inglés y la comunicación en Inicial, Primaria y Secundaria.',
                "Nuestros estudiantes desarrollan habilidades de comunicación e inglés desde Inicial hasta Secundaria.",
                'ingles-y-comunicacion', '2026-11-25', false],
            ['Crea y emprende', 'Programas', 'Ciencia, tecnología y emprendimiento para estudiantes creativos.',
                "Proyectos de ciencia, tecnología y emprendimiento que despiertan la creatividad y el espíritu emprendedor.",
                'crea-y-emprende', '2026-11-22', false],
            ['Excelencia académica, ciencia, deportes y arte', 'Programas', 'Excelencia académica, ciencia y tecnología, deportes, danza y arte, estudiantina y valores.',
                "En Real American School formamos de manera integral: excelencia académica, ciencia y tecnología, deportes, danza y arte, estudiantina y sikuris, y valores y disciplina.",
                'matriculas-2027-excelencia', '2026-11-20', false],
            ['Campeones en ciencias', 'Logros', 'Nuestros estudiantes demuestran talento, curiosidad y capacidad de investigación.',
                "Nuestros estudiantes demuestran su talento, curiosidad y capacidad de investigación en cada desafío.",
                'campeones-en-ciencias', '2026-11-15', false],
            ['Campeones en matemáticas', 'Logros', 'Con esfuerzo, dedicación y trabajo en equipo se alcanzan grandes resultados.',
                "Demostramos que con esfuerzo, dedicación y trabajo en equipo se alcanzan grandes resultados.",
                'campeones-en-matematicas', '2026-11-10', false],
            ['Concurso de Danzas Nacionales «Kuska» — IX aniversario', 'Eventos', 'Jornada de tradición, música y color por el IX aniversario, el 9 de octubre de 2026.',
                "El 9 de octubre de 2026 vivimos el Concurso de Danzas Nacionales «Kuska» por el IX aniversario de Real American School.\nNuestros estudiantes de Inicial, Primaria y Secundaria mostraron su talento, identidad cultural y entusiasmo a través de las danzas de nuestro Perú.",
                'concurso-danzas-kuska', '2026-10-09', false],
        ];

        foreach ($noticias as $i => [$titulo, $categoria, $resumen, $contenido, $imagen, $fecha, $destacada]) {
            Noticia::updateOrCreate(['titulo' => $titulo], [
                'categoria' => $categoria, 'resumen' => $resumen, 'contenido' => $contenido,
                'imagen' => 'images/noticias/' . $imagen . '.webp', 'fecha' => $fecha, 'destacada' => $destacada,
                'activo' => true, 'orden' => $i,
            ]);
        }
    }
}
