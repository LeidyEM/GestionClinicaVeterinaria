<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use App\Validators\VentaValidator;

// Ventas de mostrador: administración y recepción venden; solo el administrador anula.
class Venta {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        return $this->reenviar($response, fn(DataService $d) => $d->get('ventas/' . rawurlencode($args['id'])));
    }

    public function filter(Request $request, Response $response, array $args): Response {
        $path = 'ventas/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['size']);
        return $this->reenviar($response, fn(DataService $d) => $d->get($path, $request->getQueryParams()));
    }

    public function create(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        $request->getBody()->rewind();
        $data = json_decode((string) $request->getBody(), true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
        }

        $errors = (new VentaValidator())->validate($data);
        if ($errors != []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        // Quién vende sale del token, no del cuerpo
        $venta = [
            'usuario_id' => $sesion->usuarioId,
            'dueno_id' => $data['dueno_id'] ?? null,
            'metodo_pago' => $data['metodo_pago'],
            'observaciones' => $data['observaciones'] ?? null,
            'detalles' => array_map(fn($l) => [
                'medicamento_id' => $l['medicamento_id'],
                'cantidad' => $l['cantidad'],
            ], $data['detalles']),
        ];

        return $this->reenviar($response,
            fn(DataService $d) => $d->post('ventas', json_encode($venta, JSON_THROW_ON_ERROR)));
    }

    public function cancelar(Request $request, Response $response, array $args): Response {
        return $this->reenviar($response,
            fn(DataService $d) => $d->put('ventas/' . rawurlencode($args['id']) . '/cancelar', '{}'));
    }

    // Llama a la capa de datos y devuelve su respuesta tal cual (código y cuerpo)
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
