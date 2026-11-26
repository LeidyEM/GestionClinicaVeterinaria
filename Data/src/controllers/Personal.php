<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Personal as PersonalModel;
use App\Models\User;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

//Administradores y recepcionistas
class Personal {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $row = PersonalModel::query()
            ->select([
                'personal.id', 'personal.usuario_id', 'personal.nombre_completo', 'personal.cedula',
                'personal.telefono', 'personal.correo',
                'usuarios.username', 'usuarios.activo', 'roles.nombre as rol',
            ])
            ->join('usuarios', 'personal.usuario_id', '=', 'usuarios.id')
            ->join('roles', 'usuarios.rol_id', '=', 'roles.id')
                ->where('personal.id', $args['id'])
                ->first();

            if ($row === null) {
                return $this->json($response, ['error' => 'Personal no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $row->toArray()], 200);
        }

        $params = $request->getQueryParams();
        $query = PersonalModel::query()
            ->select([
                'personal.id', 'personal.usuario_id', 'personal.nombre_completo', 'personal.cedula',
                'personal.telefono', 'personal.correo',
                'usuarios.username', 'usuarios.activo', 'roles.nombre as rol',
            ])
            ->join('usuarios', 'personal.usuario_id', '=', 'usuarios.id')
            ->join('roles', 'usuarios.rol_id', '=', 'roles.id');

        $nombre = trim((string) ($params['nombre'] ?? $params['nombre_completo'] ?? ''));
        if ($nombre !== '') {
            $query->where('personal.nombre_completo', 'like', "%{$nombre}%");
        }

        $cedula = trim((string) ($params['cedula'] ?? ''));
        if ($cedula !== '') {
            $query->where('personal.cedula', 'like', "%{$cedula}%");
        }

        $rol = trim((string) ($params['rol'] ?? ''));
        if ($rol !== '') {
            $query->where('roles.nombre', $rol);
        }

        $query->orderBy('personal.nombre_completo', 'asc');
        $rows = $query->get()->toArray();

        return $this->json($response, ['data' => $rows], 200);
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
        $query = PersonalModel::query()
            ->select([
                'personal.id', 'personal.usuario_id', 'personal.nombre_completo', 'personal.cedula',
                'personal.telefono', 'personal.correo',
                'usuarios.username', 'usuarios.activo', 'roles.nombre as rol',
            ])
            ->join('usuarios', 'personal.usuario_id', '=', 'usuarios.id')
            ->join('roles', 'usuarios.rol_id', '=', 'roles.id');

        $nombre = trim((string) ($params['nombre'] ?? $params['nombre_completo'] ?? ''));
        if ($nombre !== '') {
            $query->where('personal.nombre_completo', 'like', "%{$nombre}%");
        }

        $cedula = trim((string) ($params['cedula'] ?? ''));
        if ($cedula !== '') {
            $query->where('personal.cedula', 'like', "%{$cedula}%");
        }

        $rol = trim((string) ($params['rol'] ?? ''));
        if ($rol !== '') {
            $query->where('roles.nombre', $rol);
        }

        $total = (clone $query)->count('personal.id');

        $query->orderBy('personal.nombre_completo', 'asc');
        $rows = $query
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

    public function create(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];
        $values = [];
        $nombre_completo = trim((string) ($data['nombre_completo'] ?? ''));
        if ($nombre_completo === '' || mb_strlen($nombre_completo) > 150) {
            $errors['nombre_completo'] = 'Es obligatorio y debe tener máximo 150 caracteres.';
        }
        $values['nombre_completo'] = $nombre_completo;

        $cedula = trim((string) ($data['cedula'] ?? ''));
        if (preg_match('/^(?:[1-9][0-9]{8}|[1-9][0-9]{10,11})$/', $cedula) !== 1) {
            $errors['cedula'] = 'Es obligatoria: 9 dígitos sin guiones o DIMEX de 11 a 12 dígitos.';
        }
        $values['cedula'] = $cedula;

        $telefono = isset($data['telefono']) ? trim((string) $data['telefono']) : null;
        if ($telefono === '') {
            $telefono = null;
        }
        if ($telefono !== null && (mb_strlen($telefono) > 20)) {
            $errors['telefono'] = 'Debe tener máximo 20 caracteres.';
        }
        $values['telefono'] = $telefono;

        $correo = trim((string) ($data['correo'] ?? ''));
        if ($correo === '' || mb_strlen($correo) > 120) {
            $errors['correo'] = 'Es obligatorio y debe tener máximo 120 caracteres.';
        }
        if (!isset($errors['correo']) && filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            $errors['correo'] = 'Debe ser un correo válido.';
        }
        $values['correo'] = $correo;

        $username = trim((string) ($data['username'] ?? ''));
        if ($username === '' || mb_strlen($username) < 3 || mb_strlen($username) > 50) {
            $errors['username'] = 'Es obligatorio y debe tener entre 3 y 50 caracteres.';
        }

        $password = (string) ($data['password'] ?? '');
        if ($password === '' || mb_strlen($password) < 8 || mb_strlen($password) > 72) {
            $errors['password'] = 'Es obligatorio y debe tener entre 8 y 72 caracteres.';
        }

        $rol = $data['rol'] ?? 'Recepcionista';
        if (!in_array($rol, ['Administrador', 'Recepcionista'], true)) {
            $errors['rol'] = 'Debe ser uno de: Administrador, Recepcionista.';
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $row = $eloquent->connection()->transaction(function () use ($values, $eloquent, $username, $password, $rol) {
                $roleId = $eloquent->table('roles')->where('nombre', $rol)->value('id');
                if ($roleId === null) {
                    throw new \RuntimeException('El rol no está configurado.');
                }
                $user = User::create([
                    'username' => $username,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'rol_id' => $roleId,
                    'activo' => true,
                ]);
                return PersonalModel::create($values + ['usuario_id' => $user->id]);
            });
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
                if (str_contains($message, 'username')) {
                    return $this->json($response, ['error' => 'El nombre de usuario ya está registrado.'], 409);
                }
                if (str_contains($message, 'cedula')) {
                    return $this->json($response, ['error' => 'La cédula ya está registrada.'], 409);
                }
                if (str_contains($message, 'correo')) {
                    return $this->json($response, ['error' => 'El correo ya está registrado.'], 409);
                }
                return $this->json($response, ['error' => 'Ya existe un registro con esos datos.'], 409);
            }
            if ($code === 1452) {
                return $this->json($response, ['error' => 'Uno de los registros referenciados no existe.'], 422);
            }
            if ($code === 3819) {
                return $this->json($response, ['error' => 'Alguno de los valores no cumple las restricciones de la base de datos.'], 422);
            }

            throw $exception;
        }

        return $this->json($response, ['data' => $row->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $row = PersonalModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Personal no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];
        $values = [];

        if (array_key_exists('nombre_completo', $data)) {
            $nombre_completo = trim((string) ($data['nombre_completo'] ?? ''));
            if ($nombre_completo === '' || mb_strlen($nombre_completo) > 150) {
                $errors['nombre_completo'] = 'Es obligatorio y debe tener máximo 150 caracteres.';
            }
            $values['nombre_completo'] = $nombre_completo;
        }

        if (array_key_exists('cedula', $data)) {
            $cedula = trim((string) ($data['cedula'] ?? ''));
            if (preg_match('/^(?:[1-9][0-9]{8}|[1-9][0-9]{10,11})$/', $cedula) !== 1) {
                $errors['cedula'] = 'Es obligatoria: 9 dígitos sin guiones o DIMEX de 11 a 12 dígitos.';
            }
            $values['cedula'] = $cedula;
        }

        if (array_key_exists('telefono', $data)) {
            $telefono = isset($data['telefono']) ? trim((string) $data['telefono']) : null;
            if ($telefono === '') {
                $telefono = null;
            }
            if ($telefono !== null && (mb_strlen($telefono) > 20)) {
                $errors['telefono'] = 'Debe tener máximo 20 caracteres.';
            }
            $values['telefono'] = $telefono;
        }

        if (array_key_exists('correo', $data)) {
            $correo = trim((string) ($data['correo'] ?? ''));
            if ($correo === '' || mb_strlen($correo) > 120) {
                $errors['correo'] = 'Es obligatorio y debe tener máximo 120 caracteres.';
            }
            if (!isset($errors['correo']) && filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
                $errors['correo'] = 'Debe ser un correo válido.';
            }
            $values['correo'] = $correo;
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $row->fill($values)->save();
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
                if (str_contains($message, 'username')) {
                    return $this->json($response, ['error' => 'El nombre de usuario ya está registrado.'], 409);
                }
                if (str_contains($message, 'cedula')) {
                    return $this->json($response, ['error' => 'La cédula ya está registrada.'], 409);
                }
                if (str_contains($message, 'correo')) {
                    return $this->json($response, ['error' => 'El correo ya está registrado.'], 409);
                }
                return $this->json($response, ['error' => 'Ya existe un registro con esos datos.'], 409);
            }
            if ($code === 1452) {
                return $this->json($response, ['error' => 'Uno de los registros referenciados no existe.'], 422);
            }
            if ($code === 3819) {
                return $this->json($response, ['error' => 'Alguno de los valores no cumple las restricciones de la base de datos.'], 422);
            }

            throw $exception;
        }

        return $this->json($response, ['data' => $row->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $row = PersonalModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Personal no encontrado.'], 404);
        }
        // No se puede eliminar al último administrador activo.
        $adminRole = $eloquent->table('roles')->where('nombre', 'Administrador')->value('id');
        $cuenta = $eloquent->table('usuarios')->where('id', $row->usuario_id)->first();
        if ($cuenta !== null && (int) $cuenta->rol_id === (int) $adminRole && $cuenta->activo
            && $eloquent->table('usuarios')->where('rol_id', $adminRole)->where('activo', 1)->count() <= 1) {
            return $this->json($response, ['error' => 'No se puede eliminar al último administrador activo.'], 409);
        }

        // Si registró ventas, se conserva para saber quién vendió: se desactiva su usuario en lugar de eliminarlo
        if ($eloquent->table('ventas')->where('usuario_id', $row->usuario_id)->exists()) {
            return $this->json($response,
                ['error' => 'No se puede eliminar porque registró ventas. Desactive su usuario en su lugar.'], 409);
        }

        // Al borrar el usuario, la base elimina también el registro de personal (ON DELETE CASCADE).
        User::where('id', $row->usuario_id)->delete();

        return $this->json($response, ['message' => 'Personal eliminado exitosamente'], 200);
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
