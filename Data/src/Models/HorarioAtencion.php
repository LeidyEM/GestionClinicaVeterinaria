<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HorarioAtencion extends Model {

    protected $table = 'horarios_atencion';

    public $timestamps = false;

    protected $fillable = [
        'dia_semana',
        'hora_inicio',
        'hora_fin',
    ];

    protected $casts = [
        'id' => 'integer',
        'dia_semana' => 'integer',
    ];

}