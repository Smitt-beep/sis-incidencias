<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicHistorial extends Model
{
    protected $table = 'tic_historial';

    public const UPDATED_AT = null;

    protected $fillable = ['tic_incidencia_id', 'estado', 'usuario_id', 'detalle'];

    protected $casts = ['created_at' => 'datetime'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}