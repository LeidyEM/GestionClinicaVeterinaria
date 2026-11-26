<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class User extends Model {

    protected $table = 'usuarios';

    public $timestamps = false;

    protected $fillable = [
        'username',
        'password',
        'rol_id',
        'activo',
        'debe_cambiar_password',
        'tkRef',
    ];

    protected $casts = [
        'id' => 'integer',
        'rol_id' => 'integer',
        'activo' => 'boolean',
        'debe_cambiar_password' => 'boolean',
    ];

    protected $hidden = [
        'password',
        'tkRef',
    ];

    public function rol(){
        return $this->belongsTo(Rol::class, 'rol_id');
    }

}