<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dueno extends Model {

    protected $table = 'duenos';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'nombre_completo',
        'tipo_identificacion',
        'cedula',
        'telefono',
        'correo',
        'direccion',
    ];

    protected $casts = [
        'id' => 'integer',
        'usuario_id' => 'integer',
        'activo' => 'boolean',
    ];

    public function usuario () {
        return $this->belongsTo(User::class, 'usuario_id');
    }
    
}