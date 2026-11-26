<?php

declare(strict_types=1);

namespace App\controllers;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use App\Services\LimiteIntentos;
use App\Validators\CambioPasswordValidator;
use App\Validators\CredencialesValidator;
use App\Validators\DuenoValidator;

// Igual que en CitasMedicas, Auth extiende Tokens: login, refresco de sesión y cierre de sesión.
final class Auth extends Tokens {

    public function __construct(ContainerInterface $container) {
        parent::__construct($container);
    }

    public function credentials(Request $request, Response $response): Response {

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $errors = (new CredencialesValidator())->validate(['username' => $username, 'password' => $password]);
        if($errors !== []){
            return $this->json($response, [
                'error' => 'El username y la contraseña son obligatorios'
                ], 422);
        }

        // Después de varios intentos fallidos seguidos se bloquea un rato (fuerza bruta)
        $ip = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '');
        $limite = $this->container->get(LimiteIntentos::class);
        $espera = $limite->bloqueado($ip, $username);
        if ($espera > 0) {
            return $this->json($response, [
                'error' => 'Demasiados intentos fallidos. Intente de nuevo en ' . (int) ceil($espera / 60) . ' minuto(s).'
            ], 429)->withHeader('Retry-After', (string) $espera);
        }

        try{
            $service = $this->container->get(DataService::class);
            $upstream = $service->post('/auth/credentials', json_encode([
                'username' => $username,
                'password' => $password
            ], JSON_THROW_ON_ERROR));
            $credentials = json_decode((string) $upstream->getBody(), true);

            if($upstream->getStatusCode() !== 200 || !is_array($credentials)){
                $limite->fallo($ip, $username);
                return $this->json($response, [
                    'error' => 'Credenciales inválidas'
                ], 401);
            }
            $limite->limpiar($ip, $username);

            $tokens = $this->generarTokens($credentials);
            // Se guarda el token de refresco (como en CitasMedicas)
            $this->guardarTokenRefresco((int) $credentials['id'], $tokens['tkRef']);

            return $this->json($response, $tokens, 200);
        } catch (ConnectException){
            return $this->json($response,['error' => 'El servicio de datos no esta disponible.'], 502);
        } catch (RequestException){
            return $this->json($response,['error' => 'El servicio de datos no esta disponible.'], 502);
        }

    }

    // Renueva la sesión antes de que venza el token de acceso. Es pública (el token de acceso puede
    // estar por vencer), pero exige un token de refresco válido y que coincida con el guardado.
    public function refreshSession(Request $request, Response $response, array $args): Response {
        $body = $request->getParsedBody();
        $tkRef = is_array($body) ? (string) ($body['tkRef'] ?? '') : '';
        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if ($tkRef === '' || $id === false || $id < 1) {
            return $this->json($response, ['error' => 'El token de refresco es obligatorio.'], 422);
        }

        try {
            $credentials = $this->verificarTokenRefresco($id, $tkRef);
            if ($credentials === null) {
                return $this->json($response, ['error' => 'Token de refresco inválido.'], 401);
            }

            $tokens = $this->generarTokens($credentials);
            $this->guardarTokenRefresco($id, $tokens['tkRef']);

            return $this->json($response, $tokens, 200);
        } catch (ConnectException){
            return $this->json($response,['error' => 'El servicio de datos no esta disponible.'], 502);
        } catch (RequestException){
            return $this->json($response,['error' => 'El servicio de datos no esta disponible.'], 502);
        }
    }

    // Cierra la sesión: borra el token de refresco. A diferencia de CitasMedicas exige el JWT
    // y solo permite cerrar la sesión propia, para que nadie pueda cerrar la de otro usuario.
    public function loggout(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');
        if ((int) $args['id'] !== $sesion->usuarioId) {
            return $this->json($response, ['error' => 'Solo puede cerrar su propia sesión.'], 403);
        }

        try {
            $this->guardarTokenRefresco($sesion->usuarioId, '');
            return $this->json($response, ['message' => 'Sesión cerrada correctamente.'], 200);
        } catch (ConnectException){
            return $this->json($response,['error' => 'El servicio de datos no esta disponible.'], 502);
        } catch (RequestException){
            return $this->json($response,['error' => 'El servicio de datos no esta disponible.'], 502);
        }
    }

    public function register(Request $request, Response $response): Response {
        try {
            $request->getBody()->rewind();
            $data = json_decode((string) $request->getBody(), true);

            if(!is_array($data) || json_last_error() !== JSON_ERROR_NONE){
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
            }

            $errors = (new DuenoValidator(true))->validate($data);
            if($errors != []){
                return $this->json($response, ['errors' => $errors], 422);
            }

            $campos = ['nombre_completo', 'tipo_identificacion', 'cedula', 'telefono', 'correo', 'direccion', 'username', 'password'];
            $payload = array_intersect_key($data, array_flip($campos));

            $service = $this->container->get(DataService::class);
            $upstream = $service->post('duenos', json_encode($payload, JSON_THROW_ON_ERROR));

            // Si la cédula ya existe, casi siempre es un cliente que recepción registró en mostrador:
            // ya tiene (o puede tener) cuenta, así que se le dice cómo obtenerla en vez de un error seco.
            if ($upstream->getStatusCode() === 409) {
                $error = (string) (json_decode((string) $upstream->getBody(), true)['error'] ?? '');
                if (str_contains($error, 'cédula')) {
                    return $this->json($response, ['error' => 'Usted ya está registrado en la clínica. '
                        . 'Pida su usuario en recepción o por WhatsApp al 8800-1100.'], 409);
                }
            }

            $response->getBody()->write((string) $upstream->getBody());
            return $response
                ->withHeader('Content-Type', 'application/json; charset=utf-8')
                ->withStatus($upstream->getStatusCode());
        } catch (ConnectException){
            return $this->json($response,['error' => 'El servicio de datos no esta disponible.'], 502);
        } catch (RequestException){
            return $this->json($response,['error' => 'El servicio de datos no esta disponible.'], 502);
        }
    }

    public function me(Request $request, Response $response): Response {
        $sesion = $request->getAttribute('sesion');

        return $this->json($response, ['data' => [
            'id' => $sesion->usuarioId,
            'username' => $sesion->username,
            'rol' => $sesion->rol,
            'perfil_id' => $sesion->perfilId,
            'debe_cambiar_password' => $sesion->debeCambiarPassword,
        ]], 200);
    }

    public function password(Request $request, Response $response): Response {
        $sesion = $request->getAttribute('sesion');

        try {
            $request->getBody()->rewind();
            $data = json_decode((string) $request->getBody(), true);

            if(!is_array($data) || json_last_error() !== JSON_ERROR_NONE){
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
            }

            $errors = (new CambioPasswordValidator())->validate($data);
            if($errors === [] && $data['password_nueva'] === $data['password_actual']){
                $errors['password_nueva'] = 'La contraseña nueva debe ser diferente de la actual.';
            }
            if($errors != []){
                return $this->json($response, ['errors' => $errors], 422);
            }

            $service = $this->container->get(DataService::class);

            // Se comprueba la contraseña actual antes de cambiarla.
            $check = $service->post('/auth/credentials', json_encode([
                'username' => $sesion->username,
                'password' => $data['password_actual'],
            ], JSON_THROW_ON_ERROR));
            if($check->getStatusCode() !== 200){
                return $this->json($response, ['errors' => ['password_actual' => 'La contraseña actual no es correcta.']], 422);
            }

            // La pone el propio usuario: deja de ser temporal
            $upstream = $service->put('usuarios/' . $sesion->usuarioId, json_encode([
                'password' => $data['password_nueva'],
                'debe_cambiar_password' => false,
            ], JSON_THROW_ON_ERROR));

            if($upstream->getStatusCode() !== 200){
                return $this->json($response, ['error' => 'No se pudo actualizar la contraseña.'], 502);
            }

            $respuesta = ['message' => 'Contraseña actualizada exitosamente'];

            // Si tenía la contraseña temporal, su token todavía lo indica: se le da una sesión nueva
            // para que pueda seguir sin volver a iniciar sesión.
            if ($sesion->debeCambiarPassword) {
                $nuevo = $service->post('/auth/credentials', json_encode([
                    'username' => $sesion->username,
                    'password' => $data['password_nueva'],
                ], JSON_THROW_ON_ERROR));
                $credenciales = json_decode((string) $nuevo->getBody(), true);
                if ($nuevo->getStatusCode() === 200 && is_array($credenciales)) {
                    $tokens = $this->generarTokens($credenciales);
                    $this->guardarTokenRefresco((int) $credenciales['id'], $tokens['tkRef']);
                    $respuesta['sesion'] = $tokens;
                }
            }

            return $this->json($response, $respuesta, 200);
        } catch (ConnectException){
            return $this->json($response,['error' => 'El servicio de datos no esta disponible.'], 502);
        } catch (RequestException){
            return $this->json($response,['error' => 'El servicio de datos no esta disponible.'], 502);
        }
    }


    private function json(Response $response, array $payload, int $status): Response {

        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus($status);
    }

}
