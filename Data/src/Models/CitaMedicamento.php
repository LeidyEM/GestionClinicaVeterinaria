<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CitaMedicamento extends Model {

    protected $table = 'cita_medicamentos';

    public $timestamps = false;

    protected $fillable = [
        'cita_id',
        'medicamento_id',
        'cantidad',
        'dosis',
        'entregado',
        'precio_unitario',
    ];

    protected $casts = [
        'id' => 'integer',
        'cita_id' => 'integer',
        'medicamento_id' => 'integer',
        'cantidad' => 'integer',
        'entregado' => 'boolean',
        'precio_unitario' => 'float',
    ];

}
