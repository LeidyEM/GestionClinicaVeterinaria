<?php

declare(strict_types=1);

namespace App\Validators;

use App\Services\Especialidades;
use Respect\Validation\ValidatorBuilder as v;

final class AtencionValidator {

    private function reglas(): array {
        return [
            'observaciones' => [
                'regla' => v::stringType()->notBlank()->length(v::between(3,5000)),
                'mensaje' => 'Las observaciones (diagnóstico y tratamiento) son obligatorias y deben tener entre 3 y 5000 caracteres.',
            ],
            'servicios' => [
                'regla' => fn($valor) => is_array($valor) && array_is_list($valor) && count(array_filter($valor, fn($id) => is_int($id) && $id > 0)) === count($valor),
                'mensaje' => 'Los servicios deben ser una lista de identificadores positivos.',
                'opcional' => true,
            ],
            // Remisión a un especialista (opcional): no puede ser Medicina General
            'especialidad_remitida' => [
                'regla' => fn($valor) => is_string($valor) && Especialidades::existe($valor) && !Especialidades::esMedicinaGeneral($valor),
                'mensaje' => 'Solo se puede remitir a una especialidad de la lista (distinta de Medicina General).',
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
