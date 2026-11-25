<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Servicio as ServicioModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class Servicio {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $row = ServicioModel::query()
                ->where('servicios.id', $args['id'])
                ->first();

            if ($row === null) {
                return $this->json($response, ['error' => 'Servicio no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $row->toArray()], 200);
        }

        $params = $request->getQueryParams();
        $query = ServicioModel::query();

        $nombre = trim((string) ($params['nombre'] ?? ''));
        if ($nombre !== '') {
            $query->where('nombre', 'like', "%{$nombre}%");
        }

        $activo = (($params['activo'] ?? '') === '' ? null
            : filter_var($params['activo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
        if ($activo !== null) {
            $query->where('activo', $activo);
        }

        $query->orderBy('nombre', 'asc');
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
        $query = ServicioModel::query();

        $nombre = trim((string) ($params['nombre'] ?? ''));
        if ($nombre !== '') {
            $query->where('nombre', 'like', "%{$nombre}%");
        }

        $activo = (($params['activo'] ?? '') === '' ? null
            : filter_var($params['activo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
        if ($activo !== null) {
            $query->where('activo', $activo);
        }

        $total = (clone $query)->count('servicios.id');

        $query->orderBy('nombre', 'asc');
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
        $nombre = trim((string) ($data['nombre'] ?? ''));
        if ($nombre === '' || mb_strlen($nombre) > 100) {
            $errors['nombre'] = 'Es obligatorio y debe tener máximo 100 caracteres.';
        }
        $values['nombre'] = $nombre;

        $descripcion = isset($data['descripcion']) ? trim((string) $data['descripcion']) : null;
        if ($descripcion === '') {
            $descripcion = null;
        }
        if ($descripcion !== null && (mb_strlen($descripcion) > 255)) {
            $errors['descripcion'] = 'Debe tener máximo 255 caracteres.';
        }
        $values['descripcion'] = $descripcion;

        $precio = $data['precio'] ?? null;
        if (!is_numeric($precio) || (float) $precio < 0) {
            $errors['precio'] = 'Debe ser un número mayor o igual a 0.';
        } else {
            $precio = round((float) $precio, 2);
        }
        $values['precio'] = $precio;

        if (array_key_exists('activo', $data)) {
            $activo = filter_var($data['activo'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($activo === null) {
                $errors['activo'] = 'Debe ser verdadero o falso.';
            }
            $values['activo'] = $activo;
        }
        if ($errors === []) {
            $merged = $values;
            $ignoreId = null;
            if (isset($merged['precio']) && (float) $merged['precio'] > 99999999.99) {
                $errors['precio'] = 'El precio es demasiado alto.';
            }
        }
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $row = ServicioModel::create($values);
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
                if (str_contains($message, 'nombre')) {
                    return $this->json($response, ['error' => 'El servicio ya está registrado.'], 409);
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
        $row = ServicioModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Servicio no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];
        $values = [];

        if (array_key_exists('nombre', $data)) {
            $nombre = trim((string) ($data['nombre'] ?? ''));
            if ($nombre === '' || mb_strlen($nombre) > 100) {
                $errors['nombre'] = 'Es obligatorio y debe tener máximo 100 caracteres.';
            }
            $values['nombre'] = $nombre;
        }

        if (array_key_exists('descripcion', $data)) {
            $descripcion = isset($data['descripcion']) ? trim((string) $data['descripcion']) : null;
            if ($descripcion === '') {
                $descripcion = null;
            }
            if ($descripcion !== null && (mb_strlen($descripcion) > 255)) {
                $errors['descripcion'] = 'Debe tener máximo 255 caracteres.';
            }
            $values['descripcion'] = $descripcion;
        }

        if (array_key_exists('precio', $data)) {
            $precio = $data['precio'] ?? null;
            if (!is_numeric($precio) || (float) $precio < 0) {
                $errors['precio'] = 'Debe ser un número mayor o igual a 0.';
            } else {
                $precio = round((float) $precio, 2);
            }
            $values['precio'] = $precio;
        }

        if (array_key_exists('activo', $data)) {
            $activo = filter_var($data['activo'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($activo === null) {
                $errors['activo'] = 'Debe ser verdadero o falso.';
            }
            $values['activo'] = $activo;
        }
        if ($errors === []) {
            $merged = array_merge($row->getAttributes(), $values);
            $ignoreId = $row->id;
            if (isset($merged['precio']) && (float) $merged['precio'] > 99999999.99) {
                $errors['precio'] = 'El precio es demasiado alto.';
            }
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
                if (str_contains($message, 'nombre')) {
                    return $this->json($response, ['error' => 'El servicio ya está registrado.'], 409);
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
        $row = ServicioModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Servicio no encontrado.'], 404);
        }

        // Solo se pueden eliminar los servicios que nunca se han usado en una cita.
        if ($eloquent->table('cita_servicios')->where('servicio_id', $row->id)->exists()) {
            return $this->json($response,
                ['error' => 'No se puede eliminar el servicio porque ya se usó en citas. Desactívelo en su lugar.'], 409);
        }

        try {
            $row->delete();
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
                if (str_contains($message, 'nombre')) {
                    return $this->json($response, ['error' => 'El servicio ya está registrado.'], 409);
                }
                return $this->json($response, ['error' => 'Ya existe un registro con esos datos.'], 409);
            }
            if ($code === 1451) {
                return $this->json($response, ['error' => 'No se puede eliminar porque tiene registros relacionados.'], 409);
            }
            if ($code === 1452) {
                return $this->json($response, ['error' => 'Uno de los registros referenciados no existe.'], 422);
            }
            if ($code === 3819) {
                return $this->json($response, ['error' => 'Alguno de los valores no cumple las restricciones de la base de datos.'], 422);
            }

            throw $exception;
        }

        return $this->json($response, ['message' => 'Servicio eliminado exitosamente'], 200);
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
