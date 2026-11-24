<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Raza extends Model {

    protected $table = 'razas';

    public $timestamps = false;

    protected $fillable = [
        'especie_id',
        'nombre',
    ];

    protected $casts = [
        'id' => 'integer',
        'especie_id' => 'integer',
    ];

    public function especie() {
        return $this->belongsTo(Especie::class, 'especie_id');
    }

}