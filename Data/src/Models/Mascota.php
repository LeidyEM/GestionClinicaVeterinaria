<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mascota extends Model {

    protected $table = 'mascotas';

    public $timestamps = false;

    protected $fillable = [
        'dueno_id',
        'raza_id',
        'nombre',
        'sexo',
        'fecha_nacimiento',
        'color',
        'peso_kg',
        'foto',
    ];

    protected $casts = [
        'id' => 'integer',
        'dueno_id' => 'integer',
        'raza_id' => 'integer',
        'peso_kg' => 'float',
    ];

    public function dueno() {
        return $this->belongsTo(Dueno::class, 'dueno_id');
    }

    public function raza(){
        return $this->belongsTo(Raza::class, 'raza_id');
    }

}