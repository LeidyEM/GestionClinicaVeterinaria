<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CitaServicio extends Model {

    protected $table = 'cita_servicios';

    public $timestamps = false;

    protected $fillable = [
        'cita_id',
        'servicio_id',
        'precio_cobrado',
    ];

    protected $casts = [
        'id' => 'integer',
        'cita_id' => 'integer',
        'servicio_id' => 'integer',
        'precio_cobrado' => 'float',
    ];

}