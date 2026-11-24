<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Veterinario extends Model {

    protected $table = 'veterinarios';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'nombre_completo',
        'cedula',
        'especialidad_id',
        'telefono',
        'correo',
    ];

    protected $cast = [
        'id' => 'integer',
        'usuario_id' => 'integer',
        'activo' => 'boolean',
    ];

    public function usuario () {
        return $this->belongsTo(User::class, 'usuaerio_id');
    }
    
}