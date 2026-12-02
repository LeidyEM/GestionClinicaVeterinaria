<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

// Reportes, en este se usan procedimientos almacenados
class Reporte {

    public function __construct(private ContainerInterface $container) {}

    // Citas por período y estado
    public function citasPeriodo(Request $request, Response $response, array $args): Response {
        $errors = [];
        $params = $request->getQueryParams();
        $desde = trim((string) ($params['desde'] ?? date('Y-01-01')));
        $hasta = trim((string) ($params['hasta'] ?? date('Y-12-31')));

        $desdeDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $desde);
        if ($desdeDt === false || $desdeDt->format('Y-m-d') !== $desde) {
            $errors['desde'] = 'Debe tener el formato Y-m-d.';
        }
        $hastaDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $hasta);
        if ($hastaDt === false || $hastaDt->format('Y-m-d') !== $hasta) {
            $errors['hasta'] = 'Debe tener el formato Y-m-d.';
        }
        if ($errors === [] && $hasta < $desde) {
            $errors['hasta'] = 'No puede ser anterior a la fecha inicial.';
        }

        $agrupacion = strtolower((string) ($params['agrupacion'] ?? 'mes'));
        if (!in_array($agrupacion, ['dia', 'mes'], true)) {
            $errors['agrupacion'] = 'Debe ser dia o mes.';
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $eloquent = $this->container->get('eloquent');
        $rows = $eloquent->connection()->select(
            'CALL sp_reporte_citas_periodo(?, ?, ?)',
            [$desde, $hasta, $agrupacion]
        );

        return $this->json($response, [
            'parametros' => ['desde' => $desde, 'hasta' => $hasta, 'agrupacion' => $agrupacion],
            'data' => $rows,
        ], 200);
    }

    // Servicios más solicitados
    public function servicios(Request $request, Response $response, array $args): Response {
        $errors = [];
        $params = $request->getQueryParams();
        $desde = trim((string) ($params['desde'] ?? date('Y-01-01')));
        $hasta = trim((string) ($params['hasta'] ?? date('Y-12-31')));

        $desdeDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $desde);
        if ($desdeDt === false || $desdeDt->format('Y-m-d') !== $desde) {
            $errors['desde'] = 'Debe tener el formato Y-m-d.';
        }
        $hastaDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $hasta);
        if ($hastaDt === false || $hastaDt->format('Y-m-d') !== $hasta) {
            $errors['hasta'] = 'Debe tener el formato Y-m-d.';
        }
        if ($errors === [] && $hasta < $desde) {
            $errors['hasta'] = 'No puede ser anterior a la fecha inicial.';
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $eloquent = $this->container->get('eloquent');
        $rows = $eloquent->connection()->select('CALL sp_reporte_servicios(?, ?)', [$desde, $hasta]);

        return $this->json($response, [
            'parametros' => ['desde' => $desde, 'hasta' => $hasta],
            'data' => $rows,
        ], 200);
    }

    // Productos más vendidos
    public function productos(Request $request, Response $response, array $args): Response {
        $errors = [];
        $params = $request->getQueryParams();
        $desde = trim((string) ($params['desde'] ?? date('Y-01-01')));
        $hasta = trim((string) ($params['hasta'] ?? date('Y-12-31')));

        $desdeDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $desde);
        if ($desdeDt === false || $desdeDt->format('Y-m-d') !== $desde) {
            $errors['desde'] = 'Debe tener el formato Y-m-d.';
        }
        $hastaDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $hasta);
        if ($hastaDt === false || $hastaDt->format('Y-m-d') !== $hasta) {
            $errors['hasta'] = 'Debe tener el formato Y-m-d.';
        }
        if ($errors === [] && $hasta < $desde) {
            $errors['hasta'] = 'No puede ser anterior a la fecha inicial.';
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $eloquent = $this->container->get('eloquent');
        $rows = $eloquent->connection()->select('CALL sp_reporte_productos(?, ?)', [$desde, $hasta]);

        return $this->json($response, [
            'parametros' => ['desde' => $desde, 'hasta' => $hasta],
            'total_unidades' => array_sum(array_map(fn($r) => (int) $r->unidades, $rows)),
            'total_ingresos' => array_sum(array_map(fn($r) => (float) $r->ingresos, $rows)),
            'data' => $rows,
        ], 200);
    }

    // Ingresos por mes, los 12 meses
    public function ingresosMensuales(Request $request, Response $response, array $args): Response {
        $anio = filter_var($request->getQueryParams()['anio'] ?? date('Y'), FILTER_VALIDATE_INT);
        if ($anio === false || $anio < 2000 || $anio > 2100) {
            return $this->json($response, ['errors' => ['anio' => 'Debe ser un año entre 2000 y 2100.']], 422);
        }

        $eloquent = $this->container->get('eloquent');
        $rows = $eloquent->connection()->select('CALL sp_reporte_ingresos_mensuales(?)', [$anio]);

        $porMes = [];
        foreach ($rows as $row) {
            $porMes[(int) $row->mes] = $row;
        }

        $data = [];
        for ($mes = 1; $mes <= 12; $mes++) {
            $data[] = [
                'mes' => $mes,
                'citas_atendidas' => (int) ($porMes[$mes]->citas_atendidas ?? 0),
                'ventas' => (int) ($porMes[$mes]->ventas ?? 0),
                'ingresos' => (float) ($porMes[$mes]->ingresos ?? 0),
            ];
        }

        return $this->json($response, [
            'parametros' => ['anio' => $anio],
            'total_anual' => array_sum(array_column($data, 'ingresos')),
            'data' => $data,
        ], 200);
    }

    // Citas por veterinario
    public function citasVeterinario(Request $request, Response $response, array $args): Response {
        $errors = [];
        $params = $request->getQueryParams();
        $desde = trim((string) ($params['desde'] ?? date('Y-01-01')));
        $hasta = trim((string) ($params['hasta'] ?? date('Y-12-31')));

        $desdeDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $desde);
        if ($desdeDt === false || $desdeDt->format('Y-m-d') !== $desde) {
            $errors['desde'] = 'Debe tener el formato Y-m-d.';
        }
        $hastaDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $hasta);
        if ($hastaDt === false || $hastaDt->format('Y-m-d') !== $hasta) {
            $errors['hasta'] = 'Debe tener el formato Y-m-d.';
        }
        if ($errors === [] && $hasta < $desde) {
            $errors['hasta'] = 'No puede ser anterior a la fecha inicial.';
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $eloquent = $this->container->get('eloquent');
        $rows = $eloquent->connection()->select('CALL sp_reporte_citas_veterinario(?, ?)', [$desde, $hasta]);

        return $this->json($response, [
            'parametros' => ['desde' => $desde, 'hasta' => $hasta],
            'data' => $rows,
        ], 200);
    }

    // Mascotas por especie
    public function mascotasEspecie(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $rows = $eloquent->connection()->select('CALL sp_reporte_mascotas_especie()');

        return $this->json($response, ['data' => $rows], 200);
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
