<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Venta extends Model {

    protected $table = 'ventas';

    public $timestamps = false;

    protected $fillable = [
        'fecha',
        'fecha_entrega',
        'fecha_limite',
        'dueno_id',
        'usuario_id',
        'origen',
        'estado',
        'metodo_pago',
        'observaciones',
    ];

    protected $casts = [
        'id' => 'integer',
        'dueno_id' => 'integer',
        'usuario_id' => 'integer',
    ];

}
