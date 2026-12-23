<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicTipo extends Model
{
    protected $table = 'tic_tipos';

    protected $fillable = ['nombre', 'activo'];

    protected $casts = ['activo' => 'boolean'];
}