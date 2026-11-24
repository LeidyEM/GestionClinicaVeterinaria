<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class CredencialesValidator {

    private function reglas(): array {
        return [
            'username' => [
                'regla' => v::stringType()->notBlank(),
                'mensaje' => 'El username es obligatorio.',
            ],
            'password' => [
                'regla' => v::stringType()->notBlank(),
                'mensaje' => 'La contraseña es obligatoria.',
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
