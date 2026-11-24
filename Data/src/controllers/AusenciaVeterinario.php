<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\AusenciaVeterinario as AusenciaVeterinarioModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

// Vacaciones e incapacidades de los veterinarios. 
// ?fecha=Y-m-d devuelve las ausencias que cubren ese día.
class AusenciaVeterinario {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $row = AusenciaVeterinarioModel::query()
                ->where('ausencias_veterinario.id', $args['id'])
                ->first();

            if ($row === null) {
                return $this->json($response, ['error' => 'Ausencia no encontrada.'], 404);
            }

            return $this->json($response, ['data' => $row->toArray()], 200);
        }

        $params = $request->getQueryParams();
        $query = AusenciaVeterinarioModel::query();

        $veterinario_id = trim((string) ($params['veterinario_id'] ?? ''));
        if ($veterinario_id !== '') {
            $query->where('veterinario_id', $veterinario_id);
        }

        $fecha = trim((string) ($params['fecha'] ?? ''));
        $fecha_dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($fecha !== '' && $fecha_dt !== false && $fecha_dt->format('Y-m-d') === $fecha) {
            $query->where('fecha_desde', '<=', $fecha)->where('fecha_hasta', '>=', $fecha);
        }

        $query->orderBy('fecha_desde', 'desc');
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
        $query = AusenciaVeterinarioModel::query();

        $veterinario_id = trim((string) ($params['veterinario_id'] ?? ''));
        if ($veterinario_id !== '') {
            $query->where('veterinario_id', $veterinario_id);
        }

        $fecha = trim((string) ($params['fecha'] ?? ''));
        $fecha_dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($fecha !== '' && $fecha_dt !== false && $fecha_dt->format('Y-m-d') === $fecha) {
            $query->where('fecha_desde', '<=', $fecha)->where('fecha_hasta', '>=', $fecha);
        }

        $total = (clone $query)->count('ausencias_veterinario.id');

        $query->orderBy('fecha_desde', 'desc');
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
        $veterinario_id = filter_var($data['veterinario_id'] ?? null, FILTER_VALIDATE_INT);
        if ($veterinario_id === false || $veterinario_id === null || $veterinario_id < 1) {
            $errors['veterinario_id'] = 'Debe ser un entero positivo.';
        }
        $values['veterinario_id'] = $veterinario_id;

        $fecha_desde = trim((string) ($data['fecha_desde'] ?? ''));
        $fecha_desde_dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha_desde);
        if ($fecha_desde_dt === false || $fecha_desde_dt->format('Y-m-d') !== $fecha_desde) {
            $errors['fecha_desde'] = 'Debe tener el formato Y-m-d.';
        }
        $values['fecha_desde'] = $fecha_desde;

        $fecha_hasta = trim((string) ($data['fecha_hasta'] ?? ''));
        $fecha_hasta_dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha_hasta);
        if ($fecha_hasta_dt === false || $fecha_hasta_dt->format('Y-m-d') !== $fecha_hasta) {
            $errors['fecha_hasta'] = 'Debe tener el formato Y-m-d.';
        }
        $values['fecha_hasta'] = $fecha_hasta;

        $motivo = trim((string) ($data['motivo'] ?? ''));
        if ($motivo === '' || mb_strlen($motivo) > 150) {
            $errors['motivo'] = 'Es obligatorio y debe tener máximo 150 caracteres.';
        }
        $values['motivo'] = $motivo;
        if ($errors === []) {
            $merged = $values;
            $ignoreId = null;
            if ($merged['fecha_hasta'] < $merged['fecha_desde']) {
                $errors['fecha_hasta'] = 'No puede ser anterior a la fecha de inicio.';
            }
        }
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $row = AusenciaVeterinarioModel::create($values);
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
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
        $row = AusenciaVeterinarioModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Ausencia no encontrada.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];
        $values = [];

        if (array_key_exists('veterinario_id', $data)) {
            $veterinario_id = filter_var($data['veterinario_id'] ?? null, FILTER_VALIDATE_INT);
            if ($veterinario_id === false || $veterinario_id === null || $veterinario_id < 1) {
                $errors['veterinario_id'] = 'Debe ser un entero positivo.';
            }
            $values['veterinario_id'] = $veterinario_id;
        }

        if (array_key_exists('fecha_desde', $data)) {
            $fecha_desde = trim((string) ($data['fecha_desde'] ?? ''));
            $fecha_desde_dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha_desde);
            if ($fecha_desde_dt === false || $fecha_desde_dt->format('Y-m-d') !== $fecha_desde) {
                $errors['fecha_desde'] = 'Debe tener el formato Y-m-d.';
            }
            $values['fecha_desde'] = $fecha_desde;
        }

        if (array_key_exists('fecha_hasta', $data)) {
            $fecha_hasta = trim((string) ($data['fecha_hasta'] ?? ''));
            $fecha_hasta_dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha_hasta);
            if ($fecha_hasta_dt === false || $fecha_hasta_dt->format('Y-m-d') !== $fecha_hasta) {
                $errors['fecha_hasta'] = 'Debe tener el formato Y-m-d.';
            }
            $values['fecha_hasta'] = $fecha_hasta;
        }

        if (array_key_exists('motivo', $data)) {
            $motivo = trim((string) ($data['motivo'] ?? ''));
            if ($motivo === '' || mb_strlen($motivo) > 150) {
                $errors['motivo'] = 'Es obligatorio y debe tener máximo 150 caracteres.';
            }
            $values['motivo'] = $motivo;
        }
        if ($errors === []) {
            $merged = array_merge($row->getAttributes(), $values);
            $ignoreId = $row->id;
            if ($merged['fecha_hasta'] < $merged['fecha_desde']) {
                $errors['fecha_hasta'] = 'No puede ser anterior a la fecha de inicio.';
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
        $row = AusenciaVeterinarioModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Ausencia no encontrada.'], 404);
        }

        try {
            $row->delete();
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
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

        return $this->json($response, ['message' => 'Ausencia eliminada exitosamente'], 200);
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
