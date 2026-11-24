<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Feriado extends Model {

    protected $table = 'feriados';

    public $timestamps = false;

    protected $fillable = [
        'fecha',
        'nombre',
        'tipo',
        'clinica_cierra',
    ];

    protected $casts = [
        'id' => "integer",
        'clinica_cierra' => 'boolean',
    ];

}