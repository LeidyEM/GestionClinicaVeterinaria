<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class AusenciaValidator {

    private function reglas(): array {
        return [
            'veterinario_id' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'Debe indicar un veterinario válido.',
            ],
            'fecha_desde' => [
                'regla' => fn($valor) => is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1 && checkdate((int) substr($valor, 5, 2), (int) substr($valor, 8, 2), (int) substr($valor, 0, 4)),
                'mensaje' => 'La fecha inicial debe tener el formato Y-m-d.',
            ],
            'fecha_hasta' => [
                'regla' => fn($valor) => is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1 && checkdate((int) substr($valor, 5, 2), (int) substr($valor, 8, 2), (int) substr($valor, 0, 4)),
                'mensaje' => 'La fecha final debe tener el formato Y-m-d.',
            ],
            'motivo' => [
                'regla' => v::stringType()->notBlank()->length(v::between(3,150)),
                'mensaje' => 'El motivo es obligatorio y debe tener entre 3 y 150 caracteres.',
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

        if(isset($data['fecha_desde'], $data['fecha_hasta']) && !isset($errores['fecha_desde']) && !isset($errores['fecha_hasta'])
            && $data['fecha_hasta'] < $data['fecha_desde']){
            $errores['fecha_hasta'] = 'La fecha final no puede ser anterior a la inicial.';
        }

        return $errores;
    }
}
