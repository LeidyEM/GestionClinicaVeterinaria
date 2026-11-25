<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class VentaValidator {

    public const METODOS_PAGO = ['Efectivo', 'Tarjeta', 'SINPE Móvil'];

    private function reglas(): array {
        return [
            // Cliente registrado (opcional): puede ser alguien que no tiene cuenta en la clínica
            'dueno_id' => [
                'regla' => fn($valor) => is_int($valor) && $valor > 0,
                'mensaje' => 'El cliente debe ser un identificador positivo.',
                'opcional' => true,
            ],
            'metodo_pago' => [
                'regla' => fn($valor) => is_string($valor) && in_array($valor, self::METODOS_PAGO, true),
                'mensaje' => 'El método de pago debe ser uno de: ' . implode(', ', self::METODOS_PAGO) . '.',
            ],
            'observaciones' => [
                'regla' => v::stringType()->length(v::between(1,255)),
                'mensaje' => 'Las observaciones deben tener máximo 255 caracteres.',
                'opcional' => true,
            ],
            'detalles' => [
                'regla' => fn($valor) => self::detallesValidos($valor),
                'mensaje' => 'La venta debe tener al menos un producto, sin repetir, con cantidad entre 1 y 1000.',
            ],
        ];
    }

    private static function detallesValidos(mixed $valor): bool {
        if (!is_array($valor) || !array_is_list($valor) || $valor === []) {
            return false;
        }
        $ids = [];
        foreach ($valor as $linea) {
            $id = is_array($linea) ? ($linea['medicamento_id'] ?? null) : null;
            $cantidad = is_array($linea) ? ($linea['cantidad'] ?? null) : null;
            if (!is_int($id) || $id < 1 || in_array($id, $ids, true)
                || !is_int($cantidad) || $cantidad < 1 || $cantidad > 1000) {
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

    public function validate(array $data): array {
        $errores = [];

        foreach($this->reglas() as $campo => $config){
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
