<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class FeriadoValidator {

    private function reglas(): array {
        return [
            'fecha' => [
                'regla' => fn($valor) => is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1 && checkdate((int) substr($valor, 5, 2), (int) substr($valor, 8, 2), (int) substr($valor, 0, 4)),
                'mensaje' => 'La fecha debe tener el formato Y-m-d.',
            ],
            'nombre' => [
                'regla' => v::stringType()->notBlank()->length(v::between(3,120)),
                'mensaje' => 'El nombre es obligatorio y debe tener entre 3 y 120 caracteres.',
            ],
            'tipo' => [
                'regla' => fn($valor) => in_array($valor, ['Nacional', 'Asueto Limón'], true),
                'mensaje' => 'El tipo debe ser Nacional o Asueto Limón.',
                'opcional' => true,
            ],
            'clinica_cierra' => [
                'regla' => v::boolType(),
                'mensaje' => 'El campo clinica_cierra debe ser verdadero o falso.',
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
