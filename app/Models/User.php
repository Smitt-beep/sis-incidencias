<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
        'rol_id',
        'estado_aprobacion',
        'activo',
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
            'activo' => 'boolean',
        ];
    }

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    public function incidencias()
    {
        return $this->hasMany(Incidencia::class, 'usuario_id');
    }

    public function asignacionesDocentes()
    {
        return $this->hasMany(AsignacionDocente::class, 'usuario_id');
    }

    public function seccionesDocentes(): BelongsToMany
    {
        return $this->belongsToMany(
            Seccion::class,
            'asignaciones_docentes',
            'usuario_id',
            'seccion_id'
        )->withPivot('curso_id')->distinct();
    }

    public function chatbotConversaciones(): HasMany
    {
        return $this->hasMany(ChatbotConversacion::class, 'usuario_id');
    }

    public function firma(): HasOne
    {
        return $this->hasOne(UsuarioFirma::class, 'usuario_id');
    }
}
