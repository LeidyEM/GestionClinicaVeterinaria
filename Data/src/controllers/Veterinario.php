<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Veterinario as VeterinarioModel;
use App\Models\User;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class Veterinario {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $row = $this->consulta()
                ->where('veterinarios.id', $args['id'])
                ->first();

            if ($row === null) {
                return $this->json($response, ['error' => 'Veterinario no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $row->toArray()], 200);
        }

        $params = $request->getQueryParams();
        $query = $this->consulta();

        $nombre = trim((string) ($params['nombre'] ?? $params['nombre_completo'] ?? ''));
        if ($nombre !== '') {
            $query->where('veterinarios.nombre_completo', 'like', "%{$nombre}%");
        }

        $cedula = trim((string) ($params['cedula'] ?? ''));
        if ($cedula !== '') {
            $query->where('veterinarios.cedula', 'like', "%{$cedula}%");
        }

        $especialidad = trim((string) ($params['especialidad'] ?? ''));
        if ($especialidad !== '') {
            $query->where('especialidades.nombre', 'like', "%{$especialidad}%");
        }

        $activo = (($params['activo'] ?? '') === '' ? null
            : filter_var($params['activo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
        if ($activo !== null) {
            $query->where('usuarios.activo', $activo);
        }

        $query->orderBy('veterinarios.nombre_completo', 'asc');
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
        $query = $this->consulta();

        $nombre = trim((string) ($params['nombre'] ?? $params['nombre_completo'] ?? ''));
        if ($nombre !== '') {
            $query->where('veterinarios.nombre_completo', 'like', "%{$nombre}%");
        }

        $cedula = trim((string) ($params['cedula'] ?? ''));
        if ($cedula !== '') {
            $query->where('veterinarios.cedula', 'like', "%{$cedula}%");
        }

        $especialidad = trim((string) ($params['especialidad'] ?? ''));
        if ($especialidad !== '') {
            $query->where('especialidades.nombre', 'like', "%{$especialidad}%");
        }

        $activo = (($params['activo'] ?? '') === '' ? null
            : filter_var($params['activo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
        if ($activo !== null) {
            $query->where('usuarios.activo', $activo);
        }

        $total = (clone $query)->count('veterinarios.id');

        $query->orderBy('veterinarios.nombre_completo', 'asc');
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

        $especialidadId = $this->especialidadId($data['especialidad'] ?? null);
        if ($especialidadId === null) {
            $errors['especialidad'] = 'Es obligatoria y debe ser una de las especialidades registradas.';
        }
        $values['especialidad_id'] = $especialidadId;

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

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $row = $eloquent->connection()->transaction(function () use ($values, $eloquent, $username, $password) {
                $roleId = $eloquent->table('roles')->where('nombre', 'Veterinario')->value('id');
                if ($roleId === null) {
                    throw new \RuntimeException('El rol no está configurado.');
                }
                $user = User::create([
                    'username' => $username,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'rol_id' => $roleId,
                    'activo' => true,
                ]);
                return VeterinarioModel::create($values + ['usuario_id' => $user->id]);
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

        return $this->json($response, ['data' => $this->consulta()->where('veterinarios.id', $row->id)->first()?->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $row = VeterinarioModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Veterinario no encontrado.'], 404);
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

        if (array_key_exists('especialidad', $data)) {
            $especialidadId = $this->especialidadId($data['especialidad']);
            if ($especialidadId === null) {
                $errors['especialidad'] = 'Es obligatoria y debe ser una de las especialidades registradas.';
            }
            $values['especialidad_id'] = $especialidadId;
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

        return $this->json($response, ['data' => $this->consulta()->where('veterinarios.id', $row->id)->first()?->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $row = VeterinarioModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Veterinario no encontrado.'], 404);
        }
        if ($eloquent->table('citas')->where('veterinario_id', $row->id)->exists()) {
            return $this->json($response,
                ['error' => 'No se puede eliminar el veterinario porque tiene citas asignadas. Desactívelo en su lugar.'], 409);
        }

        // Al borrar el usuario, la base elimina también al veterinario y sus horarios (ON DELETE CASCADE).
        User::where('id', $row->usuario_id)->delete();

        return $this->json($response, ['message' => 'Veterinario eliminado exitosamente'], 200);
    }

    // Veterinario con su usuario y el nombre de su especialidad (la tabla guarda solo especialidad_id)
    private function consulta() {
        return VeterinarioModel::query()
            ->select([
                'veterinarios.id', 'veterinarios.usuario_id', 'veterinarios.nombre_completo', 'veterinarios.cedula',
                'veterinarios.especialidad_id', 'especialidades.nombre as especialidad',
                'veterinarios.telefono', 'veterinarios.correo',
                'usuarios.username', 'usuarios.activo',
            ])
            ->join('usuarios', 'veterinarios.usuario_id', '=', 'usuarios.id')
            ->join('especialidades', 'veterinarios.especialidad_id', '=', 'especialidades.id');
    }

    // Busca la especialidad por nombre en el catálogo; null si no existe
    private function especialidadId(mixed $nombre): ?int {
        $nombre = trim((string) ($nombre ?? ''));
        if ($nombre === '') {
            return null;
        }
        $id = $this->container->get('eloquent')->table('especialidades')->where('nombre', $nombre)->value('id');
        return $id === null ? null : (int) $id;
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
