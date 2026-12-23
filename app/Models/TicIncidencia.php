<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TicIncidencia extends Model
{
    use SoftDeletes;

    protected $table = 'tic_incidencias';

    public const GRAVEDADES = ['Leve', 'Intermedia', 'Grave'];
    public const ESTADOS = ['Pendiente', 'En proceso', 'Cerrada'];
    public const CANALES = ['Teléfono', 'Formulario web'];
    public const EQUIPOS = [
        'Computadora de escritorio', 'Laptop', 'Monitor', 'Teclado', 'Mouse',
        'Impresora', 'Proyector', 'Router / Wi-Fi', 'Otro',
    ];

    protected $fillable = [
        'codigo', 'reportado_por', 'ambiente_id', 'tipo_id', 'equipo',
        'codigo_patrimonial', 'gravedad', 'estado', 'canal', 'titulo',
        'descripcion', 'atendido_por', 'solucion', 'cerrada_at',
    ];

    protected $casts = ['cerrada_at' => 'datetime'];

    protected static function booted(): void
    {
        // Al guardar un ticket nuevo, se genera su código: TIC-0001, TIC-0002...
        static::created(function (TicIncidencia $ticket) {
            $ticket->codigo = 'TIC-' . str_pad((string) $ticket->id, 4, '0', STR_PAD_LEFT);
            $ticket->saveQuietly();
        });
    }

    public function reportante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reportado_por');
    }

    public function atendidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atendido_por');
    }

    public function ambiente(): BelongsTo
    {
        return $this->belongsTo(TicAmbiente::class, 'ambiente_id');
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TicTipo::class, 'tipo_id');
    }

    public function fotografias(): HasMany
    {
        return $this->hasMany(TicFotografia::class, 'tic_incidencia_id');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(TicHistorial::class, 'tic_incidencia_id')->orderBy('created_at');
    }
}