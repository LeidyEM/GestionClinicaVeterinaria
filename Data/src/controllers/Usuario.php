<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\User;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

// Las cuentas se crean junto con su perfil (personal, veterinario o dueño).
// Aquí solo se consultan, se activan/desactivan y se restablece la contraseña.
class Usuario {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        $query = User::query()
            ->select(['usuarios.id', 'usuarios.username', 'usuarios.rol_id', 'roles.nombre as rol', 'usuarios.activo'])
            ->join('roles', 'usuarios.rol_id', '=', 'roles.id');

        if (isset($args['id'])) {
            $usuario = $query->where('usuarios.id', $args['id'])->first();

            if ($usuario === null) {
                return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $usuario->toArray()], 200);
        }

        $usuarios = $query->orderBy('usuarios.username')->get()->toArray();
        return $this->json($response, ['data' => $usuarios], 200);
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
        $username = trim((string) ($params['username'] ?? ''));
        $rolId = filter_var($params['rol_id'] ?? null, FILTER_VALIDATE_INT);
        $activo = (($params['activo'] ?? '') === '' ? null
            : filter_var($params['activo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));

        $query = User::query()
            ->select(['usuarios.id', 'usuarios.username', 'usuarios.rol_id', 'roles.nombre as rol', 'usuarios.activo'])
            ->join('roles', 'usuarios.rol_id', '=', 'roles.id');

        if ($username !== '') {
            $query->where('usuarios.username', 'like', "%{$username}%");
        }
        if ($rolId !== false && $rolId !== null) {
            $query->where('usuarios.rol_id', $rolId);
        }
        if ($activo !== null) {
            $query->where('usuarios.activo', $activo);
        }

        $total = (clone $query)->count('usuarios.id');

        $rows = $query
            ->orderBy('usuarios.username', 'asc')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $rows,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total
            ]
        ], 200);
    }

    public function update(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $usuario = User::find($args['id']);

        if ($usuario === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];
        $changes = 0;

        if (array_key_exists('activo', $data)) {
            $activo = filter_var($data['activo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($activo === null) {
                $errors['activo'] = 'Debe ser verdadero o falso.';
            } else {
                // No se puede desactivar al último administrador activo.
                $adminRole = $eloquent->table('roles')->where('nombre', 'Administrador')->value('id');
                if ($activo === false && $usuario->activo && (int) $usuario->rol_id === (int) $adminRole
                    && $eloquent->table('usuarios')->where('rol_id', $adminRole)->where('activo', 1)->count() <= 1) {
                    return $this->json($response, ['error' => 'No se puede desactivar al último administrador activo.'], 409);
                }
                $usuario->activo = $activo;
                $changes++;
            }
        }

        if (array_key_exists('password', $data)) {
            $password = (string) $data['password'];
            if (mb_strlen($password) < 8 || mb_strlen($password) > 72) {
                $errors['password'] = 'Debe tener entre 8 y 72 caracteres.';
            } else {
                $usuario->password = password_hash($password, PASSWORD_DEFAULT);
                // Contraseña temporal (la genera la clínica): debe cambiarla al entrar y se cierran
                // sus sesiones abiertas. Si la cambia el propio usuario, deja de ser temporal.
                $temporal = filter_var($data['debe_cambiar_password'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $usuario->debe_cambiar_password = $temporal;
                if ($temporal) {
                    $usuario->tkRef = null;
                }
                $changes++;
            }
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        if ($changes === 0) {
            return $this->json($response, ['error' => 'No se recibió ningún campo para actualizar.'], 422);
        }

        $usuario->save();

        return $this->json($response, ['data' => [
            'id' => (int) $usuario->id,
            'username' => $usuario->username,
            'rol_id' => (int) $usuario->rol_id,
            'activo' => (bool) $usuario->activo,
            'debe_cambiar_password' => (bool) $usuario->debe_cambiar_password,
        ]], 200);
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
