<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Especie as EspecieModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class Especie {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $row = EspecieModel::query()
                ->where('especies.id', $args['id'])
                ->first();

            if ($row === null) {
                return $this->json($response, ['error' => 'Especie no encontrada.'], 404);
            }

            return $this->json($response, ['data' => $row->toArray()], 200);
        }

        $params = $request->getQueryParams();
        $query = EspecieModel::query();

        $nombre = trim((string) ($params['nombre'] ?? ''));
        if ($nombre !== '') {
            $query->where('nombre', 'like', "%{$nombre}%");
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
        $query = EspecieModel::query();

        $nombre = trim((string) ($params['nombre'] ?? ''));
        if ($nombre !== '') {
            $query->where('nombre', 'like', "%{$nombre}%");
        }

        $total = (clone $query)->count('especies.id');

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
        if ($nombre === '' || mb_strlen($nombre) > 60) {
            $errors['nombre'] = 'Es obligatorio y debe tener máximo 60 caracteres.';
        }
        $values['nombre'] = $nombre;

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $row = EspecieModel::create($values);
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
                if (str_contains($message, 'nombre')) {
                    return $this->json($response, ['error' => 'La especie ya está registrada.'], 409);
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
        $row = EspecieModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Especie no encontrada.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];
        $values = [];

        if (array_key_exists('nombre', $data)) {
            $nombre = trim((string) ($data['nombre'] ?? ''));
            if ($nombre === '' || mb_strlen($nombre) > 60) {
                $errors['nombre'] = 'Es obligatorio y debe tener máximo 60 caracteres.';
            }
            $values['nombre'] = $nombre;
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
                    return $this->json($response, ['error' => 'La especie ya está registrada.'], 409);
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
        $row = EspecieModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Especie no encontrada.'], 404);
        }

        try {
            $row->delete();
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
                if (str_contains($message, 'nombre')) {
                    return $this->json($response, ['error' => 'La especie ya está registrada.'], 409);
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

        return $this->json($response, ['message' => 'Especie eliminada exitosamente'], 200);
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
