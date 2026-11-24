<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AusenciaVeterinario extends Model {

    protected $table = 'ausencias_veterinario';

    public $timestamps = false;

    protected $fillable = [
        'veterinario_id',
        'fecha_desde',
        'fecha_hasta',
        'motivo',
    ];

    protected $casts = [
        'id' => 'integer',
        'veterinario_id' => 'integer',
    ];

}
