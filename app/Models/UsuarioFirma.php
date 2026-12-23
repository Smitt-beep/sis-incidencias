<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsuarioFirma extends Model
{
    protected $table = 'usuario_firmas';

    protected $fillable = ['usuario_id', 'ruta_archivo', 'tipo_mime'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
