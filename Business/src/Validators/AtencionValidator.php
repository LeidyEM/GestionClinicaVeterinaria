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
            // Receta (opcional): lista de medicamentos con cantidad, dosis y si se entrega en la clínica
            'medicamentos' => [
                'regla' => fn($valor) => self::recetaValida($valor),
                'mensaje' => 'Cada medicamento recetado necesita cantidad (1 a 1000), dosis (3 a 255 caracteres) e indicar si se entrega en la clínica; no se puede repetir.',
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

    private static function recetaValida(mixed $valor): bool {
        if (!is_array($valor) || !array_is_list($valor)) {
            return false;
        }
        $ids = [];
        foreach ($valor as $linea) {
            if (!is_array($linea)) {
                return false;
            }
            $id = $linea['medicamento_id'] ?? null;
            $cantidad = $linea['cantidad'] ?? null;
            $dosis = $linea['dosis'] ?? null;
            if (!is_int($id) || $id < 1 || in_array($id, $ids, true)
                || !is_int($cantidad) || $cantidad < 1 || $cantidad > 1000
                || !is_string($dosis) || mb_strlen(trim($dosis)) < 3 || mb_strlen(trim($dosis)) > 255
                || !is_bool($linea['entregado'] ?? null)) {
                return false;
            }
            $ids[] = $id;
        }
        return true;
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
