<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VentaDetalle extends Model {

    protected $table = 'venta_detalles';

    public $timestamps = false;

    protected $fillable = [
        'venta_id',
        'medicamento_id',
        'cantidad',
        'precio_unitario',
    ];

    protected $casts = [
        'id' => 'integer',
        'venta_id' => 'integer',
        'medicamento_id' => 'integer',
        'cantidad' => 'integer',
        'precio_unitario' => 'float',
    ];

}
