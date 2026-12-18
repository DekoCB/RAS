<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @method bool hasRole(string|array $roles, ?string $guard = null)
 * @method bool hasAnyRole(string|array $roles)
 * @method bool hasAllRoles(string|array $roles)
 * @method bool hasPermissionTo(string $permission, ?string $guardName = null)
 * @method bool hasAnyPermission(string|array $permissions)
 */

class User extends Authenticatable
{
    /** De la A a la Z por apellidos: los toma de la ficha de docente o de estudiante; si no hay, de las dos ultimas palabras del nombre. */
    public function scopeOrdenApellidos($query)
    {
        return $query->orderByRaw("COALESCE((SELECT d.apellidos FROM docentes d WHERE d.user_id = users.id LIMIT 1), (SELECT e.apellidos FROM estudiantes e WHERE e.user_id = users.id LIMIT 1), SUBSTRING_INDEX(users.name, ' ', -2)) ASC")
            ->orderBy('users.name');
    }

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'dni',
        'password',
        'avatar_path',
        'carnet_codigo',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Si se fija una clave en texto plano (alta de usuario o restablecimiento por un administrador)
     * se guarda tambien una copia cifrada para que el SuperAdmin pueda consultarla. Si la clave cambia
     * sin copia (la cambio el propio usuario) la copia se borra: nunca se muestra una clave desactualizada.
     */
    public function setAttribute($key, $value)
    {
        if ($key === 'password' && is_string($value) && $value !== '' && !\Illuminate\Support\Facades\Hash::isHashed($value)) {
            $this->attributes['clave_visible'] = \Illuminate\Support\Facades\Crypt::encryptString($value);
        }

        return parent::setAttribute($key, $value);
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->isDirty('password') && !$user->isDirty('clave_visible')) {
                $user->clave_visible = null;
            }
        });
    }

    /** Clave en texto plano si hay copia vigente; null si el usuario la cambio o no se conoce. */
    public function claveVisible(): ?string
    {
        if (!$this->clave_visible) {
            return null;
        }
        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($this->clave_visible);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Administrativos y docentes (todo el que no es alumno ni padre de familia). */
    public function esPersonal(): bool
    {
        return $this->getRoleNames()->isNotEmpty() && ! $this->hasAnyRole(['Estudiante', 'PadreFamilia']);
    }

    public function docente(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Docente::class);
    }

    public function estudiante(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Estudiante::class);
    }
}
