<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnioEscolar extends Model
{
    protected $table = 'anios_escolares';

    protected $guarded = [];

    protected $casts = [
        'activo'           => 'boolean',
        'admision_abierta' => 'boolean',
        'admision_cierre'  => 'date',
    ];

    /**
     * Anio cuya campana de admision esta publicada en el sitio web.
     * La fecha de cierre, si existe, la caduca sola.
     */
    public static function campanaAdmision(): ?self
    {
        return static::where('admision_abierta', true)
            ->where(fn ($q) => $q->whereNull('admision_cierre')
                ->orWhereDate('admision_cierre', '>=', now()->toDateString()))
            ->orderByDesc('nombre')
            ->first();
    }

    public const TIPO_BIMESTRE = 'bimestre';
    public const TIPO_TRIMESTRE = 'trimestre';

    /** Cantidad de bimestres/trimestres segun la modalidad del anio. */
    public function cantidadEtapas(): int
    {
        return $this->tipo_periodo === self::TIPO_TRIMESTRE ? 3 : 4;
    }

    public function etiquetaEtapa(): string
    {
        return $this->tipo_periodo === self::TIPO_TRIMESTRE ? 'Trimestre' : 'Bimestre';
    }

    /**
     * Nombres de evaluacion (notas.periodo) que maneja el anio: una mensual
     * previa a cada bimestre/trimestre. Bimestres: Mensual 1, Bimestre 1,
     * Mensual 2, Bimestre 2, ... ; Trimestres: Mensual 1, Trimestre 1, ...
     */
    public static function evaluacionesPara(?string $tipo): array
    {
        $etapa = $tipo === self::TIPO_TRIMESTRE ? 'Trimestre' : 'Bimestre';
        $cantidad = $tipo === self::TIPO_TRIMESTRE ? 3 : 2;
        $lista = [];
        for ($i = 1; $i <= $cantidad; $i++) {
            $lista[] = 'Mensual ' . $i;
            $lista[] = $etapa . ' ' . $i;
        }

        return $lista;
    }

    public function evaluaciones(): array
    {
        return static::evaluacionesPara($this->tipo_periodo);
    }

    /** Union de evaluaciones de todos los tipos usados (para filtros sin anio). */
    public static function evaluacionesDe(?int $anioId): array
    {
        $anio = $anioId ? static::find($anioId) : null;

        return static::evaluacionesPara($anio?->tipo_periodo);
    }

    public function secciones(): HasMany
    {
        return $this->hasMany(Seccion::class);
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }

    public function deudas(): HasMany
    {
        return $this->hasMany(Deuda::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function bimestres(): HasMany
    {
        return $this->hasMany(Bimestre::class);
    }

    public function periodosAcademicos(): HasMany
    {
        return $this->hasMany(PeriodoAcademico::class);
    }

    public function politicaPago()
    {
        return $this->hasOne(PoliticaPago::class);
    }

    public function cronogramaPensiones(): HasMany
    {
        return $this->hasMany(CronogramaPension::class)->orderBy('mes');
    }
}
