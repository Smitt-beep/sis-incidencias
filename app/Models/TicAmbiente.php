<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicAmbiente extends Model
{
    protected $table = 'tic_ambientes';

    protected $fillable = ['nombre', 'activo'];

    protected $casts = ['activo' => 'boolean'];
}