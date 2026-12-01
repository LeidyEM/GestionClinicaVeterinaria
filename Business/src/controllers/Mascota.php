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
use App\Validators\MascotaValidator;

class Mascota {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');
        $query = $request->getQueryParams();

        if ($sesion->es(Sesion::CLIENTE)) {
            $query['dueno_id'] = $sesion->perfilId;
        }

        try {
            $dataService = $this->container->get(DataService::class);

            if (isset($args['id'])) {
                if ($sesion->es(Sesion::CLIENTE)) {
                    $denegado = $this->verificarPropiedad($dataService, $response, $args['id'], $sesion);
                    if ($denegado !== null) {
                        return $denegado;
                    }
                }
                $upstream = $dataService->get('mascotas/' . rawurlencode($args['id']));
            } else {
                $upstream = $dataService->get('mascotas', $query);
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
            $query['dueno_id'] = $sesion->perfilId;
        }

        try {
            $dataService = $this->container->get(DataService::class);
            $path = 'mascotas/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['size']);

            $upstream = $dataService->get($path, $query);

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

            // El cliente solo registra mascotas a su nombre
            if ($sesion->es(Sesion::CLIENTE)) {
                $data['dueno_id'] = $sesion->perfilId;
            }

            $errors = (new MascotaValidator())->validate($data);
            if($errors != []){
                return $this->json($response, ['errors' => $errors], 422);
            }

            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->post('mascotas', json_encode($data, JSON_THROW_ON_ERROR));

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
            $dataService = $this->container->get(DataService::class);

            if ($sesion->es(Sesion::CLIENTE)) {
                $denegado = $this->verificarPropiedad($dataService, $response, $args['id'], $sesion);
                if ($denegado !== null) {
                    return $denegado;
                }
            }

            $request->getBody()->rewind();
            $body = (string) $request->getBody();

            $data = json_decode($body, true);

            if(!is_array($data) || json_last_error() !== JSON_ERROR_NONE){
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
            }

            // El cliente no puede pasar su mascota a otro dueño
            if ($sesion->es(Sesion::CLIENTE)) {
                unset($data['dueno_id']);
            }

            $errors = (new MascotaValidator())->validate($data, true);
            if($errors != []){
                return $this->json($response, ['errors' => $errors], 422);
            }

            $upstream = $dataService->put('mascotas/' . rawurlencode($args['id']), json_encode($data, JSON_THROW_ON_ERROR));

            return $this->json($response, json_decode((string) $upstream->getBody(), true) ?? [],
                $upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    // Este elimina solo si no tiene citas
    public function delete(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        try {
            $dataService = $this->container->get(DataService::class);

            if ($sesion->es(Sesion::CLIENTE)) {
                $denegado = $this->verificarPropiedad($dataService, $response, $args['id'], $sesion);
                if ($denegado !== null) {
                    return $denegado;
                }
            }

            $upstream = $dataService->delete('mascotas/' . rawurlencode($args['id']));

            return $this->json($response, json_decode((string) $upstream->getBody(), true) ?? [],
                $upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    // Para la foto de la mascota
    public function uploadPhoto(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        $file = $request->getUploadedFiles()['foto'] ?? null;
        if ($file === null || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->json($response, ['errors' => ['foto' => 'Debe enviar un archivo en el campo "foto".']], 422);
        }

        try {
            $dataService = $this->container->get(DataService::class);

            if ($sesion->es(Sesion::CLIENTE)) {
                $denegado = $this->verificarPropiedad($dataService, $response, $args['id'], $sesion);
                if ($denegado !== null) {
                    return $denegado;
                }
            }

            $upstream = $dataService->upload(
                'mascotas/' . rawurlencode($args['id']) . '/foto',
                'foto',
                $file->getStream(),
                $file->getClientFilename() ?: 'foto'
            );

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

    // Este verifica que la mascota exista y sea del cliente
    private function verificarPropiedad(DataService $dataService, Response $response, string $id, Sesion $sesion): ?Response {
        $upstream = $dataService->get('mascotas/' . rawurlencode($id));
        if ($upstream->getStatusCode() === 404) {
            return $this->json($response, ['error' => 'Mascota no encontrada.'], 404);
        }

        $payload = json_decode((string) $upstream->getBody(), true);
        if ($upstream->getStatusCode() !== 200 || !is_array($payload)) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
        if ((int) ($payload['data']['dueno_id'] ?? 0) !== $sesion->perfilId) {
            return $this->json($response, ['error' => 'Solo puede gestionar sus propias mascotas.'], 403);
        }
        return null;
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
