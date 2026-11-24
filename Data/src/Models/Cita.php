<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cita extends Model {

    protected $table = 'citas';

    public $timestamps = false;

    protected $fillable = [
        'mascota_id',
        'veterinario_id',
        'fecha_hora',
        'motivo',
        'estado',
        'observaciones',
        'especialidad_remitida_id',
        'cita_origen_id',
    ];

    protected $casts = [
        'id' => 'integer',
        'mascota_id' => 'integer',
        'veterinario_id' => 'integer',
        'cita_origen_id' => 'integer',
        'total' => 'float',
    ];

    protected $hidden = [
        'slot_veterinario',
        'slot_mascota',
    ];

    public function mascota() {
        return $this->belongsTo(Mascota::class, 'mascota_id');
    }

    public function veterinario() {
        return $this->belongsTo(Veterinario::class, 'veterinario_id');
    }

}
