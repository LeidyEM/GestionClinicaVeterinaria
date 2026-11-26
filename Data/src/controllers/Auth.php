<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\User;
use Illuminate\Database\Capsule\Manager as Capsule;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class Auth {

    public function __construct(private ContainerInterface $container) {
    }

    public function credentials(Request $request, Response $response): Response {

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $eloquent = $this->container->get('eloquent');
        $user = User::query()->with('rol')->where('username', $username)->where('activo', true)->first();

        if($user === null || !password_verify($password, (string) $user->password)) {
            return $this->json($response, ['error' => 'Credenciales inválidas'], 401);
        }

        return $this->json($response, $this->datosSesion($eloquent, $user), 200);
    }

    // Guarda el token de refresco del usuario (o lo borra si llega vacío, al cerrar sesión).
    // En la base no se guarda el token tal cual sino su resumen SHA-256: si alguien lee la tabla
    // no obtiene un token que pueda usar.
    public function updateTokenRef(Request $request, Response $response, array $args): Response {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $tkRef = trim((string) ($data['tkRef'] ?? ''));

        $this->container->get('eloquent');
        $user = User::find((int) $args['id']);
        if ($user === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado'], 404);
        }

        $user->tkRef = $tkRef === '' ? null : hash('sha256', $tkRef);
        $user->save();

        return $this->json($response, ['message' => 'Token de refresco actualizado'], 200);
    }

    // Devuelve los datos de la sesión si el token de refresco coincide con el guardado
    public function verifyToken(Request $request, Response $response, array $args): Response {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $tkRef = (string) ($data['tkRef'] ?? '');

        $eloquent = $this->container->get('eloquent');
        $user = null;
        if ($tkRef !== '') {
            $user = User::query()->with('rol')
                ->where('id', (int) $args['id'])
                ->where('activo', true)
                ->where('tkRef', hash('sha256', $tkRef))
                ->first();
        }

        if ($user === null) {
            return $this->json($response, ['error' => 'Token de refresco inválido'], 401);
        }

        return $this->json($response, $this->datosSesion($eloquent, $user), 200);
    }

    // Datos que la capa de negocio necesita para armar el JWT
    private function datosSesion(Capsule $eloquent, User $user): array {
        $rol = (string) $user->rol->nombre;

        $tabla = match($rol) {
            'Veterinario' => 'veterinarios',
            'Cliente' => 'duenos',
            default => 'personal',
        };

        $perfil = $eloquent->table($tabla)->where('usuario_id', $user->id)->first(['id', 'nombre_completo']);

        return [
            'id' => (int) $user->id,
            'username' => $user->username,
            'rol_id' => (int) $user->rol_id,
            'rol' => $rol,
            'perfil_id' => $perfil !== null ? (int) $perfil->id : null,
            'nombre_completo' => $perfil->nombre_completo ?? null,
            'debe_cambiar_password' => (bool) $user->debe_cambiar_password,
        ];
    }

    private function json(Response $response, array $payload, int $status): Response {

        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus($status);
    }

}
