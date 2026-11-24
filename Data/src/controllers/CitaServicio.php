<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Cita;
use App\Models\CitaServicio as CitaServicioModel;
use App\Models\Servicio;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class CitaServicio {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');

        if (Cita::find($args['id']) === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }

        $servicios = $eloquent->connection()->select(
            'SELECT cs.id, cs.servicio_id, s.nombre AS servicio, cs.precio_cobrado
               FROM cita_servicios cs INNER JOIN servicios s ON cs.servicio_id = s.id
              WHERE cs.cita_id = ? ORDER BY s.nombre',
            [$args['id']]
        );

        return $this->json($response, [
            'data' => $servicios,
            'total' => array_sum(array_column($servicios, 'precio_cobrado')),
        ], 200);
    }

    public function create(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $cita = Cita::find($args['id']);

        if ($cita === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $servicioId = filter_var($data['servicio_id'] ?? null, FILTER_VALIDATE_INT);
        if ($servicioId === false || $servicioId === null || $servicioId < 1) {
            return $this->json($response, ['errors' => ['servicio_id' => 'Debe ser un entero positivo.']], 422);
        }

        $servicio = Servicio::find($servicioId);
        if ($servicio === null) {
            return $this->json($response, ['errors' => ['servicio_id' => 'El servicio no existe.']], 422);
        }
        if (!$servicio->activo) {
            return $this->json($response, ['errors' => ['servicio_id' => 'El servicio está desactivado.']], 422);
        }

        try {
            CitaServicioModel::create([
                'cita_id' => $cita->id,
                'servicio_id' => $servicio->id,
                'precio_cobrado' => $servicio->precio,
            ]);
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'El servicio ya está agregado a la cita.'], 409);
            }

            throw $exception;
        }

        $servicios = $eloquent->connection()->select(
            'SELECT cs.id, cs.servicio_id, s.nombre AS servicio, cs.precio_cobrado
               FROM cita_servicios cs INNER JOIN servicios s ON cs.servicio_id = s.id
              WHERE cs.cita_id = ? ORDER BY s.nombre',
            [$cita->id]
        );

        return $this->json($response, [
            'data' => $servicios,
            'total' => array_sum(array_column($servicios, 'precio_cobrado')),
        ], 201);
    }

    public function delete(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $row = CitaServicioModel::query()
            ->where('cita_id', $args['id'])
            ->where('servicio_id', $args['servicio_id'])
            ->first();

        if ($row === null) {
            return $this->json($response, ['error' => 'Servicio de la cita no encontrado.'], 404);
        }

        CitaServicioModel::query()->where('id', $row->id)->delete();

        $servicios = $eloquent->connection()->select(
            'SELECT cs.id, cs.servicio_id, s.nombre AS servicio, cs.precio_cobrado
               FROM cita_servicios cs INNER JOIN servicios s ON cs.servicio_id = s.id
              WHERE cs.cita_id = ? ORDER BY s.nombre',
            [$args['id']]
        );

        return $this->json($response, [
            'data' => $servicios,
            'total' => array_sum(array_column($servicios, 'precio_cobrado')),
        ], 200);
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
