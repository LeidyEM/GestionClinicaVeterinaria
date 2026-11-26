<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use App\Services\PasswordTemporal;
use App\Services\Sesion;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use App\Validators\DuenoValidator;

class Dueno {

    //Lo único que un cliente puede cambiar de sus propios datos (la contraseña se cambia en /auth/password).
    private const CAMPOS_CLIENTE = ['telefono', 'correo', 'direccion'];

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        if ($sesion->es(Sesion::CLIENTE) && (!isset($args['id']) || (int) $args['id'] !== $sesion->perfilId)) {
            return $this->json($response, ['error' => 'Solo puede consultar sus propios datos.'], 403);
        }

        try {
            $dataService = $this->container->get(DataService::class);
            $path = isset($args['id']) ? 'duenos/' . rawurlencode($args['id']) : 'duenos';
            $upstream = $dataService->get($path, $request->getQueryParams());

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
        try {
            $dataService = $this->container->get(DataService::class);
            $path = 'duenos/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['size']);

            $upstream = $dataService->get($path, $request->getQueryParams());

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

    // Registro en mostrador. Con crear_cuenta (por defecto sí) se le crea al cliente su cuenta web
    // con un usuario armado con su nombre y una contraseña temporal, que se devuelve una sola vez
    // en "credenciales" para entregársela. Debe cambiarla la primera vez que entre.
    public function create(Request $request, Response $response, array $args): Response {
        try {
            $request->getBody()->rewind();
            $body = (string) $request->getBody();

            $data = json_decode($body, true);

            if(!is_array($data) || json_last_error() !== JSON_ERROR_NONE){
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
            }

            $crearCuenta = filter_var($data['crear_cuenta'] ?? true, FILTER_VALIDATE_BOOLEAN);
            // El usuario y la contraseña ya no los escribe el personal: los genera el sistema
            unset($data['username'], $data['password'], $data['crear_cuenta'], $data['temporal']);

            $errors = (new DuenoValidator())->validate($data);
            if($errors != []){
                return $this->json($response, ['errors' => $errors], 422);
            }

            $password = null;
            if ($crearCuenta) {
                $password = PasswordTemporal::generar();
                $data['password'] = $password;
                $data['temporal'] = true;
            }

            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->post('duenos', json_encode($data, JSON_THROW_ON_ERROR));
            $resultado = json_decode((string) $upstream->getBody(), true) ?? [];

            if ($upstream->getStatusCode() === 201 && $password !== null) {
                $resultado['credenciales'] = $this->credenciales($resultado['data'] ?? [], $password);
            }

            return $this->json($response, $resultado, $upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    // La recepción le crea la cuenta a un cliente registrado en mostrador que todavía no tiene.
    // El usuario y la contraseña temporal los genera el sistema.
    public function createAccount(Request $request, Response $response, array $args): Response {
        try {
            $password = PasswordTemporal::generar();

            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->post('duenos/' . rawurlencode($args['id']) . '/usuario', json_encode([
                'password' => $password,
                'temporal' => true,
            ], JSON_THROW_ON_ERROR));
            $resultado = json_decode((string) $upstream->getBody(), true) ?? [];

            if ($upstream->getStatusCode() === 201) {
                $resultado['credenciales'] = $this->credenciales($resultado['data'] ?? [], $password);
            }

            return $this->json($response, $resultado, $upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    // El cliente olvidó su contraseña: recepción le genera una temporal nueva. Se cierran sus
    // sesiones abiertas y debe cambiarla al entrar.
    public function resetPassword(Request $request, Response $response, array $args): Response {
        try {
            $dataService = $this->container->get(DataService::class);
            $dueno = $dataService->get('duenos/' . rawurlencode($args['id']));
            if ($dueno->getStatusCode() !== 200) {
                return $this->json($response, json_decode((string) $dueno->getBody(), true) ?? [], $dueno->getStatusCode());
            }
            $datos = json_decode((string) $dueno->getBody(), true)['data'] ?? [];
            if (empty($datos['usuario_id'])) {
                return $this->json($response, ['error' => 'El cliente todavía no tiene cuenta web. Créela primero.'], 409);
            }

            $password = PasswordTemporal::generar();
            $upstream = $dataService->put('usuarios/' . rawurlencode((string) $datos['usuario_id']), json_encode([
                'password' => $password,
                'debe_cambiar_password' => true,
            ], JSON_THROW_ON_ERROR));
            if ($upstream->getStatusCode() !== 200) {
                return $this->json($response, json_decode((string) $upstream->getBody(), true) ?? [], $upstream->getStatusCode());
            }

            return $this->json($response, [
                'message' => 'Contraseña temporal generada',
                'credenciales' => $this->credenciales($datos, $password),
            ], 200);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    public function update(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        if ($sesion->es(Sesion::CLIENTE) && (int) $args['id'] !== $sesion->perfilId) {
            return $this->json($response, ['error' => 'Solo puede modificar sus propios datos.'], 403);
        }

        try {
            $request->getBody()->rewind();
            $body = (string) $request->getBody();

            $data = json_decode($body, true);

            if(!is_array($data) || json_last_error() !== JSON_ERROR_NONE){
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
            }

            if ($sesion->es(Sesion::CLIENTE) && array_diff(array_keys($data), self::CAMPOS_CLIENTE) !== []) {
                return $this->json($response,
                    ['error' => 'Solo puede actualizar su teléfono, correo y dirección.'], 403);
            }

            $errors = (new DuenoValidator())->validate($data, true);
            if($errors != []){
                return $this->json($response, ['errors' => $errors], 422);
            }

            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->put('duenos/' . rawurlencode($args['id']), json_encode($data, JSON_THROW_ON_ERROR));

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
            $upstream = $dataService->delete('duenos/' . rawurlencode($args['id']));

            return $this->json($response, json_decode((string) $upstream->getBody(), true) ?? [],
                $upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    // Lo que se le entrega al cliente (se muestra una sola vez; en la base queda encriptada)
    private function credenciales(array $dueno, string $password): array {
        return [
            'nombre_completo' => $dueno['nombre_completo'] ?? null,
            'username' => $dueno['username'] ?? null,
            'password_temporal' => $password,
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
