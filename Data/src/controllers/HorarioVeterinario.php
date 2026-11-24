<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\HorarioVeterinario as HorarioVeterinarioModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

// Bloques de atención de cada veterinario por día de la semana (1 = lunes ... 6 = sábado).
class HorarioVeterinario {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $row = HorarioVeterinarioModel::query()
                ->where('horarios_veterinario.id', $args['id'])
                ->first();

            if ($row === null) {
                return $this->json($response, ['error' => 'Horario del veterinario no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $row->toArray()], 200);
        }

        $params = $request->getQueryParams();
        $query = HorarioVeterinarioModel::query();

        $veterinario_id = trim((string) ($params['veterinario_id'] ?? ''));
        if ($veterinario_id !== '') {
            $query->where('veterinario_id', $veterinario_id);
        }

        $dia_semana = trim((string) ($params['dia_semana'] ?? ''));
        if ($dia_semana !== '') {
            $query->where('dia_semana', $dia_semana);
        }

        $query->orderBy('veterinario_id', 'asc');
        $query->orderBy('dia_semana', 'asc');
        $query->orderBy('hora_inicio', 'asc');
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
        $query = HorarioVeterinarioModel::query();

        $veterinario_id = trim((string) ($params['veterinario_id'] ?? ''));
        if ($veterinario_id !== '') {
            $query->where('veterinario_id', $veterinario_id);
        }

        $dia_semana = trim((string) ($params['dia_semana'] ?? ''));
        if ($dia_semana !== '') {
            $query->where('dia_semana', $dia_semana);
        }

        $total = (clone $query)->count('horarios_veterinario.id');

        $query->orderBy('veterinario_id', 'asc');
        $query->orderBy('dia_semana', 'asc');
        $query->orderBy('hora_inicio', 'asc');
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

        $dia_semana = filter_var($data['dia_semana'] ?? null, FILTER_VALIDATE_INT);
        if ($dia_semana === false || $dia_semana === null || $dia_semana < 1 || $dia_semana > 6) {
            $errors['dia_semana'] = 'Debe ser un entero entre 1 y 6.';
        }
        $values['dia_semana'] = $dia_semana;

        $hora_inicio = trim((string) ($data['hora_inicio'] ?? ''));
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $hora_inicio, $hora_inicio_m) !== 1) {
            $errors['hora_inicio'] = 'Debe tener el formato HH:MM.';
        } else {
            $hora_inicio = sprintf('%s:%s:%s', $hora_inicio_m[1], $hora_inicio_m[2], $hora_inicio_m[3] ?? '00');
        }
        $values['hora_inicio'] = $hora_inicio;

        $hora_fin = trim((string) ($data['hora_fin'] ?? ''));
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $hora_fin, $hora_fin_m) !== 1) {
            $errors['hora_fin'] = 'Debe tener el formato HH:MM.';
        } else {
            $hora_fin = sprintf('%s:%s:%s', $hora_fin_m[1], $hora_fin_m[2], $hora_fin_m[3] ?? '00');
        }
        $values['hora_fin'] = $hora_fin;
        if ($errors === []) {
            $merged = $values;
            $ignoreId = null;
            if ($merged['hora_fin'] <= $merged['hora_inicio']) {
                $errors['hora_fin'] = 'Debe ser posterior a la hora de inicio.';
            } else {
                $overlap = $eloquent->table('horarios_veterinario')
                    ->where('veterinario_id', $merged['veterinario_id'])
                    ->where('dia_semana', $merged['dia_semana'])
                    ->where('hora_inicio', '<', $merged['hora_fin'])
                    ->where('hora_fin', '>', $merged['hora_inicio'])
                    ->when($ignoreId !== null, fn($q) => $q->where('id', '!=', $ignoreId))
                    ->exists();

                if ($overlap) {
                    $errors['hora_inicio'] = 'El bloque se traslapa con otro del mismo día.';
                }
            }
        }
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $row = HorarioVeterinarioModel::create($values);
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
                if (str_contains($message, 'veterinario_id')) {
                    return $this->json($response, ['error' => 'El veterinario ya tiene un bloque que inicia a esa hora ese día.'], 409);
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
        $row = HorarioVeterinarioModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Horario del veterinario no encontrado.'], 404);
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

        if (array_key_exists('dia_semana', $data)) {
            $dia_semana = filter_var($data['dia_semana'] ?? null, FILTER_VALIDATE_INT);
            if ($dia_semana === false || $dia_semana === null || $dia_semana < 1 || $dia_semana > 6) {
                $errors['dia_semana'] = 'Debe ser un entero entre 1 y 6.';
            }
            $values['dia_semana'] = $dia_semana;
        }

        if (array_key_exists('hora_inicio', $data)) {
            $hora_inicio = trim((string) ($data['hora_inicio'] ?? ''));
            if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $hora_inicio, $hora_inicio_m) !== 1) {
                $errors['hora_inicio'] = 'Debe tener el formato HH:MM.';
            } else {
                $hora_inicio = sprintf('%s:%s:%s', $hora_inicio_m[1], $hora_inicio_m[2], $hora_inicio_m[3] ?? '00');
            }
            $values['hora_inicio'] = $hora_inicio;
        }

        if (array_key_exists('hora_fin', $data)) {
            $hora_fin = trim((string) ($data['hora_fin'] ?? ''));
            if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $hora_fin, $hora_fin_m) !== 1) {
                $errors['hora_fin'] = 'Debe tener el formato HH:MM.';
            } else {
                $hora_fin = sprintf('%s:%s:%s', $hora_fin_m[1], $hora_fin_m[2], $hora_fin_m[3] ?? '00');
            }
            $values['hora_fin'] = $hora_fin;
        }
        if ($errors === []) {
            $merged = array_merge($row->getAttributes(), $values);
            $ignoreId = $row->id;
            if ($merged['hora_fin'] <= $merged['hora_inicio']) {
                $errors['hora_fin'] = 'Debe ser posterior a la hora de inicio.';
            } else {
                $overlap = $eloquent->table('horarios_veterinario')
                    ->where('veterinario_id', $merged['veterinario_id'])
                    ->where('dia_semana', $merged['dia_semana'])
                    ->where('hora_inicio', '<', $merged['hora_fin'])
                    ->where('hora_fin', '>', $merged['hora_inicio'])
                    ->when($ignoreId !== null, fn($q) => $q->where('id', '!=', $ignoreId))
                    ->exists();

                if ($overlap) {
                    $errors['hora_inicio'] = 'El bloque se traslapa con otro del mismo día.';
                }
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
                if (str_contains($message, 'veterinario_id')) {
                    return $this->json($response, ['error' => 'El veterinario ya tiene un bloque que inicia a esa hora ese día.'], 409);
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
        $row = HorarioVeterinarioModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Horario del veterinario no encontrado.'], 404);
        }

        try {
            $row->delete();
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
                if (str_contains($message, 'veterinario_id')) {
                    return $this->json($response, ['error' => 'El veterinario ya tiene un bloque que inicia a esa hora ese día.'], 409);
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

        return $this->json($response, ['message' => 'Horario del veterinario eliminado exitosamente'], 200);
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
