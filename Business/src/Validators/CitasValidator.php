<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class CitasValidator {

    private function reglas(): array {
        return [
            'mascota_id' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'Debe seleccionar una mascota válida.',
            ],
            'veterinario_id' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'Debe seleccionar un veterinario válido.',
                'opcional' => true,
            ],
            'fecha_hora' => [
                'regla' => fn($valor) => is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $valor) === 1 && checkdate((int) substr($valor, 5, 2), (int) substr($valor, 8, 2), (int) substr($valor, 0, 4)),
                'mensaje' => 'La fecha y hora deben tener el formato Y-m-d H:i:s.',
            ],
            'cita_origen_id' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'La cita de origen de la remisión no es válida.',
                'opcional' => true,
            ],
            'motivo' => [
                'regla' => v::stringType()->length(v::between(1,1000)),
                'mensaje' => 'El motivo debe tener máximo 1000 caracteres.',
                'opcional' => true,
            ],
        ];
    }

    private function cumple(mixed $regla, mixed $valor): bool {
        if ($regla instanceof \Closure) {
            return (bool) $regla($valor);
        }
        return !$regla->validate($valor)->hasFailed();
    }

    // $parcial = true (PUT): solo se validan los campos que vengan en el cuerpo.
    public function validate(array $data, bool $parcial = false): array {
        $errores = [];

        foreach($this->reglas() as $campo => $config){
            if($parcial && !array_key_exists($campo, $data)){
                continue;
            }
            $valor = $data[$campo] ?? null;
            if(($config['opcional'] ?? false) && ($valor === null || $valor === '')){
                continue;
            }
            if(!$this->cumple($config['regla'], $valor)){
                $errores[$campo] = $config['mensaje'];
            }
        }

        return $errores;
    }
}
