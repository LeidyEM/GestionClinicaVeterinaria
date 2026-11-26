<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Dueno as DuenoModel;
use App\Models\User;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class Dueno {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $row = DuenoModel::query()
            ->select([
                'duenos.id', 'duenos.usuario_id', 'duenos.nombre_completo', 'duenos.tipo_identificacion', 'duenos.cedula',
                'duenos.telefono', 'duenos.correo', 'duenos.direccion',
                'usuarios.username', 'usuarios.activo',
            ])
            ->leftJoin('usuarios', 'duenos.usuario_id', '=', 'usuarios.id')
                ->where('duenos.id', $args['id'])
                ->first();

            if ($row === null) {
                return $this->json($response, ['error' => 'Dueño no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $row->toArray()], 200);
        }

        $params = $request->getQueryParams();
        $query = DuenoModel::query()
            ->select([
                'duenos.id', 'duenos.usuario_id', 'duenos.nombre_completo', 'duenos.tipo_identificacion', 'duenos.cedula',
                'duenos.telefono', 'duenos.correo', 'duenos.direccion',
                'usuarios.username', 'usuarios.activo',
            ])
            ->leftJoin('usuarios', 'duenos.usuario_id', '=', 'usuarios.id');

        $nombre = trim((string) ($params['nombre'] ?? $params['nombre_completo'] ?? ''));
        if ($nombre !== '') {
            $query->where('duenos.nombre_completo', 'like', "%{$nombre}%");
        }

        $cedula = trim((string) ($params['cedula'] ?? ''));
        if ($cedula !== '') {
            $query->where('duenos.cedula', 'like', "%{$cedula}%");
        }

        $telefono = trim((string) ($params['telefono'] ?? ''));
        if ($telefono !== '') {
            $query->where('duenos.telefono', 'like', "%{$telefono}%");
        }

        $query->orderBy('duenos.nombre_completo', 'asc');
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
        $query = DuenoModel::query()
            ->select([
                'duenos.id', 'duenos.usuario_id', 'duenos.nombre_completo', 'duenos.tipo_identificacion', 'duenos.cedula',
                'duenos.telefono', 'duenos.correo', 'duenos.direccion',
                'usuarios.username', 'usuarios.activo',
            ])
            ->leftJoin('usuarios', 'duenos.usuario_id', '=', 'usuarios.id');

        $nombre = trim((string) ($params['nombre'] ?? $params['nombre_completo'] ?? ''));
        if ($nombre !== '') {
            $query->where('duenos.nombre_completo', 'like', "%{$nombre}%");
        }

        $cedula = trim((string) ($params['cedula'] ?? ''));
        if ($cedula !== '') {
            $query->where('duenos.cedula', 'like', "%{$cedula}%");
        }

        $telefono = trim((string) ($params['telefono'] ?? ''));
        if ($telefono !== '') {
            $query->where('duenos.telefono', 'like', "%{$telefono}%");
        }

        $total = (clone $query)->count('duenos.id');

        $query->orderBy('duenos.nombre_completo', 'asc');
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
        $withAccount = isset($data['username']) || isset($data['password']);
        $nombre_completo = trim((string) ($data['nombre_completo'] ?? ''));
        if ($nombre_completo === '' || mb_strlen($nombre_completo) > 150) {
            $errors['nombre_completo'] = 'Es obligatorio y debe tener máximo 150 caracteres.';
        }
        $values['nombre_completo'] = $nombre_completo;

        // NACIONAL: 9 dígitos. DIMEX: 11 o 12 dígitos. Si no se indica, se toma como NACIONAL.
        $tipo = strtoupper(trim((string) ($data['tipo_identificacion'] ?? 'NACIONAL')));
        if (!in_array($tipo, ['NACIONAL', 'DIMEX'], true)) {
            $errors['tipo_identificacion'] = 'Debe ser NACIONAL o DIMEX.';
        }
        $values['tipo_identificacion'] = $tipo;

        $cedula = trim((string) ($data['cedula'] ?? ''));
        $errorCedula = $this->errorIdentificacion($tipo, $cedula);
        if ($errorCedula !== null) {
            $errors['cedula'] = $errorCedula;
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

        $correo = isset($data['correo']) ? trim((string) $data['correo']) : null;
        if ($correo === '') {
            $correo = null;
        }
        if ($correo !== null && (mb_strlen($correo) > 120)) {
            $errors['correo'] = 'Debe tener máximo 120 caracteres.';
        }
        if ($correo !== null && filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            $errors['correo'] = 'Debe ser un correo válido.';
        }
        $values['correo'] = $correo;

        $direccion = isset($data['direccion']) ? trim((string) $data['direccion']) : null;
        if ($direccion === '') {
            $direccion = null;
        }
        if ($direccion !== null && (mb_strlen($direccion) > 255)) {
            $errors['direccion'] = 'Debe tener máximo 255 caracteres.';
        }
        $values['direccion'] = $direccion;

        // Contraseña temporal: la generó la clínica y el cliente debe cambiarla al entrar
        $temporal = filter_var($data['temporal'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($withAccount) {
            $username = trim((string) ($data['username'] ?? ''));
            // Sin usuario: se arma con el nombre (lo usa la cuenta automática de mostrador)
            if ($username === '' && $nombre_completo !== '') {
                $username = $this->usuarioDisponible($nombre_completo);
            }
            if ($username === '' || mb_strlen($username) < 3 || mb_strlen($username) > 50) {
                $errors['username'] = 'Es obligatorio y debe tener entre 3 y 50 caracteres.';
            }

            $password = (string) ($data['password'] ?? '');
            if ($password === '' || mb_strlen($password) < 8 || mb_strlen($password) > 72) {
                $errors['password'] = 'Es obligatorio y debe tener entre 8 y 72 caracteres.';
            }
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $username = $username ?? null;
            $password = $password ?? null;
            $row = $eloquent->connection()->transaction(function () use ($values, $eloquent, $withAccount, $username, $password, $temporal) {
                $userId = null;
                if ($withAccount) {
                    $roleId = $eloquent->table('roles')->where('nombre', 'Cliente')->value('id');
                    if ($roleId === null) {
                        throw new \RuntimeException('El rol no está configurado.');
                    }
                    $user = User::create([
                        'username' => $username,
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                        'rol_id' => $roleId,
                        'activo' => true,
                        'debe_cambiar_password' => $temporal,
                    ]);
                    $userId = $user->id;
                }
                return DuenoModel::create($values + ['usuario_id' => $userId]);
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

        // Si se creó la cuenta se devuelve el usuario (puede haberse generado con el nombre)
        $datos = $row->toArray() + ($withAccount ? ['username' => $username] : []);
        return $this->json($response, ['data' => $datos], 201);
    }

    public function update(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $row = DuenoModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Dueño no encontrado.'], 404);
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

        // Si cambia el tipo o la cédula, se valida la combinación (lo que no venga se toma del registro actual)
        if (array_key_exists('tipo_identificacion', $data) || array_key_exists('cedula', $data)) {
            $tipo = strtoupper(trim((string) ($data['tipo_identificacion'] ?? $row->tipo_identificacion ?? 'NACIONAL')));
            $cedula = trim((string) ($data['cedula'] ?? $row->cedula ?? ''));
            if (!in_array($tipo, ['NACIONAL', 'DIMEX'], true)) {
                $errors['tipo_identificacion'] = 'Debe ser NACIONAL o DIMEX.';
            } else {
                $errorCedula = $this->errorIdentificacion($tipo, $cedula);
                if ($errorCedula !== null) {
                    $errors['cedula'] = $errorCedula;
                }
            }
            $values['tipo_identificacion'] = $tipo;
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
            $correo = isset($data['correo']) ? trim((string) $data['correo']) : null;
            if ($correo === '') {
                $correo = null;
            }
            if ($correo !== null && (mb_strlen($correo) > 120)) {
                $errors['correo'] = 'Debe tener máximo 120 caracteres.';
            }
            if ($correo !== null && filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
                $errors['correo'] = 'Debe ser un correo válido.';
            }
            $values['correo'] = $correo;
        }

        if (array_key_exists('direccion', $data)) {
            $direccion = isset($data['direccion']) ? trim((string) $data['direccion']) : null;
            if ($direccion === '') {
                $direccion = null;
            }
            if ($direccion !== null && (mb_strlen($direccion) > 255)) {
                $errors['direccion'] = 'Debe tener máximo 255 caracteres.';
            }
            $values['direccion'] = $direccion;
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
        $row = DuenoModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Dueño no encontrado.'], 404);
        }
        if ($eloquent->table('mascotas')->where('dueno_id', $row->id)->exists()) {
            return $this->json($response,
                ['error' => 'No se puede eliminar el dueño porque tiene mascotas registradas.'], 409);
        }
        // Sus compras y pedidos se conservan en el historial de ventas
        if ($eloquent->table('ventas')->where('dueno_id', $row->id)->exists()
            || ($row->usuario_id !== null && $eloquent->table('ventas')->where('usuario_id', $row->usuario_id)->exists())) {
            return $this->json($response,
                ['error' => 'No se puede eliminar el dueño porque tiene compras o pedidos registrados.'], 409);
        }

        $eloquent->connection()->transaction(function () use ($row) {
            $userId = $row->usuario_id;
            $row->delete();
            if ($userId !== null) {
                User::where('id', $userId)->delete();
            }
        });

        return $this->json($response, ['message' => 'Dueño eliminado exitosamente'], 200);
    }

    public function createAccount(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $dueno = DuenoModel::find($args['id']);

        if ($dueno === null) {
            return $this->json($response, ['error' => 'Dueño no encontrado.'], 404);
        }
        if ($dueno->usuario_id !== null) {
            return $this->json($response, ['error' => 'El dueño ya tiene un usuario.'], 409);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $temporal = filter_var($data['temporal'] ?? false, FILTER_VALIDATE_BOOLEAN);
        // Sin usuario: se arma con el nombre del dueño
        if ($username === '') {
            $username = $this->usuarioDisponible((string) $dueno->nombre_completo);
        }

        if ($username === '' || mb_strlen($username) < 3 || mb_strlen($username) > 50) {
            $errors['username'] = 'Es obligatorio y debe tener entre 3 y 50 caracteres.';
        }
        if (mb_strlen($password) < 8 || mb_strlen($password) > 72) {
            $errors['password'] = 'Es obligatorio y debe tener entre 8 y 72 caracteres.';
        }
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $eloquent->connection()->transaction(function () use ($eloquent, $dueno, $username, $password, $temporal) {
                $roleId = $eloquent->table('roles')->where('nombre', 'Cliente')->value('id');
                if ($roleId === null) {
                    throw new \RuntimeException('El rol Cliente no está configurado.');
                }
                $user = User::create([
                    'username' => $username,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'rol_id' => $roleId,
                    'activo' => true,
                    'debe_cambiar_password' => $temporal,
                ]);
                $dueno->usuario_id = $user->id;
                $dueno->save();
            });
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'El nombre de usuario ya está registrado.'], 409);
            }
            throw $exception;
        }

        return $this->json($response, ['data' => $dueno->toArray() + ['username' => $username]], 201);
    }

    // Usuario para la cuenta automática: nombre y primer apellido, sin tildes ni espacios,
    // de 8 a 16 letras minúsculas o números (las mismas reglas del registro). Si ya existe,
    // se le agrega un número: anamorasolano, anamorasolano2…
    private function usuarioDisponible(string $nombreCompleto): string {
        $texto = strtr(mb_strtolower(trim($nombreCompleto)), [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);
        $partes = array_values(array_filter(array_map(
            fn($p) => preg_replace('/[^a-z0-9]/', '', $p),
            preg_split('/\s+/', $texto) ?: []
        )));

        // Nombre + primer apellido; si queda corto se agrega el segundo apellido
        $base = '';
        foreach ($partes as $i => $parte) {
            if ($i >= 2 && mb_strlen($base) >= 8) {
                break;
            }
            $base .= $parte;
        }
        $base = substr($base !== '' ? $base : 'cliente', 0, 14);
        $base = str_pad($base, 8, '0');

        $usuarios = User::query()->where('username', 'like', $base . '%')->pluck('username')->all();
        $candidato = $base;
        for ($n = 2; in_array($candidato, $usuarios, true); $n++) {
            $candidato = substr($base, 0, 16 - strlen((string) $n)) . $n;
        }
        return $candidato;
    }

    // Revisa que la identificación tenga el formato de su tipo. Devuelve el mensaje de error o null.
    private function errorIdentificacion(string $tipo, string $cedula): ?string {
        if ($tipo === 'DIMEX') {
            return preg_match('/^[1-9][0-9]{10,11}$/', $cedula) === 1
                ? null : 'El DIMEX debe tener 11 o 12 dígitos sin guiones y no empezar con 0.';
        }
        return preg_match('/^[1-9][0-9]{8}$/', $cedula) === 1
            ? null : 'La cédula nacional debe tener 9 dígitos sin guiones y no empezar con 0.';
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
