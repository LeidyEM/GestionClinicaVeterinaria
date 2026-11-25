<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\AgendaService;
use App\Services\DataException;
use App\Services\DataService;
use App\Services\Especialidades;
use App\Services\Sesion;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use App\Validators\AtencionValidator;
use App\Validators\CitasValidator;

class Citas {

    private const HORAS_CANCELACION = 2;

    public function __construct(private ContainerInterface $container) {}

    //Consultas
    public function disponibilidad(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');
        $params = $request->getQueryParams();

        $fecha = trim((string) ($params['fecha'] ?? ''));
        $errors = [];
        if (!$this->esFecha($fecha)) {
            $errors['fecha'] = 'Debe tener el formato Y-m-d.';
        }
        $veterinarioId = null;
        if (($params['veterinario_id'] ?? '') !== '') {
            $veterinarioId = filter_var($params['veterinario_id'], FILTER_VALIDATE_INT);
            if ($veterinarioId === false || $veterinarioId < 1) {
                $errors['veterinario_id'] = 'Debe ser un entero positivo.';
            }
        }
        $mascotaId = null;
        if (($params['mascota_id'] ?? '') !== '') {
            $mascotaId = filter_var($params['mascota_id'], FILTER_VALIDATE_INT);
            if ($mascotaId === false || $mascotaId < 1) {
                $errors['mascota_id'] = 'Debe ser un entero positivo.';
            }
        }
        // Opcional: solo los veterinarios de esa especialidad (Medicina General para "cualquier veterinario")
        $especialidad = trim((string) ($params['especialidad'] ?? ''));
        if ($especialidad !== '' && !Especialidades::existe($especialidad)) {
            $errors['especialidad'] = 'Debe ser una de: ' . implode(', ', Especialidades::TODAS) . '.';
        }
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $dataService = $this->container->get(DataService::class);

            if ($sesion->es(Sesion::CLIENTE) && $mascotaId !== null) {
                $mascota = $this->mascota($dataService, $mascotaId);
                if ($mascota === null || (int) $mascota['dueno_id'] !== $sesion->perfilId) {
                    return $this->json($response, ['error' => 'Solo puede consultar la disponibilidad para sus propias mascotas.'], 403);
                }
            }

            $agenda = $this->container->get(AgendaService::class);
            return $this->json($response, ['data' => $agenda->disponibilidad($fecha, $veterinarioId, $mascotaId, null,
                $especialidad !== '' ? $especialidad : null)], 200);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException | DataException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    public function read(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        try {
            $dataService = $this->container->get(DataService::class);
            $cita = $this->cita($dataService, $args['id']);

            if ($cita === null) {
                return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
            }
            if (!$this->puedeVer($cita, $sesion)) {
                return $this->json($response, ['error' => 'No tiene permiso para ver esta cita.'], 403);
            }

            return $this->json($response, ['data' => $cita], 200);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException | DataException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    // Listado paginado. El veterinario solo ve las suyas y el cliente solo las de sus mascotas.
    public function filter(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');
        $query = $request->getQueryParams();

        if ($sesion->es(Sesion::VETERINARIO)) {
            $query['veterinario_id'] = $sesion->perfilId;
        }
        if ($sesion->es(Sesion::CLIENTE)) {
            $query['dueno_id'] = $sesion->perfilId;
        }

        try {
            $dataService = $this->container->get(DataService::class);
            $path = 'citas/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['size']);

            $upstream = $dataService->get($path, $query);
            $response->getBody()->write((string) $upstream->getBody());
            return $response
                ->withHeader(
                    'Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
                ->withStatus($upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    // Historial de citas de una mascota.
    public function readMascota(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        try {
            $dataService = $this->container->get(DataService::class);

            if ($sesion->es(Sesion::CLIENTE)) {
                $mascota = $this->mascota($dataService, $args['id']);
                if ($mascota === null || (int) $mascota['dueno_id'] !== $sesion->perfilId) {
                    return $this->json($response, ['error' => 'Solo puede consultar las citas de sus propias mascotas.'], 403);
                }
            }

            $upstream = $dataService->get('citas/mascota/' . rawurlencode($args['id']));
            $response->getBody()->write((string) $upstream->getBody());
            return $response
                ->withHeader(
                    'Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
                ->withStatus($upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException | DataException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    //Agenda de un veterinario
    //El veterinario solo puede pedir la suya
    public function readVeterinario(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        if ($sesion->es(Sesion::VETERINARIO) && (int) $args['id'] !== $sesion->perfilId) {
            return $this->json($response, ['error' => 'Solo puede consultar su propia agenda.'], 403);
        }

        try {
            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->get('citas/veterinario/' . rawurlencode($args['id']));
            $response->getBody()->write((string) $upstream->getBody());
            return $response
                ->withHeader(
                    'Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
                ->withStatus($upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    //Citas de todas las mascotas de un dueño
    //El cliente solo puede pedir las suyas
    public function readDueno(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        if ($sesion->es(Sesion::CLIENTE) && (int) $args['id'] !== $sesion->perfilId) {
            return $this->json($response, ['error' => 'Solo puede consultar sus propias citas.'], 403);
        }

        try {
            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->get('citas/dueno/' . rawurlencode($args['id']));
            $response->getBody()->write((string) $upstream->getBody());
            return $response
                ->withHeader(
                    'Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
                ->withStatus($upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    //Agendar
    public function create(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        try {
            $request->getBody()->rewind();
            $body = (string) $request->getBody();

            $data = json_decode($body, true);

            if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
            }

            $errors = (new CitasValidator())->validate($data);
            if ($errors != []) {
                return $this->json($response, ['errors' => $errors], 422);
            }

            $dataService = $this->container->get(DataService::class);
            $agenda = $this->container->get(AgendaService::class);

            $mascota = $this->mascota($dataService, $data['mascota_id']);
            if ($mascota === null) {
                return $this->json($response, ['errors' => ['mascota_id' => 'La mascota no existe.']], 422);
            }
            if ($sesion->es(Sesion::CLIENTE) && (int) $mascota['dueno_id'] !== $sesion->perfilId) {
                return $this->json($response, ['error' => 'Solo puede agendar citas para sus propias mascotas.'], 403);
            }

            $formato = $agenda->validarFechaHora($data['fecha_hora']);
            if ($formato !== null) {
                return $this->json($response, ['errors' => ['fecha_hora' => $formato]], 422);
            }

            // Sin remisión la cita es una consulta general. Con remisión (cita_origen_id) es con la
            // especialidad que indicó el médico en la cita de origen.
            $especialidad = Especialidades::MEDICINA_GENERAL;
            $origenId = isset($data['cita_origen_id']) ? (int) $data['cita_origen_id'] : null;
            if ($origenId !== null) {
                $error = $this->validarRemision($dataService, $origenId, (int) $data['mascota_id']);
                if ($error !== null) {
                    return $this->json($response, ['error' => $error[0]], $error[1]);
                }
                $especialidad = (string) $this->cita($dataService, $origenId)['especialidad_remitida'];
            }

            if (isset($data['veterinario_id'])) {
                $veterinarioId = (int) $data['veterinario_id'];
                if ($origenId !== null) {
                    $veterinario = $this->registro($dataService, 'veterinarios/' . $veterinarioId);
                    if ($veterinario === null || !Especialidades::igual($veterinario['especialidad'] ?? null, $especialidad)) {
                        return $this->json($response, ['errors' => ['veterinario_id' => "La remisión es a {$especialidad}: elija un veterinario de esa especialidad."]], 422);
                    }
                }
                $motivo = $agenda->validar($data['fecha_hora'], $veterinarioId, (int) $data['mascota_id']);
            } else {
                $asignado = $agenda->asignarVeterinario($data['fecha_hora'], (int) $data['mascota_id'], null, $especialidad);
                $veterinarioId = $asignado['veterinario_id'];
                $motivo = $asignado['motivo'];
            }
            if ($motivo !== null) {
                return $this->json($response, ['error' => $motivo], 409);
            }

            $upstream = $dataService->post('citas', json_encode([
                'mascota_id' => (int) $data['mascota_id'],
                'veterinario_id' => $veterinarioId,
                'fecha_hora' => $data['fecha_hora'],
                'motivo' => $data['motivo'] ?? null,
                'cita_origen_id' => $origenId,
            ], JSON_THROW_ON_ERROR));

            return $this->json($response, json_decode((string) $upstream->getBody(), true) ?? [],
                $upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException | DataException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    //Cambios de la recepción
    public function reprogramar(Request $request, Response $response, array $args): Response {
        try {
            $request->getBody()->rewind();
            $data = json_decode((string) $request->getBody(), true);

            if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
            }

            $errors = (new CitasValidator())->validate($data, true);
            if (!isset($data['fecha_hora']) && !isset($errors['fecha_hora'])) {
                $errors['fecha_hora'] = 'Es obligatoria.';
            }
            if ($errors != []) {
                return $this->json($response, ['errors' => $errors], 422);
            }

            $dataService = $this->container->get(DataService::class);
            $cita = $this->cita($dataService, $args['id']);
            if ($cita === null) {
                return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
            }
            if ($cita['estado'] !== 'Programada') {
                return $this->json($response, ['error' => 'Solo se pueden reprogramar citas programadas.'], 409);
            }

            $veterinarioId = (int) ($data['veterinario_id'] ?? $cita['veterinario_id']);
            $agenda = $this->container->get(AgendaService::class);
            $motivo = $agenda->validar($data['fecha_hora'], $veterinarioId, (int) $cita['mascota_id'], (int) $cita['id']);
            if ($motivo !== null) {
                return $this->json($response, ['error' => $motivo], 409);
            }

            $upstream = $dataService->put('citas/' . rawurlencode($args['id']), json_encode([
                'fecha_hora' => $data['fecha_hora'],
                'veterinario_id' => $veterinarioId,
            ], JSON_THROW_ON_ERROR));

            $response->getBody()->write((string) $upstream->getBody());
            return $response
                ->withHeader(
                    'Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
                ->withStatus($upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException | DataException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    //Pasa una cita programada a otro veterinario, en la misma fecha y hora
    public function reasignar(Request $request, Response $response, array $args): Response {
        try {
            $request->getBody()->rewind();
            $data = json_decode((string) $request->getBody(), true);

            if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
            }

            $errors = (new CitasValidator())->validate($data, true);
            if (!isset($data['veterinario_id']) && !isset($errors['veterinario_id'])) {
                $errors['veterinario_id'] = 'Es obligatorio.';
            }
            if (isset($errors['veterinario_id'])) {
                return $this->json($response, ['errors' => ['veterinario_id' => $errors['veterinario_id']]], 422);
            }

            $dataService = $this->container->get(DataService::class);
            $cita = $this->cita($dataService, $args['id']);
            if ($cita === null) {
                return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
            }
            if ($cita['estado'] !== 'Programada') {
                return $this->json($response, ['error' => 'Solo se pueden reasignar citas programadas.'], 409);
            }
            if ((int) $data['veterinario_id'] === (int) $cita['veterinario_id']) {
                return $this->json($response, ['error' => 'La cita ya está asignada a ese veterinario.'], 409);
            }

            $agenda = $this->container->get(AgendaService::class);
            $motivo = $agenda->validar($cita['fecha_hora'], (int) $data['veterinario_id'], (int) $cita['mascota_id'], (int) $cita['id']);
            if ($motivo !== null) {
                return $this->json($response, ['error' => $motivo], 409);
            }

            $upstream = $dataService->put('citas/' . rawurlencode($args['id']), json_encode([
                'veterinario_id' => (int) $data['veterinario_id'],
            ], JSON_THROW_ON_ERROR));

            $response->getBody()->write((string) $upstream->getBody());
            return $response
                ->withHeader(
                    'Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
                ->withStatus($upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException | DataException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    //Administrador y recepción cancelan cualquier cita programada
    //el cliente solo cancela las suyas y hasta 2 horas antes.
    public function cancelar(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        try {
            $dataService = $this->container->get(DataService::class);
            $cita = $this->cita($dataService, $args['id']);

            if ($cita === null) {
                return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
            }
            if (!$this->puedeVer($cita, $sesion)) {
                return $this->json($response, ['error' => 'No tiene permiso para cancelar esta cita.'], 403);
            }
            if ($cita['estado'] !== 'Programada') {
                return $this->json($response, ['error' => 'Solo se pueden cancelar citas programadas.'], 409);
            }

            if ($sesion->es(Sesion::CLIENTE)) {
                $limite = strtotime($cita['fecha_hora']) - self::HORAS_CANCELACION * 3600;
                if (time() > $limite) {
                    return $this->json($response, [
                        'error' => 'Solo puede cancelar hasta ' . self::HORAS_CANCELACION . ' horas antes de la cita. Comuníquese con la recepción.',
                    ], 409);
                }
            }

            $upstream = $dataService->put('citas/' . rawurlencode($args['id']), json_encode([
                'estado' => 'Cancelada',
            ], JSON_THROW_ON_ERROR));

            $response->getBody()->write((string) $upstream->getBody());
            return $response
                ->withHeader(
                    'Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
                ->withStatus($upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException | DataException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    //La recepción lo marca cuando el cliente no llega
    public function noAsistio(Request $request, Response $response, array $args): Response {
        try {
            $dataService = $this->container->get(DataService::class);
            $cita = $this->cita($dataService, $args['id']);

            if ($cita === null) {
                return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
            }
            if ($cita['estado'] !== 'Programada') {
                return $this->json($response, ['error' => 'Solo se puede marcar "No asistió" en citas programadas.'], 409);
            }
            if (strtotime($cita['fecha_hora']) > time()) {
                return $this->json($response, ['error' => 'La cita todavía no ha ocurrido.'], 409);
            }

            $upstream = $dataService->put('citas/' . rawurlencode($args['id']), json_encode([
                'estado' => 'No asistió',
            ], JSON_THROW_ON_ERROR));

            $response->getBody()->write((string) $upstream->getBody());
            return $response
                ->withHeader(
                    'Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
                ->withStatus($upstream->getStatusCode());
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException | DataException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    //Atención del veterinario
    public function atender(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        try {
            $request->getBody()->rewind();
            $data = json_decode((string) $request->getBody(), true);

            if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 400);
            }

            $errors = (new AtencionValidator())->validate($data);
            if ($errors != []) {
                return $this->json($response, ['errors' => $errors], 422);
            }

            $dataService = $this->container->get(DataService::class);
            $cita = $this->cita($dataService, $args['id']);

            if ($cita === null) {
                return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
            }
            if ($sesion->es(Sesion::VETERINARIO) && (int) $cita['veterinario_id'] !== $sesion->perfilId) {
                return $this->json($response, ['error' => 'Solo puede atender sus propias citas.'], 403);
            }
            if (!in_array($cita['estado'], ['Programada', 'Atendida'], true)) {
                return $this->json($response, ['error' => 'Solo se pueden atender citas programadas.'], 409);
            }

            $actuales = array_map(fn($s) => (int) $s['servicio_id'], $cita['servicios'] ?? []);
            $deseados = isset($data['servicios']) ? array_values(array_unique($data['servicios'])) : null;
            $agregar = $deseados === null ? [] : array_values(array_diff($deseados, $actuales));
            $quitar = $deseados === null ? [] : array_values(array_diff($actuales, $deseados));

            foreach ($agregar as $servicioId) {
                $servicio = $this->registro($dataService, 'servicios/' . $servicioId);
                if ($servicio === null || empty($servicio['activo'])) {
                    return $this->json($response, ['errors' => ['servicios' => "El servicio {$servicioId} no existe o está desactivado."]], 422);
                }
            }

            // Solo se remite a una especialidad que tenga al menos un veterinario activo;
            // si no, nadie podría atender la cita del especialista
            $remitida = trim((string) ($data['especialidad_remitida'] ?? ''));
            if ($remitida !== '' && !Especialidades::igual($remitida, $cita['especialidad_remitida'] ?? null)) {
                $upstream = $dataService->get('veterinarios', ['activo' => 'true']);
                $activos = json_decode((string) $upstream->getBody(), true)['data'] ?? [];
                $hayEspecialista = array_filter($activos,
                    fn($v) => Especialidades::igual($v['especialidad'] ?? null, $remitida));
                if ($hayEspecialista === []) {
                    return $this->json($response, ['errors' => ['especialidad_remitida' =>
                        "La clínica no tiene veterinarios activos de {$remitida}: no se puede remitir."]], 422);
                }
            }

            // Receta (opcional). Va primero: si algún medicamento no tiene existencias,
            // la capa de datos no guarda nada y la cita sigue sin atender.
            if (array_key_exists('medicamentos', $data)) {
                $receta = $dataService->put('citas/' . rawurlencode($args['id']) . '/medicamentos',
                    json_encode(['medicamentos' => $data['medicamentos'] ?? []], JSON_THROW_ON_ERROR));
                if ($receta->getStatusCode() !== 200) {
                    $response->getBody()->write((string) $receta->getBody());
                    return $response
                        ->withHeader(
                            'Content-Type', $receta->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
                        ->withStatus($receta->getStatusCode());
                }
            }

            $cambios = [
                'estado' => 'Atendida',
                'observaciones' => $data['observaciones'],
            ];
            // Remisión a un especialista: se guarda (o se quita si llega vacía) solo si viene en el cuerpo
            if (array_key_exists('especialidad_remitida', $data)) {
                $cambios['especialidad_remitida'] = $data['especialidad_remitida'] ?: null;
            }
            $upstream = $dataService->put('citas/' . rawurlencode($args['id']), json_encode($cambios, JSON_THROW_ON_ERROR));
            if ($upstream->getStatusCode() !== 200) {
                $response->getBody()->write((string) $upstream->getBody());
                return $response
                    ->withHeader(
                        'Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
                    ->withStatus($upstream->getStatusCode());
            }

            foreach ($quitar as $servicioId) {
                $dataService->delete('citas/' . rawurlencode($args['id']) . '/servicios/' . $servicioId);
            }
            foreach ($agregar as $servicioId) {
                $dataService->post('citas/' . rawurlencode($args['id']) . '/servicios', json_encode([
                    'servicio_id' => $servicioId,
                ], JSON_THROW_ON_ERROR));
            }

            return $this->json($response, ['data' => $this->cita($dataService, $args['id'])], 200);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException | DataException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    //Apoyo

    // Revisa que la cita de origen tenga una remisión para esa mascota y que todavía no se haya agendado.
    // Devuelve [mensaje, código HTTP] si hay un problema, o null si se puede agendar.
    private function validarRemision(DataService $dataService, int $origenId, int $mascotaId): ?array {
        $origen = $this->cita($dataService, $origenId);
        if ($origen === null) {
            return ['La cita de origen no existe.', 422];
        }
        if ($origen['estado'] !== 'Atendida' || empty($origen['especialidad_remitida'])) {
            return ['La cita de origen no tiene una remisión a especialista.', 422];
        }
        if ((int) $origen['mascota_id'] !== $mascotaId) {
            return ['La remisión es para otra mascota.', 422];
        }

        $upstream = $dataService->get('citas/filter/0/100', ['cita_origen_id' => $origenId]);
        $body = json_decode((string) $upstream->getBody(), true);
        if ($upstream->getStatusCode() !== 200 || !is_array($body)) {
            throw new DataException("La capa de datos respondió {$upstream->getStatusCode()} al buscar remisiones.");
        }
        foreach ($body['data'] ?? [] as $cita) {
            if (in_array($cita['estado'], ['Programada', 'Atendida'], true)) {
                return ['Esta remisión ya tiene una cita con el especialista.', 409];
            }
        }
        return null;
    }

    private function esFecha(string $valor): bool {
        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }

    private function registro(DataService $dataService, string $path): ?array {
        $upstream = $dataService->get($path);
        if ($upstream->getStatusCode() === 404) {
            return null;
        }

        $payload = json_decode((string) $upstream->getBody(), true);
        if ($upstream->getStatusCode() !== 200 || !is_array($payload) || !is_array($payload['data'] ?? null)) {
            throw new DataException("La capa de datos respondió {$upstream->getStatusCode()} en {$path}.");
        }
        return $payload['data'];
    }

    private function cita(DataService $dataService, string|int $id): ?array {
        return $this->registro($dataService, 'citas/' . rawurlencode((string) $id));
    }

    private function mascota(DataService $dataService, string|int $id): ?array {
        return $this->registro($dataService, 'mascotas/' . rawurlencode((string) $id));
    }

    //Administrador y recepción ven todo
    //El veterinario sus citas
    //El cliente las de sus mascotas
    private function puedeVer(array $cita, Sesion $sesion): bool {
        return match ($sesion->rol) {
            Sesion::ADMINISTRADOR, Sesion::RECEPCIONISTA => true,
            Sesion::VETERINARIO => (int) $cita['veterinario_id'] === $sesion->perfilId,
            Sesion::CLIENTE => (int) $cita['dueno_id'] === $sesion->perfilId,
            default => false,
        };
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
