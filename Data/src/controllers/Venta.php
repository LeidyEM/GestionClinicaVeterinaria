<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Venta as VentaModel;
use App\Models\VentaDetalle;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

// Ventas de mostrador y pedidos en línea
class Venta {

    public const METODOS_PAGO = ['Efectivo', 'Tarjeta', 'SINPE Móvil'];
    public const ESTADOS = ['Pendiente', 'Entregada', 'Cancelada'];
    public const ORIGENES = ['Mostrador', 'En línea'];

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        $venta = $this->detalle((int) $args['id']);
        if ($venta === null) {
            return $this->json($response, ['error' => 'Venta no encontrada.'], 404);
        }

        return $this->json($response, ['data' => $venta], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        $offset = filter_var($args['offset'] ?? 0, FILTER_VALIDATE_INT);
        $limit = filter_var($args['limit'] ?? 20, FILTER_VALIDATE_INT);

        if ($offset === false || $offset < 0 || $limit === false || $limit < 1 || $limit > 100) {
            return $this->json($response,
                ['error' => 'El offset debe ser mayor o igual a 0 y el límite debe estar entre 1 y 100.'],
                422);
        }

        $params = $request->getQueryParams();
        $errors = [];
        $query = $this->consulta();

        foreach (['desde' => '>=', 'hasta' => '<='] as $campo => $operador) {
            $valor = trim((string) ($params[$campo] ?? ''));
            if ($valor === '') {
                continue;
            }
            $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
            if ($fecha === false || $fecha->format('Y-m-d') !== $valor) {
                $errors[$campo] = 'Debe tener el formato Y-m-d.';
            } else {
                $query->whereDate('ventas.fecha', $operador, $valor);
            }
        }

        $estado = trim((string) ($params['estado'] ?? ''));
        if ($estado !== '') {
            if (!in_array($estado, self::ESTADOS, true)) {
                $errors['estado'] = 'Debe ser uno de: ' . implode(', ', self::ESTADOS) . '.';
            } else {
                $query->where('ventas.estado', $estado);
            }
        }

        $origen = trim((string) ($params['origen'] ?? ''));
        if ($origen !== '') {
            if (!in_array($origen, self::ORIGENES, true)) {
                $errors['origen'] = 'Debe ser uno de: ' . implode(', ', self::ORIGENES) . '.';
            } else {
                $query->where('ventas.origen', $origen);
            }
        }

        $duenoId = trim((string) ($params['dueno_id'] ?? ''));
        if ($duenoId !== '') {
            $id = filter_var($duenoId, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                $errors['dueno_id'] = 'Debe ser un entero positivo.';
            } else {
                $query->where('ventas.dueno_id', $id);
            }
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $total = (clone $query)->count('ventas.id');
        $rows = $query
            ->orderBy('ventas.fecha', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();
        $rows = $this->conTotales($rows);

        return $this->json($response, [
            'data' => $rows,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total
            ]
        ], 200);
    }

    // Registra la venta y rebaja el stock
    // Si falta, no guarda nada
    public function create(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];

        $usuarioId = filter_var($data['usuario_id'] ?? null, FILTER_VALIDATE_INT);
        if ($usuarioId === false || $usuarioId === null || $usuarioId < 1) {
            $errors['usuario_id'] = 'Debe ser un entero positivo.';
        }

        $duenoId = null;
        if (isset($data['dueno_id']) && $data['dueno_id'] !== '') {
            $duenoId = filter_var($data['dueno_id'], FILTER_VALIDATE_INT);
            if ($duenoId === false || $duenoId < 1) {
                $errors['dueno_id'] = 'Debe ser un entero positivo.';
            }
        }

        $origen = (string) ($data['origen'] ?? 'Mostrador');
        if (!in_array($origen, self::ORIGENES, true)) {
            $errors['origen'] = 'Debe ser uno de: ' . implode(', ', self::ORIGENES) . '.';
        }
        $enLinea = $origen === 'En línea';

        // En línea se paga al retirar
        $metodo = $data['metodo_pago'] ?? null;
        if ($enLinea) {
            $metodo = null;
        } elseif (!in_array($metodo, self::METODOS_PAGO, true)) {
            $errors['metodo_pago'] = 'Debe ser uno de: ' . implode(', ', self::METODOS_PAGO) . '.';
        }

        $observaciones = isset($data['observaciones']) ? trim((string) $data['observaciones']) : null;
        if ($observaciones === '') {
            $observaciones = null;
        }
        if ($observaciones !== null && mb_strlen($observaciones) > 255) {
            $errors['observaciones'] = 'Debe tener máximo 255 caracteres.';
        }

        $lineas = [];
        $detalles = $data['detalles'] ?? null;
        if (!is_array($detalles) || !array_is_list($detalles) || $detalles === []) {
            $errors['detalles'] = 'La venta debe tener al menos un producto.';
        } else {
            foreach ($detalles as $i => $linea) {
                $id = filter_var($linea['medicamento_id'] ?? null, FILTER_VALIDATE_INT);
                $cantidad = filter_var($linea['cantidad'] ?? null, FILTER_VALIDATE_INT);
                if ($id === false || $id === null || $id < 1 || isset($lineas[$id])
                    || $cantidad === false || $cantidad === null || $cantidad < 1 || $cantidad > 1000) {
                    $errors['detalles'] = 'Línea ' . ($i + 1) . ': producto repetido o cantidad inválida (1 a 1000).';
                    break;
                }
                $lineas[$id] = $cantidad;
            }
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        if ($duenoId !== null && !$eloquent->table('duenos')->where('id', $duenoId)->exists()) {
            return $this->json($response, ['errors' => ['dueno_id' => 'El cliente no existe.']], 422);
        }

        try {
            $ventaId = $eloquent->connection()->transaction(function () use ($eloquent, $lineas, $duenoId, $usuarioId, $metodo, $observaciones, $origen, $enLinea) {
                $db = $eloquent->connection();
                // Hora de Costa Rica
                $ahora = (new \DateTimeImmutable())->format('Y-m-d H:i:s');

                $ventaId = $db->table('ventas')->insertGetId([
                    'fecha' => $ahora,
                    'fecha_entrega' => $enLinea ? null : $ahora,
                    // Plazo para retirar
                    'fecha_limite' => $enLinea ? \fechaLimiteRetiro($db, new \DateTimeImmutable($ahora)) : null,
                    'dueno_id' => $duenoId,
                    'usuario_id' => $usuarioId,
                    'origen' => $origen,
                    'estado' => $enLinea ? 'Pendiente' : 'Entregada',
                    'metodo_pago' => $metodo,
                    'observaciones' => $observaciones,
                ]);

                foreach ($lineas as $id => $cantidad) {
                    $med = $db->table('medicamentos')->where('id', $id)->lockForUpdate()->first();
                    if ($med === null) {
                        throw new VentaException("El producto {$id} no existe.", 422);
                    }
                    if (!$med->activo) {
                        throw new VentaException("{$med->nombre} {$med->contenido} está desactivado.", 422);
                    }
                    if ($enLinea && !$med->venta_libre) {
                        throw new VentaException("{$med->nombre} {$med->contenido} necesita receta: no se vende en línea.", 422);
                    }
                    if ((int) $med->stock < $cantidad) {
                        throw new VentaException(
                            "No hay existencias suficientes de {$med->nombre} {$med->contenido}: quedan {$med->stock}.", 409);
                    }

                    $db->table('medicamentos')->where('id', $id)->decrement('stock', $cantidad);
                    $db->table('venta_detalles')->insert([
                        'venta_id' => $ventaId,
                        'medicamento_id' => $id,
                        'cantidad' => $cantidad,
                        'precio_unitario' => $med->precio,
                    ]);
                }

                return $ventaId;
            });
        } catch (VentaException $e) {
            return $this->json($response, ['error' => $e->getMessage()], $e->getCode());
        }

        $mensaje = $enLinea ? 'Pedido registrado: puede retirarlo y pagarlo en la clínica.' : 'Venta registrada.';
        return $this->json($response, ['message' => $mensaje, 'data' => $this->detalle((int) $ventaId)], 201);
    }

    // Para entregar pedido
    public function entregar(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $venta = VentaModel::find($args['id']);

        if ($venta === null) {
            return $this->json($response, ['error' => 'Venta no encontrada.'], 404);
        }
        if ($venta->estado !== 'Pendiente') {
            return $this->json($response, ['error' => 'Solo se pueden entregar pedidos pendientes.'], 409);
        }

        $data = $request->getParsedBody();
        $metodo = is_array($data) ? ($data['metodo_pago'] ?? null) : null;
        if (!in_array($metodo, self::METODOS_PAGO, true)) {
            return $this->json($response,
                ['errors' => ['metodo_pago' => 'Debe ser uno de: ' . implode(', ', self::METODOS_PAGO) . '.']], 422);
        }

        $venta->fill([
            'estado' => 'Entregada',
            'metodo_pago' => $metodo,
            'fecha_entrega' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        ])->save();

        return $this->json($response, ['message' => 'Pedido entregado.', 'data' => $this->detalle((int) $venta->id)], 200);
    }

    // Anular y las unidades vuelven al inventario
    public function cancelar(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $venta = VentaModel::find($args['id']);

        if ($venta === null) {
            return $this->json($response, ['error' => 'Venta no encontrada.'], 404);
        }
        if ($venta->estado === 'Cancelada') {
            return $this->json($response, ['error' => 'La venta ya está anulada.'], 409);
        }

        $eloquent->connection()->transaction(function () use ($eloquent, $venta) {
            $db = $eloquent->connection();
            // Un pedido pendiente también tiene unidades apartadas
            $detalles = $db->table('venta_detalles')->where('venta_id', $venta->id)->get();
            foreach ($detalles as $d) {
                $db->table('medicamentos')->where('id', $d->medicamento_id)->increment('stock', (int) $d->cantidad);
            }
            $db->table('ventas')->where('id', $venta->id)->update(['estado' => 'Cancelada']);
        });

        return $this->json($response, ['message' => 'Venta anulada.', 'data' => $this->detalle((int) $venta->id)], 200);
    }

    // Venta con cliente, vendedor y total
    private function consulta() {
        return VentaModel::query()
            ->select([
                'ventas.id', 'ventas.fecha', 'ventas.fecha_entrega', 'ventas.fecha_limite', 'ventas.dueno_id', 'duenos.nombre_completo as cliente',
                'ventas.usuario_id', 'usuarios.username as vendedor',
                'ventas.origen', 'ventas.estado', 'ventas.metodo_pago', 'ventas.observaciones',
            ])
            ->leftJoin('duenos', 'ventas.dueno_id', '=', 'duenos.id')
            ->join('usuarios', 'ventas.usuario_id', '=', 'usuarios.id');
    }

    private function detalle(int $id): ?array {
        $this->container->get('eloquent');
        $venta = $this->consulta()->where('ventas.id', $id)->first();
        if ($venta === null) {
            return null;
        }

        $resultado = $this->conTotales([$venta->toArray()])[0];
        $resultado['detalles'] = VentaDetalle::query()
            ->select([
                'venta_detalles.medicamento_id', 'medicamentos.nombre as medicamento', 'marcas.nombre as marca',
                'medicamentos.presentacion', 'medicamentos.contenido',
                'venta_detalles.cantidad', 'venta_detalles.precio_unitario',
            ])
            ->join('medicamentos', 'venta_detalles.medicamento_id', '=', 'medicamentos.id')
            ->join('marcas', 'medicamentos.marca_id', '=', 'marcas.id')
            ->where('venta_detalles.venta_id', $id)
            ->orderBy('medicamentos.nombre')
            ->get()
            ->map(function ($detalle) {
                $datos = $detalle->toArray();
                $datos['subtotal'] = $detalle->cantidad * $detalle->precio_unitario;
                return $datos;
            })
            ->all();

        return $resultado;
    }

    // Total en colones y unidades de cada venta
    private function conTotales(array $ventas): array {
        $detalles = VentaDetalle::query()
            ->whereIn('venta_id', array_column($ventas, 'id'))
            ->get(['venta_id', 'cantidad', 'precio_unitario'])
            ->groupBy('venta_id');

        foreach ($ventas as $i => $venta) {
            $lineas = $detalles[$venta['id']] ?? null;
            $ventas[$i]['total'] = $lineas ? (float) $lineas->sum(fn($d) => $d->cantidad * $d->precio_unitario) : 0.0;
            $ventas[$i]['unidades'] = $lineas ? (int) $lineas->sum('cantidad') : 0;
        }

        return $ventas;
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
final class VentaException extends \RuntimeException {}
