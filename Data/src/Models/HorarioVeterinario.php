<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HorarioVeterinario extends Model {

    protected $table = 'horarios_veterinario';

    public $timestamps = false;

    protected $fillable = [
        'veterinario_id',
        'dia_semana',
        'hora_inicio',
        'hora_fin',
    ];

    protected $casts = [
        'id' => 'integer',
        'veterinario_id' => 'integer',
        'dia_semana' => 'integer',
    ];

}