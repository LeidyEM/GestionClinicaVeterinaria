<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Cita;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

// Receta de una cita: medicamentos indicados por el veterinario, con cantidad y dosis.
// Los entregados en la clínica rebajan el inventario y se cobran al precio de ese día.
class CitaMedicamento {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (Cita::find($args['id']) === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }

        return $this->json($response, $this->receta((int) $args['id']), 200);
    }

    // Reemplaza la receta completa en una sola transacción:
    // devuelve al inventario lo entregado antes, borra la receta anterior y registra la nueva.
    // Si algún medicamento no alcanza, no se guarda nada.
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

        // Validación de cada línea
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

                // 1) Receta anterior: lo entregado vuelve al inventario
                $anteriores = $db->table('cita_medicamentos')->where('cita_id', $cita->id)->lockForUpdate()->get();
                $preciosAnteriores = [];
                foreach ($anteriores as $a) {
                    if ($a->entregado) {
                        $db->table('medicamentos')->where('id', $a->medicamento_id)->increment('stock', (int) $a->cantidad);
                        $preciosAnteriores[(int) $a->medicamento_id] = $a->precio_unitario;
                    }
                }
                $db->table('cita_medicamentos')->where('cita_id', $cita->id)->delete();

                // 2) Receta nueva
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
                        // Si ya se había entregado en esta cita se respeta el precio de ese día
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
        $eloquent = $this->container->get('eloquent');
        $filas = $eloquent->connection()->select(
            'SELECT cm.medicamento_id, md.nombre AS medicamento, ma.nombre AS marca, md.presentacion, md.contenido,
                    cm.cantidad, cm.dosis, cm.entregado, cm.precio_unitario,
                    IF(cm.entregado = 1, cm.cantidad * cm.precio_unitario, 0) AS subtotal
               FROM cita_medicamentos cm
               INNER JOIN medicamentos md ON cm.medicamento_id = md.id
               INNER JOIN marcas ma ON md.marca_id = ma.id
              WHERE cm.cita_id = ? ORDER BY md.nombre',
            [$citaId]
        );

        return [
            'data' => $filas,
            'total' => array_sum(array_map(fn($f) => (float) $f->subtotal, $filas)),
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

// Error de negocio dentro de la transacción: deshace todo y se responde con su código HTTP
final class RecetaException extends \RuntimeException {}
