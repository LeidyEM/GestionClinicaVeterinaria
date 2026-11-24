<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class HorarioValidator {

    // $conVeterinario = true para el horario de un veterinario; false para el horario de la clínica.
    public function __construct(private bool $conVeterinario = false) {}

    private function reglas(): array {
        return [
            'veterinario_id' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'Debe indicar un veterinario válido.',
                'opcional' => !$this->conVeterinario,
            ],
            'dia_semana' => [
                'regla' => fn($valor) => is_int($valor) && $valor >= 1 && $valor <= 6,
                'mensaje' => 'El día de la semana debe ser un número de 1 (lunes) a 6 (sábado).',
            ],
            'hora_inicio' => [
                'regla' => v::stringType()->regex('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'),
                'mensaje' => 'La hora de inicio debe tener el formato HH:MM.',
            ],
            'hora_fin' => [
                'regla' => v::stringType()->regex('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'),
                'mensaje' => 'La hora de fin debe tener el formato HH:MM.',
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

        if($errores === [] || (!isset($errores['hora_inicio']) && !isset($errores['hora_fin']))){
            $inicio = isset($data['hora_inicio']) ? substr((string) $data['hora_inicio'] . ':00', 0, 8) : null;
            $fin = isset($data['hora_fin']) ? substr((string) $data['hora_fin'] . ':00', 0, 8) : null;
            if($inicio !== null && $fin !== null && $fin <= $inicio){
                $errores['hora_fin'] = 'La hora de fin debe ser posterior a la hora de inicio.';
            }
        }

        return $errores;
    }
}
