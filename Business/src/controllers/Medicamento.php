<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use App\Validators\MedicamentoValidator;

// El inventario de medicamentos
class Medicamento {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $path = isset($args['id']) ? 'medicamentos/' . rawurlencode($args['id']) : 'medicamentos';
        return $this->reenviar($response, fn(DataService $d) => $d->get($path, $request->getQueryParams()));
    }

    public function filter(Request $request, Response $response, array $args): Response {
        $path = 'medicamentos/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['size']);
        return $this->reenviar($response, fn(DataService $d) => $d->get($path, $request->getQueryParams()));
    }

    public function categorias(Request $request, Response $response, array $args): Response {
        return $this->reenviar($response, fn(DataService $d) => $d->get('categorias-medicamento'));
    }

    public function marcas(Request $request, Response $response, array $args): Response {
        return $this->reenviar($response, fn(DataService $d) => $d->get('marcas'));
    }

    public function create(Request $request, Response $response, array $args): Response {
        $data = $this->cuerpo($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
        }

        $errors = (new MedicamentoValidator())->validate($data);
        if ($errors != []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->reenviar($response,
            fn(DataService $d) => $d->post('medicamentos', json_encode($data, JSON_THROW_ON_ERROR)));
    }

    public function update(Request $request, Response $response, array $args): Response {
        $data = $this->cuerpo($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
        }

        $errors = (new MedicamentoValidator())->validate($data, true);
        if ($errors != []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->reenviar($response, fn(DataService $d) =>
            $d->put('medicamentos/' . rawurlencode($args['id']), json_encode($data, JSON_THROW_ON_ERROR)));
    }

    //La entrada de inventario
    public function entrada(Request $request, Response $response, array $args): Response {
        $data = $this->cuerpo($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
        }

        $errors = (new MedicamentoValidator())->validarEntrada($data);
        if ($errors != []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->reenviar($response, fn(DataService $d) =>
            $d->put('medicamentos/' . rawurlencode($args['id']) . '/entrada',
                json_encode(['cantidad' => $data['cantidad']], JSON_THROW_ON_ERROR)));
    }

    public function delete(Request $request, Response $response, array $args): Response {
        return $this->reenviar($response, fn(DataService $d) => $d->delete('medicamentos/' . rawurlencode($args['id'])));
    }

    private function cuerpo(Request $request): ?array {
        $request->getBody()->rewind();
        $data = json_decode((string) $request->getBody(), true);
        return is_array($data) && json_last_error() === JSON_ERROR_NONE ? $data : null;
    }

    // Este reenvía la respuesta de la capa de datos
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
