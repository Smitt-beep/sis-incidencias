<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicFotografia extends Model
{
    protected $table = 'tic_fotografias';

    protected $fillable = [
        'tic_incidencia_id',
        'ruta_archivo',
        'nombre_original',
        'tipo_mime',
        'tamano',
    ];
}