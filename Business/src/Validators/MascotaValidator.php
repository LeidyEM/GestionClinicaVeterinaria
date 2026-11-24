<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class MascotaValidator {

    private function reglas(): array {
        return [
            'dueno_id' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'Debe indicar un dueño válido.',
            ],
            'raza_id' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'Debe seleccionar una raza válida.',
            ],
            'nombre' => [
                'regla' => v::stringType()->notBlank()->length(v::between(1,80)),
                'mensaje' => 'El nombre es obligatorio y debe tener máximo 80 caracteres.',
            ],
            'sexo' => [
                'regla' => fn($valor) => in_array($valor, ['Macho', 'Hembra'], true),
                'mensaje' => 'El sexo debe ser Macho o Hembra.',
            ],
            'fecha_nacimiento' => [
                'regla' => fn($valor) => is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1 && checkdate((int) substr($valor, 5, 2), (int) substr($valor, 8, 2), (int) substr($valor, 0, 4)) && $valor <= date('Y-m-d'),
                'mensaje' => 'La fecha de nacimiento debe tener el formato Y-m-d y no ser futura.',
                'opcional' => true,
            ],
            'color' => [
                'regla' => v::stringType()->length(v::between(1,60)),
                'mensaje' => 'El color debe tener máximo 60 caracteres.',
                'opcional' => true,
            ],
            'peso_kg' => [
                'regla' => fn($valor) => is_numeric($valor) && (float) $valor > 0 && (float) $valor <= 999.99,
                'mensaje' => 'El peso debe ser un número mayor que 0 y hasta 999.99 kg.',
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
