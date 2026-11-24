<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Personal extends Model {

    protected $table = 'personal';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'nombre_completo',
        'cedula',
        'telefono',
        'correo',
    ];

    protected $casts = [
        'id' => 'integer',
        'usuario_id' => 'integer',
        'activo' => 'boolean',
    ];

    public function usuario() {
        return $this->belongsTo(User::class, 'usuario_id');
    }

}