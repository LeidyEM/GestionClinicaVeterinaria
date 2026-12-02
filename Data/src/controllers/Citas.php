<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Cita;
use App\Models\CitaMedicamento;
use App\Models\CitaServicio;
use Illuminate\Database\QueryException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class Citas
{
    private const ESTADOS = ['Programada', 'Atendida', 'Cancelada', 'No asistió'];

    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return $this->json($response, ['error' => 'El id de la cita debe ser un entero positivo.'], 422);
        }

        $cita = $this->detail($id);
        if ($cita === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }

        return $this->json($response, ['data' => $cita], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $offset = filter_var($args['offset'] ?? 0, FILTER_VALIDATE_INT);
        $limit = filter_var($args['limit'] ?? 20, FILTER_VALIDATE_INT);

        if ($offset === false || $offset < 0 || $limit === false || $limit < 1 || $limit > 100) {
            return $this->json($response,
                ['error' => 'El offset debe ser mayor o igual a 0 y el límite debe estar entre 1 y 100.'],
                422);
        }

                $params = $request->getQueryParams();
        $errors = [];

        $query = Cita::query()
            ->select([
                'citas.id', 'citas.fecha_hora', 'citas.estado', 'citas.motivo', 'citas.observaciones',
                'citas.mascota_id', 'mascotas.nombre as mascota',
                'duenos.id as dueno_id', 'duenos.nombre_completo as dueno',
                'citas.veterinario_id', 'veterinarios.nombre_completo as veterinario',
                'ev.nombre as especialidad', 'er.nombre as especialidad_remitida', 'citas.cita_origen_id',
            ])
            ->join('mascotas', 'citas.mascota_id', '=', 'mascotas.id')
            ->join('duenos', 'mascotas.dueno_id', '=', 'duenos.id')
            ->join('veterinarios', 'citas.veterinario_id', '=', 'veterinarios.id')
            ->join('especialidades as ev', 'veterinarios.especialidad_id', '=', 'ev.id')
            ->leftJoin('especialidades as er', 'citas.especialidad_remitida_id', '=', 'er.id');

        $desde = trim((string) ($params['desde'] ?? ''));
        if ($desde !== '') {
            $desdeDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $desde);
            if ($desdeDt === false || $desdeDt->format('Y-m-d') !== $desde) {
                $errors['desde'] = 'Debe tener el formato Y-m-d.';
            } else {
                $query->whereDate('citas.fecha_hora', '>=', $desde);
            }
        }

                $hasta = trim((string) ($params['hasta'] ?? ''));
        if ($hasta !== '') {
            $hastaDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $hasta);
            if ($hastaDt === false || $hastaDt->format('Y-m-d') !== $hasta) {
                $errors['hasta'] = 'Debe tener el formato Y-m-d.';
            } else {
                $query->whereDate('citas.fecha_hora', '<=', $hasta);
            }
        }

        $estado = trim((string) ($params['estado'] ?? ''));
        if ($estado !== '') {
            if (!in_array($estado, self::ESTADOS, true)) {
                $errors['estado'] = 'Debe ser uno de: ' . implode(', ', self::ESTADOS) . '.';
            } else {
                $query->where('citas.estado', $estado);
            }
        }

                foreach (['veterinario_id' => 'citas.veterinario_id', 'mascota_id' => 'citas.mascota_id', 'dueno_id' => 'duenos.id',
                  'cita_origen_id' => 'citas.cita_origen_id'] as $name => $column) {
            $value = trim((string) ($params[$name] ?? ''));
            if ($value === '') {
                continue;
            }
            $id = filter_var($value, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                $errors[$name] = 'Debe ser un entero positivo.';
            } else {
                $query->where($column, $id);
            }
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $total = (clone $query)->count('citas.id');

        $direction = strtolower((string) ($params['orden'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $citas = $query
            ->orderBy('citas.fecha_hora', $direction)
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();
        $citas = $this->conTotal($citas);

        return $this->json($response, [
            'data' => $citas,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total
            ]
        ], 200);
    }     

        public function readMascota(Request $request, Response $response, array $args): Response
    {
        $mascotaId = filter_var($args['id'] ?? $request->getQueryParams()['mascota_id'] ?? null, FILTER_VALIDATE_INT);
        if ($mascotaId === false || $mascotaId < 1) {
            return $this->json($response, ['error' => 'mascota_id debe ser un entero positivo.'], 422);
        }

        $eloquent = $this->container->get('eloquent');
        $citas = $eloquent->connection()->select(
            'CALL sp_obtener_citas_mascota(?)',
            [$mascotaId]
        );

        return $this->json($response, ['data' => $citas], 200);
    }

    public function readVeterinario(Request $request, Response $response, array $args): Response
    {
        $veterinarioId = filter_var($args['id'] ?? $request->getQueryParams()['veterinario_id'] ?? null, FILTER_VALIDATE_INT);
        if ($veterinarioId === false || $veterinarioId < 1) {
            return $this->json($response, ['error' => 'veterinario_id debe ser un entero positivo.'], 422);
        }

        $eloquent = $this->container->get('eloquent');
        $citas = $eloquent->connection()->select(
            'CALL sp_obtener_citas_veterinario(?)',
            [$veterinarioId]
        );

        return $this->json($response, ['data' => $citas], 200);
    }

    public function readDueno(Request $request, Response $response, array $args): Response
    {
        $duenoId = filter_var($args['id'] ?? $request->getQueryParams()['dueno_id'] ?? null, FILTER_VALIDATE_INT);
        if ($duenoId === false || $duenoId < 1) {
            return $this->json($response, ['error' => 'dueno_id debe ser un entero positivo.'], 422);
        }

        $eloquent = $this->container->get('eloquent');
        $citas = $eloquent->connection()->select(
            'CALL sp_obtener_citas_dueno(?)',
            [$duenoId]
        );

        return $this->json($response, ['data' => $citas], 200);
    }

        // Para las citas programadas de un día
    public function agenda(Request $request, Response $response, array $args): Response
    {
        $fecha = (string) ($args['fecha'] ?? '');
        $fechaDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($fechaDt === false || $fechaDt->format('Y-m-d') !== $fecha) {
            return $this->json($response, ['error' => 'La fecha debe tener el formato Y-m-d.'], 422);
        }

        $eloquent = $this->container->get('eloquent');
        $citas = $eloquent->connection()->select('CALL sp_agenda_dia(?)', [$fecha]);

        return $this->json($response, ['data' => $citas], 200);
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $mascotaId = filter_var($data['mascota_id'] ?? null, FILTER_VALIDATE_INT);
        $veterinarioId = filter_var($data['veterinario_id'] ?? null, FILTER_VALIDATE_INT);
        $dateTime = trim((string) ($data['fecha_hora'] ?? ''));
        $reason = isset($data['motivo']) ? trim((string) $data['motivo']) : null;
        $origenId = isset($data['cita_origen_id']) ? filter_var($data['cita_origen_id'], FILTER_VALIDATE_INT) : null;

        $errors = [];
        if ($origenId === false || ($origenId !== null && $origenId < 1)) {
            $errors['cita_origen_id'] = 'Debe ser un entero positivo.';
        }
        if ($mascotaId === false || $mascotaId === null || $mascotaId < 1) {
            $errors['mascota_id'] = 'Debe ser un entero positivo.';
        }
        if ($veterinarioId === false || $veterinarioId === null || $veterinarioId < 1) {
            $errors['veterinario_id'] = 'Debe ser un entero positivo.';
        }
        $parsedDateTime = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $dateTime);
        if ($parsedDateTime === false || $parsedDateTime->format('Y-m-d H:i:s') !== $dateTime) {
            $errors['fecha_hora'] = 'Debe tener el formato Y-m-d H:i:s.';
        }
        if ($reason !== null && $reason === '') {
            $reason = null;
        }
        if ($reason !== null && mb_strlen($reason) > 1000) {
            $errors['motivo'] = 'Debe tener máximo 1000 caracteres.';
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $eloquent->connection()->statement(
                'CALL sp_crear_cita(?, ?, ?, ?, @resultado, @cita_id)',
                [$mascotaId, $veterinarioId, $dateTime, $reason]
            );
            $result = $eloquent->connection()->selectOne('SELECT @resultado AS resultado, @cita_id AS cita_id');
            $message = (string) ($result->resultado ?? '');
        } catch (QueryException $exception) {
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                if (str_contains($message, 'uq_mascota_slot')) {
                    return $this->json($response, ['error' => 'La mascota ya tiene una cita programada a esa hora.'], 409);
                }
                return $this->json($response, ['error' => 'El veterinario ya tiene una cita programada a esa hora.'], 409);
            }

            return $this->json($response, [
                'error' => 'No fue posible agendar la cita. Verifique que la mascota y el veterinario existan.',
            ], 422);
        }

        if (str_starts_with($message, 'Error:')) {
            return $this->json($response, ['error' => $message], 409);
        }

        // Enlaza con la cita de origen
        if ($origenId !== null) {
            Cita::query()->whereKey((int) $result->cita_id)->update(['cita_origen_id' => $origenId]);
        }

        return $this->json($response, ['message' => $message, 'data' => $this->detail((int) $result->cita_id)], 201);
    }  


    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $cita = Cita::find($args['id']);

        if ($cita === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];
        $values = [];

        if (array_key_exists('veterinario_id', $data)) {
            $veterinarioId = filter_var($data['veterinario_id'], FILTER_VALIDATE_INT);
            if ($veterinarioId === false || $veterinarioId < 1) {
                $errors['veterinario_id'] = 'Debe ser un entero positivo.';
            }
            $values['veterinario_id'] = $veterinarioId;
        }

        if (array_key_exists('fecha_hora', $data)) {
            $dateTime = trim((string) $data['fecha_hora']);
            $parsedDateTime = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $dateTime);
            if ($parsedDateTime === false || $parsedDateTime->format('Y-m-d H:i:s') !== $dateTime) {
                $errors['fecha_hora'] = 'Debe tener el formato Y-m-d H:i:s.';
            }
            $values['fecha_hora'] = $dateTime;
        }

        if (array_key_exists('motivo', $data)) {
            $motivo = isset($data['motivo']) ? trim((string) $data['motivo']) : null;
            if ($motivo === '') {
                $motivo = null;
            }
            if ($motivo !== null && mb_strlen($motivo) > 1000) {
                $errors['motivo'] = 'Debe tener máximo 1000 caracteres.';
            }
            $values['motivo'] = $motivo;
        }

        if (array_key_exists('estado', $data)) {
            $estado = $data['estado'];
            if (!in_array($estado, self::ESTADOS, true)) {
                $errors['estado'] = 'Debe ser uno de: ' . implode(', ', self::ESTADOS) . '.';
            }
            $values['estado'] = $estado;
        }

        if (array_key_exists('observaciones', $data)) {
            $observaciones = isset($data['observaciones']) ? trim((string) $data['observaciones']) : null;
            if ($observaciones === '') {
                $observaciones = null;
            }
            if ($observaciones !== null && mb_strlen($observaciones) > 5000) {
                $errors['observaciones'] = 'Debe tener máximo 5000 caracteres.';
            }
            $values['observaciones'] = $observaciones;
        }

        // Nombre de la especialidad a su id (vacío = sin remisión)
        if (array_key_exists('especialidad_remitida', $data)) {
            $especialidad = isset($data['especialidad_remitida']) ? trim((string) $data['especialidad_remitida']) : '';
            $especialidadId = null;
            if ($especialidad !== '') {
                $id = $this->container->get('eloquent')->table('especialidades')->where('nombre', $especialidad)->value('id');
                if ($id === null) {
                    $errors['especialidad_remitida'] = 'Debe ser una de las especialidades registradas.';
                } else {
                    $especialidadId = (int) $id;
                }
            }
            $values['especialidad_remitida_id'] = $especialidadId;
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        if ($values === []) {
            return $this->json($response, ['error' => 'No se recibió ningún campo para actualizar.'], 422);
        }

        try {
            $cita->fill($values)->save();
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
                if (str_contains($message, 'uq_mascota_slot')) {
                    return $this->json($response, ['error' => 'La mascota ya tiene una cita programada a esa hora.'], 409);
                }
                return $this->json($response, ['error' => 'El veterinario ya tiene una cita programada a esa hora.'], 409);
            }
            if ($code === 1452) {
                return $this->json($response, ['error' => 'Uno de los registros referenciados no existe.'], 422);
            }

            throw $exception;
        }

        return $this->json($response, ['data' => $this->detail((int) $cita->id)], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $cita = Cita::find($args['id']);

        if ($cita === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }

        // Los servicios se borran en cascada
        $cita->delete();

        return $this->json($response, ['message' => 'Cita eliminada exitosamente'], 200);
    }

    // Detalle de una cita o si es null
    private function detail(int $id): ?array
    {
        $eloquent = $this->container->get('eloquent');
        $rows = $eloquent->connection()->select('CALL sp_obtener_cita(?)', [$id]);

        if ($rows === []) {
            return null;
        }

        $cita = (array) $rows[0];
        $cita['servicios'] = CitaServicio::query()
            ->select(['cita_servicios.servicio_id', 'servicios.nombre as servicio', 'cita_servicios.precio_cobrado'])
            ->join('servicios', 'cita_servicios.servicio_id', '=', 'servicios.id')
            ->where('cita_servicios.cita_id', $id)
            ->orderBy('servicios.nombre')
            ->get()
            ->toArray();
        $cita['medicamentos'] = CitaMedicamento::query()
            ->select([
                'cita_medicamentos.medicamento_id', 'medicamentos.nombre as medicamento', 'marcas.nombre as marca',
                'medicamentos.presentacion', 'medicamentos.contenido',
                'cita_medicamentos.cantidad', 'cita_medicamentos.dosis', 'cita_medicamentos.entregado',
                'cita_medicamentos.precio_unitario',
            ])
            ->join('medicamentos', 'cita_medicamentos.medicamento_id', '=', 'medicamentos.id')
            ->join('marcas', 'medicamentos.marca_id', '=', 'marcas.id')
            ->where('cita_medicamentos.cita_id', $id)
            ->orderBy('medicamentos.nombre')
            ->get()
            ->toArray();

        return $cita;
    }

    // Total de cada cita, este hace la suma de servicios más los medicamentos entregados
    private function conTotal(array $citas): array
    {
        $ids = array_column($citas, 'id');

        $servicios = CitaServicio::query()
            ->whereIn('cita_id', $ids)
            ->get(['cita_id', 'precio_cobrado'])
            ->groupBy('cita_id');

        $medicamentos = CitaMedicamento::query()
            ->whereIn('cita_id', $ids)
            ->where('entregado', 1)
            ->get(['cita_id', 'cantidad', 'precio_unitario'])
            ->groupBy('cita_id');

        foreach ($citas as $i => $cita) {
            $totalServicios = isset($servicios[$cita['id']]) ? $servicios[$cita['id']]->sum('precio_cobrado') : 0;
            $totalMedicamentos = isset($medicamentos[$cita['id']])
                ? $medicamentos[$cita['id']]->sum(fn($m) => $m->cantidad * $m->precio_unitario)
                : 0;
            $citas[$i]['total'] = (float) ($totalServicios + $totalMedicamentos);
        }

        return $citas;
    }

    private function json(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}

