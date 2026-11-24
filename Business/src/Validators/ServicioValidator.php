<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class ServicioValidator {

    private function reglas(): array {
        return [
            'nombre' => [
                'regla' => v::stringType()->notBlank()->length(v::between(3,100)),
                'mensaje' => 'El nombre es obligatorio y debe tener entre 3 y 100 caracteres.',
            ],
            'descripcion' => [
                'regla' => v::stringType()->length(v::between(1,255)),
                'mensaje' => 'La descripción debe tener máximo 255 caracteres.',
                'opcional' => true,
            ],
            'precio' => [
                'regla' => fn($valor) => is_numeric($valor) && (float) $valor >= 0 && (float) $valor <= 99999999.99,
                'mensaje' => 'El precio debe ser un número entre 0 y 99999999.99.',
            ],
            'activo' => [
                'regla' => v::boolType(),
                'mensaje' => 'El campo activo debe ser verdadero o falso.',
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
