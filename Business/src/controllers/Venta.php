<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use App\Services\Sesion;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use App\Validators\VentaValidator;

// Ventas de mostrador y pedidos en línea
class Venta {

    public function __construct(private ContainerInterface $container) {}

    // Catálogo de la tienda
    public function tienda(Request $request, Response $response, array $args): Response {
        $query = ['venta_libre' => 'true', 'activo' => 'true', 'con_stock' => 'true'];
        // Filtros del catálogo
        $params = $request->getQueryParams();
        foreach (['nombre', 'buscar', 'categoria_id', 'especie_id', 'peso'] as $campo) {
            $valor = trim((string) ($params[$campo] ?? ''));
            if ($valor !== '') {
                $query[$campo] = $valor;
            }
        }
        return $this->reenviar($response, fn(DataService $d) => $d->get('medicamentos', $query));
    }

    public function read(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        try {
            $venta = $this->venta($this->container->get(DataService::class), $args['id']);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }

        // El cliente solo ve las suyas
        if ($venta === null || !$this->puedeVer($venta, $sesion)) {
            return $this->json($response, ['error' => 'Venta no encontrada.'], 404);
        }

        return $this->json($response, ['data' => $venta], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');
        $query = $request->getQueryParams();

        // El cliente solo ve las suyas
        if ($sesion->es(Sesion::CLIENTE)) {
            $query['dueno_id'] = $sesion->perfilId ?? 0;
        }

        $path = 'ventas/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['size']);
        return $this->reenviar($response, fn(DataService $d) => $d->get($path, $query));
    }

    // Venta de mostrador (lo hizo el personal)
    public function create(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        $data = $this->cuerpo($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
        }

        $errors = (new VentaValidator())->validate($data);
        if ($errors != []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        // Quién vende sale del token, no del cuerpo
        $venta = [
            'origen' => 'Mostrador',
            'usuario_id' => $sesion->usuarioId,
            'dueno_id' => $data['dueno_id'] ?? null,
            'metodo_pago' => $data['metodo_pago'],
            'observaciones' => $data['observaciones'] ?? null,
            'detalles' => $this->detalles($data['detalles']),
        ];

        return $this->reenviar($response,
            fn(DataService $d) => $d->post('ventas', json_encode($venta, JSON_THROW_ON_ERROR)));
    }

    // Pedido en línea (lo hizo el cliente)
    public function pedir(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        if ($sesion->perfilId === null) {
            return $this->json($response, ['error' => 'Su cuenta no está asociada a un cliente de la clínica.'], 403);
        }

        $data = $this->cuerpo($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
        }

        $errors = (new VentaValidator())->validatePedido($data);
        if ($errors != []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        // Datos del token
        $pedido = [
            'origen' => 'En línea',
            'usuario_id' => $sesion->usuarioId,
            'dueno_id' => $sesion->perfilId,
            'observaciones' => $data['observaciones'] ?? null,
            'detalles' => $this->detalles($data['detalles']),
        ];

        return $this->reenviar($response,
            fn(DataService $d) => $d->post('ventas', json_encode($pedido, JSON_THROW_ON_ERROR)));
    }

    // Entregar pedido
    public function entregar(Request $request, Response $response, array $args): Response {
        $data = $this->cuerpo($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
        }

        $errors = (new VentaValidator())->validateEntrega($data);
        if ($errors != []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->reenviar($response, fn(DataService $d) => $d->put(
            'ventas/' . rawurlencode($args['id']) . '/entregar',
            json_encode(['metodo_pago' => $data['metodo_pago']], JSON_THROW_ON_ERROR)));
    }

    public function cancelar(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        try {
            $dataService = $this->container->get(DataService::class);
            $venta = $this->venta($dataService, $args['id']);

            if ($venta === null || !$this->puedeVer($venta, $sesion)) {
                return $this->json($response, ['error' => 'Venta no encontrada.'], 404);
            }
            // Solo el admin puede anular una venta entregada
            if (!$sesion->es(Sesion::ADMINISTRADOR) && $venta['estado'] !== 'Pendiente') {
                return $this->json($response, ['error' => 'Solo se pueden cancelar pedidos pendientes.'], 409);
            }

            $upstream = $dataService->put('ventas/' . rawurlencode($args['id']) . '/cancelar', '{}');
            $response->getBody()->write((string) $upstream->getBody());
            return $response
                ->withHeader(
                    'Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
                ->withStatus($upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    private function detalles(array $lineas): array {
        return array_map(fn($l) => [
            'medicamento_id' => $l['medicamento_id'],
            'cantidad' => $l['cantidad'],
        ], $lineas);
    }

    private function venta(DataService $dataService, string|int $id): ?array {
        $upstream = $dataService->get('ventas/' . rawurlencode((string) $id));
        if ($upstream->getStatusCode() !== 200) {
            return null;
        }
        return json_decode((string) $upstream->getBody(), true)['data'] ?? null;
    }

    private function puedeVer(array $venta, Sesion $sesion): bool {
        return !$sesion->es(Sesion::CLIENTE)
            || ($sesion->perfilId !== null && (int) ($venta['dueno_id'] ?? 0) === $sesion->perfilId);
    }

    private function cuerpo(Request $request): ?array {
        $request->getBody()->rewind();
        $data = json_decode((string) $request->getBody(), true);
        return is_array($data) && json_last_error() === JSON_ERROR_NONE ? $data : null;
    }

    // Reenvía la respuesta de la capa de datos
    private function reenviar(Response $response, callable $llamada): Response {
        try {
            $upstream = $llamada($this->container->get(DataService::class));

            $response->getBody()->write((string) $upstream->getBody());
            return $response
                ->withHeader(
                    'Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
                ->withStatus($upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
