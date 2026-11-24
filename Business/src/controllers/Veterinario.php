<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use App\Services\Especialidades;
use App\Services\Sesion;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use App\Validators\VeterinarioValidator;

class Veterinario {

    public function __construct(private ContainerInterface $container) {}

    // Lista fija de especialidades (la usan el formulario de veterinarios, el de citas y la remisión)
    public function especialidades(Request $request, Response $response, array $args): Response {
        $response->getBody()->write(json_encode([
            'data' => Especialidades::TODAS,
            'medicina_general' => Especialidades::MEDICINA_GENERAL,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }

    public function read(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');
        $query = $request->getQueryParams();

        try {
            $dataService = $this->container->get(DataService::class);
            $path = isset($args['id']) ? 'veterinarios/' . rawurlencode($args['id']) : 'veterinarios';
            $upstream = $dataService->get($path, $query);
            if ($sesion->es(Sesion::CLIENTE) && $upstream->getStatusCode() === 200) {
                return $this->json($response, $this->publico((string) $upstream->getBody()), 200);
            }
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

    public function filter(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');
        $query = $request->getQueryParams();
        if ($sesion->es(Sesion::CLIENTE)) {
            $query['activo'] = 'true';
        }
        try {
            $dataService = $this->container->get(DataService::class);
            $path = 'veterinarios/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['size']);

            $upstream = $dataService->get($path, $query);
            if ($sesion->es(Sesion::CLIENTE) && $upstream->getStatusCode() === 200) {
                return $this->json($response, $this->publico((string) $upstream->getBody()), 200);
            }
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

    public function create(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');
        try {
            $request->getBody()->rewind();
            $body = (string) $request->getBody();

            $data = json_decode($body, true);

            if(!is_array($data) || json_last_error() !== JSON_ERROR_NONE){
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
            }

            $errors = (new VeterinarioValidator())->validate($data);
            if($errors != []){
                return $this->json($response, ['errors' => $errors], 422);
            }

            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->post('veterinarios', json_encode($data, JSON_THROW_ON_ERROR));

            return $this->json($response, json_decode((string) $upstream->getBody(), true) ?? [],
                $upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    public function update(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');
        try {
            $request->getBody()->rewind();
            $body = (string) $request->getBody();

            $data = json_decode($body, true);

            if(!is_array($data) || json_last_error() !== JSON_ERROR_NONE){
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
            }

            $errors = (new VeterinarioValidator())->validate($data, true);
            if($errors != []){
                return $this->json($response, ['errors' => $errors], 422);
            }

            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->put('veterinarios/' . rawurlencode($args['id']), json_encode($data, JSON_THROW_ON_ERROR));

            return $this->json($response, json_decode((string) $upstream->getBody(), true) ?? [],
                $upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    public function delete(Request $request, Response $response, array $args): Response {
        try {
            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->delete('veterinarios/' . rawurlencode($args['id']));

            return $this->json($response, json_decode((string) $upstream->getBody(), true) ?? [],
                $upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    private function publico(string $body): array {
        $payload = json_decode($body, true);
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        $limpiar = fn(array $v): array => [
            'id' => $v['id'] ?? null,
            'nombre_completo' => $v['nombre_completo'] ?? null,
            'especialidad' => $v['especialidad'] ?? null,
        ];

        if (array_is_list($data)) {
            $activos = array_filter($data, fn($v) => !empty($v['activo']));
            $payload['data'] = array_values(array_map($limpiar, $activos));
        } else {
            $payload['data'] = $limpiar($data);
        }
        return $payload;
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
