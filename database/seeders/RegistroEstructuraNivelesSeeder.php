<?php

namespace Database\Seeders;

use App\Models\Competencia;
use App\Models\Curso;
use Illuminate\Database\Seeder;

/**
 * Competencias y capacidades del registro auxiliar para Inicial y Secundaria (basadas en el Curriculo Nacional).
 * Solo crea las de cursos que aun no tienen competencias en ese nivel; Primaria sale del Excel del colegio (RegistroEstructuraSeeder).
 */
class RegistroEstructuraNivelesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Inicial' => $this->inicial(), 'Secundaria' => $this->secundaria()] as $nivel => $cursos) {
            foreach ($cursos as $nombre => $competencias) {
                $curso = Curso::where('nombre', $nombre)->first();
                if (! $curso || Competencia::where('curso_id', $curso->id)->where('nivel', $nivel)->exists()) {
                    continue;
                }
                foreach ($competencias as $i => [$titulo, $capacidades]) {
                    $k = Competencia::create(['curso_id' => $curso->id, 'nivel' => $nivel, 'orden' => $i + 1, 'nombre' => $titulo]);
                    foreach ($capacidades as $j => $cap) {
                        $k->capacidades()->create(['orden' => $j + 1, 'nombre' => $cap]);
                    }
                }
            }
        }
    }

    private function inicial(): array
    {
        return [
            'Comunicacion' => [
                ['Se comunica oralmente en su lengua materna', ['Obtiene informacion del texto oral', 'Infiere e interpreta informacion', 'Adecua y organiza sus ideas', 'Interactua con otras personas']],
                ['Lee diversos tipos de textos escritos', ['Obtiene informacion del texto escrito', 'Infiere e interpreta el texto', 'Reflexiona sobre el contenido']],
                ['Escribe diversos tipos de textos', ['Adecua el texto a la situacion', 'Organiza y desarrolla las ideas', 'Utiliza convenciones del lenguaje escrito']],
            ],
            'Matematica' => [
                ['Resuelve problemas de cantidad', ['Traduce cantidades a expresiones numericas', 'Comunica su comprension sobre los numeros', 'Usa estrategias de conteo y calculo']],
                ['Resuelve problemas de forma, movimiento y localizacion', ['Modela objetos con formas geometricas', 'Comunica su comprension sobre las formas', 'Usa estrategias para orientarse en el espacio']],
            ],
            'Personal Social' => [
                ['Construye su identidad', ['Se valora a si mismo', 'Autorregula sus emociones']],
                ['Convive y participa democraticamente', ['Interactua con todas las personas', 'Participa en acciones que promueven el bienestar comun']],
            ],
            'Ciencia y Tecnologia' => [
                ['Indaga mediante metodos cientificos', ['Problematiza situaciones', 'Diseña estrategias para hacer indagacion', 'Genera y registra datos', 'Analiza datos e informacion']],
                ['Explica el mundo fisico basandose en conocimientos', ['Comprende y usa conocimientos sobre los seres vivos, materia y energia', 'Evalua las implicancias del saber cientifico']],
            ],
            'Educacion Fisica' => [['Se desenvuelve de manera autonoma a traves de su motricidad', ['Comprende su cuerpo', 'Se expresa corporalmente']]],
            'Ingles' => [['Se comunica oralmente en ingles', ['Comprende vocabulario y frases basicas', 'Expresa ideas simples', 'Participa en dialogos cortos']]],
            'Computacion' => [['Se desenvuelve en entornos virtuales', ['Maneja el equipo y sus herramientas', 'Crea objetos virtuales sencillos']]],
            'Razonamiento Matematico' => [['Resuelve problemas de logica y razonamiento', ['Reconoce patrones y secuencias', 'Clasifica y ordena', 'Resuelve situaciones problematicas']]],
            'Razonamiento Verbal' => [['Comprende y usa el vocabulario', ['Relaciona palabras e imagenes', 'Completa oraciones y secuencias']]],
            'Grafomotricidad' => [['Desarrolla la coordinacion visomotriz', ['Realiza trazos y grafismos', 'Controla el espacio y la presion del lapiz']]],
        ];
    }

    private function secundaria(): array
    {
        $mate = fn (string $tema) => [['Resuelve problemas de ' . $tema, ['Traduce datos y condiciones', 'Comunica su comprension', 'Usa estrategias y procedimientos', 'Argumenta afirmaciones']]];
        $lengua = fn (string $foco) => [
            ['Se comunica oralmente en su lengua materna', ['Obtiene e infiere informacion', 'Adecua y organiza sus ideas', 'Interactua estrategicamente']],
            ['Lee diversos tipos de textos escritos', ['Obtiene informacion del texto', 'Infiere e interpreta el texto', 'Reflexiona y evalua ' . $foco]],
            ['Escribe diversos tipos de textos', ['Adecua el texto a la situacion', 'Organiza y desarrolla las ideas', 'Utiliza convenciones del lenguaje']],
        ];

        return [
            'Algebra' => $mate('regularidad, equivalencia y cambio'),
            'Aritmetica' => $mate('cantidad'),
            'Geometria' => $mate('forma, movimiento y localizacion'),
            'Trigonometria' => $mate('forma, movimiento y localizacion'),
            'Razonamiento Matematico' => $mate('logica y razonamiento'),
            'Lenguaje' => $lengua('la forma y el contenido'),
            'Literatura' => $lengua('el contexto literario'),
            'Razonamiento Verbal' => $lengua('el vocabulario y la coherencia'),
            'Historia' => [
                ['Construye interpretaciones historicas', ['Interpreta criticamente fuentes diversas', 'Comprende el tiempo historico', 'Elabora explicaciones sobre procesos historicos']],
                ['Gestiona responsablemente el espacio y el ambiente', ['Comprende las relaciones entre elementos naturales y sociales', 'Genera acciones para conservar el ambiente']],
            ],
            'Geografia y Economia' => [
                ['Gestiona responsablemente el espacio y el ambiente', ['Comprende las relaciones entre elementos naturales y sociales', 'Maneja fuentes de informacion para comprender el espacio', 'Genera acciones para conservar el ambiente']],
                ['Gestiona responsablemente los recursos economicos', ['Comprende las relaciones entre los elementos del sistema economico', 'Toma decisiones economicas y financieras']],
            ],
            'D.P.C.C.' => [
                ['Construye su identidad', ['Se valora a si mismo', 'Autorregula sus emociones', 'Reflexiona y argumenta eticamente']],
                ['Convive y participa democraticamente', ['Interactua con todas las personas', 'Construye normas y asume acuerdos', 'Participa en acciones que promueven el bienestar comun']],
            ],
            'Psicologia' => [['Construye su identidad', ['Se valora a si mismo', 'Autorregula sus emociones', 'Vive su sexualidad de manera integral']]],
            'Religion y Tutoria' => [['Construye su identidad como persona humana, amada por Dios', ['Conoce a Dios y asume su identidad religiosa', 'Cultiva y valora las manifestaciones religiosas']]],
            'Ciencia y Tecnologia' => [
                ['Indaga mediante metodos cientificos', ['Problematiza situaciones', 'Diseña estrategias para hacer indagacion', 'Genera y registra datos', 'Analiza datos e informacion', 'Evalua y comunica el proceso']],
                ['Explica el mundo fisico basandose en conocimientos', ['Comprende y usa conocimientos sobre los seres vivos, materia y energia', 'Evalua las implicancias del saber cientifico']],
            ],
            'Fisica' => [['Explica el mundo fisico basandose en conocimientos', ['Comprende conceptos y leyes fisicas', 'Resuelve problemas aplicando formulas', 'Evalua las implicancias del saber cientifico']]],
            'Ingles' => [
                ['Se comunica oralmente en ingles', ['Obtiene informacion del texto oral', 'Adecua y organiza ideas', 'Interactua con otras personas']],
                ['Lee y escribe diversos textos en ingles', ['Obtiene informacion del texto escrito', 'Organiza y desarrolla ideas', 'Utiliza convenciones del lenguaje']],
            ],
            'Educacion Fisica' => [
                ['Se desenvuelve de manera autonoma a traves de su motricidad', ['Comprende su cuerpo', 'Se expresa corporalmente']],
                ['Asume una vida saludable', ['Comprende las relaciones entre actividad fisica y salud', 'Incorpora practicas que mejoran su calidad de vida']],
            ],
            'Computacion' => [['Se desenvuelve en entornos virtuales generados por las TIC', ['Personaliza entornos virtuales', 'Gestiona informacion del entorno virtual', 'Crea objetos virtuales en diversos formatos']]],
            'Arte' => [
                ['Aprecia de manera critica manifestaciones artistico-culturales', ['Percibe manifestaciones artistico-culturales', 'Contextualiza manifestaciones artistico-culturales', 'Reflexiona creativa y criticamente']],
                ['Crea proyectos desde los lenguajes artisticos', ['Explora y experimenta los lenguajes del arte', 'Aplica procesos creativos', 'Evalua y socializa sus procesos y proyectos']],
            ],
        ];
    }
}
