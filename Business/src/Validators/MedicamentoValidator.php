<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class MedicamentoValidator {

    public const PRESENTACIONES = ['Tableta', 'Tableta masticable', 'Cápsula', 'Jarabe', 'Suspensión oral',
        'Solución oral', 'Solución', 'Inyectable', 'Pipeta', 'Gotas', 'Crema', 'Pomada', 'Gel', 'Pasta', 'Polvo',
        'Spray', 'Shampoo', 'Collar', 'Implante'];

    private function reglas(): array {
        return [
            'nombre' => [
                'regla' => v::stringType()->notBlank()->length(v::between(2,100)),
                'mensaje' => 'El nombre es obligatorio y debe tener entre 2 y 100 caracteres.',
            ],
            'marca' => [
                'regla' => v::stringType()->notBlank()->length(v::between(2,80)),
                'mensaje' => 'La marca es obligatoria y debe tener entre 2 y 80 caracteres.',
            ],
            'presentacion' => [
                'regla' => fn($valor) => is_string($valor) && in_array($valor, self::PRESENTACIONES, true),
                'mensaje' => 'La presentación debe ser una de: ' . implode(', ', self::PRESENTACIONES) . '.',
            ],
            'contenido' => [
                'regla' => v::stringType()->notBlank()->length(v::between(1,60)),
                'mensaje' => 'El contenido (concentración o rango de peso) es obligatorio, máximo 60 caracteres.',
            ],
            'categoria_id' => [
                'regla' => fn($valor) => is_int($valor) && $valor > 0,
                'mensaje' => 'Debe elegir la categoría.',
            ],
            'especies' => [
                'regla' => fn($valor) => is_array($valor) && $valor !== []
                    && array_filter($valor, fn($id) => !is_int($id) || $id < 1) === [],
                'mensaje' => 'Elija al menos una especie.',
            ],
            'descripcion' => [
                'regla' => v::stringType()->length(v::between(0,255)),
                'mensaje' => 'La descripción debe tener máximo 255 caracteres.',
                'opcional' => true,
            ],
            'imagen' => [
                'regla' => fn($valor) => is_string($valor) && !str_contains($valor, '..')
                    && preg_match('#^[a-z0-9/_.-]+\.(webp|jpg|jpeg|png)$#', $valor) === 1,
                'mensaje' => 'La imagen debe ser una ruta como medicamentos/categoria/archivo.webp (minúsculas, sin espacios).',
                'opcional' => true,
            ],
            'peso_min_kg' => [
                'regla' => fn($valor) => is_numeric($valor) && (float) $valor >= 0 && (float) $valor <= 1000,
                'mensaje' => 'El peso mínimo debe ser un número en kg entre 0 y 1000.',
                'opcional' => true,
            ],
            'peso_max_kg' => [
                'regla' => fn($valor) => is_numeric($valor) && (float) $valor >= 0 && (float) $valor <= 1000,
                'mensaje' => 'El peso máximo debe ser un número en kg entre 0 y 1000.',
                'opcional' => true,
            ],
            'precio' => [
                'regla' => fn($valor) => is_numeric($valor) && (float) $valor >= 0 && (float) $valor <= 99999999.99,
                'mensaje' => 'El precio debe ser un número entre 0 y 99999999.99.',
            ],
            'stock' => [
                'regla' => fn($valor) => is_int($valor) && $valor >= 0 && $valor <= 100000,
                'mensaje' => 'Las existencias iniciales deben ser un número entero entre 0 y 100000.',
                'opcional' => true,
            ],
            'stock_minimo' => [
                'regla' => fn($valor) => is_int($valor) && $valor >= 0 && $valor <= 100000,
                'mensaje' => 'El stock mínimo debe ser un número entero entre 0 y 100000.',
                'opcional' => true,
            ],
            'activo' => [
                'regla' => v::boolType(),
                'mensaje' => 'El campo activo debe ser verdadero o falso.',
                'opcional' => true,
            ],
            // Venta libre: se puede encargar en línea sin receta
            'venta_libre' => [
                'regla' => v::boolType(),
                'mensaje' => 'El campo venta libre debe ser verdadero o falso.',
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
    // Al editar no se aceptan existencias: se cambian con una entrada de inventario.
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

        $min = $data['peso_min_kg'] ?? null;
        $max = $data['peso_max_kg'] ?? null;
        if (is_numeric($min) && is_numeric($max) && (float) $min > (float) $max && !isset($errores['peso_max_kg'])) {
            $errores['peso_max_kg'] = 'El peso máximo debe ser mayor o igual al mínimo.';
        }

        if ($parcial && array_key_exists('stock', $data)) {
            $errores['stock'] = 'Las existencias se cambian con una entrada de inventario, no al editar.';
        }

        return $errores;
    }

    // Entrada de inventario: unidades que llegan del proveedor
    public function validarEntrada(array $data): array {
        $cantidad = $data['cantidad'] ?? null;
        if (!is_int($cantidad) || $cantidad < 1 || $cantidad > 10000) {
            return ['cantidad' => 'La cantidad debe ser un número entero entre 1 y 10000.'];
        }
        return [];
    }
}
