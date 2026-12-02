<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Cita;
use App\Models\CitaMedicamento as CitaMedicamentoModel;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

// Receta de una cita
// Lo entregado se rebaja del inventario
class CitaMedicamento {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (Cita::find($args['id']) === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }

        return $this->json($response, $this->receta((int) $args['id']), 200);
    }

    // Reemplaza la receta en una transacción
    // Si falta stock no guarda nada
    public function replace(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $cita = Cita::find($args['id']);

        if ($cita === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }

        $data = $request->getParsedBody();
        $lista = is_array($data) ? ($data['medicamentos'] ?? null) : null;
        if (!is_array($lista) || !array_is_list($lista)) {
            return $this->json($response, ['errors' => ['medicamentos' => 'Debe enviar la lista de medicamentos (puede estar vacía).']], 422);
        }

        // Valida cada línea
        $nuevos = [];
        foreach ($lista as $i => $linea) {
            $n = $i + 1;
            $id = filter_var($linea['medicamento_id'] ?? null, FILTER_VALIDATE_INT);
            $cantidad = filter_var($linea['cantidad'] ?? null, FILTER_VALIDATE_INT);
            $dosis = trim((string) ($linea['dosis'] ?? ''));
            $entregado = filter_var($linea['entregado'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            if ($id === false || $id === null || $id < 1) {
                return $this->json($response, ['errors' => ['medicamentos' => "Línea {$n}: el medicamento no es válido."]], 422);
            }
            if (isset($nuevos[$id])) {
                return $this->json($response, ['errors' => ['medicamentos' => "Línea {$n}: el medicamento está repetido."]], 422);
            }
            if ($cantidad === false || $cantidad === null || $cantidad < 1 || $cantidad > 1000) {
                return $this->json($response, ['errors' => ['medicamentos' => "Línea {$n}: la cantidad debe estar entre 1 y 1000."]], 422);
            }
            if (mb_strlen($dosis) < 3 || mb_strlen($dosis) > 255) {
                return $this->json($response, ['errors' => ['medicamentos' => "Línea {$n}: la dosis debe tener entre 3 y 255 caracteres."]], 422);
            }
            if ($entregado === null) {
                return $this->json($response, ['errors' => ['medicamentos' => "Línea {$n}: indique si se entrega en la clínica."]], 422);
            }
            $nuevos[$id] = ['cantidad' => $cantidad, 'dosis' => $dosis, 'entregado' => $entregado];
        }

        try {
            $eloquent->connection()->transaction(function () use ($eloquent, $cita, $nuevos) {
                $db = $eloquent->connection();

                // Lo entregado antes vuelve al inventario
                $anteriores = $db->table('cita_medicamentos')->where('cita_id', $cita->id)->lockForUpdate()->get();
                $preciosAnteriores = [];
                foreach ($anteriores as $a) {
                    if ($a->entregado) {
                        $db->table('medicamentos')->where('id', $a->medicamento_id)->increment('stock', (int) $a->cantidad);
                        $preciosAnteriores[(int) $a->medicamento_id] = $a->precio_unitario;
                    }
                }
                $db->table('cita_medicamentos')->where('cita_id', $cita->id)->delete();

                // Para una receta nueva
                foreach ($nuevos as $id => $linea) {
                    $med = $db->table('medicamentos')->where('id', $id)->lockForUpdate()->first();
                    if ($med === null) {
                        throw new RecetaException("El medicamento {$id} no existe.", 422);
                    }
                    $yaRecetado = $anteriores->contains(fn($a) => (int) $a->medicamento_id === $id);
                    if (!$med->activo && !$yaRecetado) {
                        throw new RecetaException("{$med->nombre} {$med->contenido} está desactivado.", 422);
                    }

                    $precio = null;
                    if ($linea['entregado']) {
                        if ((int) $med->stock < $linea['cantidad']) {
                            throw new RecetaException(
                                "No hay existencias suficientes de {$med->nombre} {$med->contenido}: quedan {$med->stock}.", 409);
                        }
                        $db->table('medicamentos')->where('id', $id)->decrement('stock', $linea['cantidad']);
                        // Mantiene el precio si ya se había entregado
                        $precio = $preciosAnteriores[$id] ?? $med->precio;
                    }

                    $db->table('cita_medicamentos')->insert([
                        'cita_id' => $cita->id,
                        'medicamento_id' => $id,
                        'cantidad' => $linea['cantidad'],
                        'dosis' => $linea['dosis'],
                        'entregado' => $linea['entregado'] ? 1 : 0,
                        'precio_unitario' => $precio,
                    ]);
                }
            });
        } catch (RecetaException $e) {
            return $this->json($response, ['error' => $e->getMessage()], $e->getCode());
        }

        return $this->json($response, $this->receta((int) $cita->id), 200);
    }

    private function receta(int $citaId): array {
        $this->container->get('eloquent');
        $filas = CitaMedicamentoModel::query()
            ->select([
                'cita_medicamentos.medicamento_id', 'medicamentos.nombre as medicamento', 'marcas.nombre as marca',
                'medicamentos.presentacion', 'medicamentos.contenido',
                'cita_medicamentos.cantidad', 'cita_medicamentos.dosis', 'cita_medicamentos.entregado',
                'cita_medicamentos.precio_unitario',
            ])
            ->join('medicamentos', 'cita_medicamentos.medicamento_id', '=', 'medicamentos.id')
            ->join('marcas', 'medicamentos.marca_id', '=', 'marcas.id')
            ->where('cita_medicamentos.cita_id', $citaId)
            ->orderBy('medicamentos.nombre')
            ->get()
            ->map(function ($fila) {
                $datos = $fila->toArray();
                // Solo se cobra lo entregado
                $datos['subtotal'] = $fila->entregado ? $fila->cantidad * $fila->precio_unitario : 0;
                return $datos;
            })
            ->all();

        return [
            'data' => $filas,
            'total' => array_sum(array_column($filas, 'subtotal')),
        ];
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}

// Error que deshace la transacción
final class RecetaException extends \RuntimeException {}
