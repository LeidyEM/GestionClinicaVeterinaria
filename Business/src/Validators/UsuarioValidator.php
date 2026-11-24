<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class UsuarioValidator {

    private function reglas(): array {
        return [
            'activo' => [
                'regla' => v::boolType(),
                'mensaje' => 'El campo activo debe ser verdadero o falso.',
                'opcional' => true,
            ],
            'password' => [
                'regla' => v::stringType()->notBlank()->length(v::between(8,64))->regex('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/'),
                'mensaje' => 'La contraseña debe tener entre 8 y 64 caracteres, incluir mayúscula, minúscula, número y un símbolo especial (#$@*).',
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

        if($errores === [] && !array_key_exists('activo', $data) && !array_key_exists('password', $data)){
            $errores['body'] = 'Debe enviar activo o password.';
        }

        return $errores;
    }
}
