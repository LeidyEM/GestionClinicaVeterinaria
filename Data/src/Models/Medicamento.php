<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medicamento extends Model {

    protected $table = 'medicamentos';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'marca_id',
        'presentacion',
        'contenido',
        'precio',
        'stock',
        'stock_minimo',
        'activo',
        'venta_libre',
    ];

    protected $casts = [
        'id' => 'integer',
        'marca_id' => 'integer',
        'precio' => 'float',
        'stock' => 'integer',
        'stock_minimo' => 'integer',
        'activo' => 'boolean',
        'venta_libre' => 'boolean',
    ];

    public function marca() {
        return $this->belongsTo(Marca::class, 'marca_id');
    }

}
