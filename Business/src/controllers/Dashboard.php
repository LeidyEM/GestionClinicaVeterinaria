<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataException;
use App\Services\DataService;
use App\Services\Sesion;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;

// Dashboard según el rol:
//  - Administrador: puede ver todo
//  - Recepcionista: citas de hoy y próximas
//  - Veterinario: su agenda de hoy y las próximas citas
class Dashboard {

    private const DIAS_PROXIMAS = 14;

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $sesion = $request->getAttribute('sesion');

        try {
            $dataService = $this->container->get(DataService::class);

            $hoy = date('Y-m-d');
            $manana = date('Y-m-d', strtotime('+1 day'));
            $limite = date('Y-m-d', strtotime('+' . self::DIAS_PROXIMAS . ' days'));

            // El veterinario solo ve su propia agenda
            $propias = $sesion->es(Sesion::VETERINARIO) ? ['veterinario_id' => $sesion->perfilId] : [];

            $citasHoy = $this->leer($dataService, 'citas/filter/0/100',
                ['desde' => $hoy, 'hasta' => $hoy, 'orden' => 'asc'] + $propias)['data'];
            $proximas = $this->leer($dataService, 'citas/filter/0/10',
                ['desde' => $manana, 'hasta' => $limite, 'estado' => 'Programada', 'orden' => 'asc'] + $propias)['data'];

            $resumen = ['Programada' => 0, 'Atendida' => 0, 'Cancelada' => 0, 'No asistió' => 0];
            foreach ($citasHoy as $cita) {
                $resumen[$cita['estado']] = ($resumen[$cita['estado']] ?? 0) + 1;
            }

            $dashboard = [
                'rol' => $sesion->rol,
                'fecha' => $hoy,
                'citas_hoy' => $citasHoy,
                'resumen_hoy' => [
                    'programadas' => $resumen['Programada'],
                    'atendidas' => $resumen['Atendida'],
                    'canceladas' => $resumen['Cancelada'],
                    'no_asistio' => $resumen['No asistió'],
                    'total' => count($citasHoy),
                ],
                'proximas' => $proximas,
            ];

            if ($sesion->es(Sesion::ADMINISTRADOR)) {
                $dashboard += $this->completo($dataService, $hoy);
            }

            return $this->json($response, ['data' => $dashboard], 200);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        }
        catch (RequestException | DataException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    //Lo que solo ve el administrador que serían los totales del negocio, citas e 
    //ingresos del mes y servicios más pedidos
    private function completo(DataService $dataService, string $hoy): array {
        $anio = (int) date('Y');
        $mes = (int) date('n');
        $desde = date('Y-m-01');
        $hasta = date('Y-m-t');

        $totales = [
            'mascotas' => $this->leer($dataService, 'mascotas/filter/0/1')['pagination']['total'] ?? 0,
            'duenos' => $this->leer($dataService, 'duenos/filter/0/1')['pagination']['total'] ?? 0,
            'veterinarios_activos' => $this->leer($dataService, 'veterinarios/filter/0/1', ['activo' => 'true'])['pagination']['total'] ?? 0,
        ];

        $ingresos = $this->leer($dataService, 'reportes/ingresos-mensuales', ['anio' => $anio]);
        $delMes = $ingresos['data'][$mes - 1] ?? ['ingresos' => 0, 'citas_atendidas' => 0];

        $citasMes = $this->leer($dataService, 'reportes/citas-periodo',
            ['desde' => $desde, 'hasta' => $hasta, 'agrupacion' => 'mes'])['data'][0] ?? null;

        $servicios = $this->leer($dataService, 'reportes/servicios', ['desde' => $desde, 'hasta' => $hasta])['data'];

        return [
            'totales' => $totales,
            'mes' => [
                'desde' => $desde,
                'hasta' => $hasta,
                'ingresos' => $delMes['ingresos'],
                'citas_atendidas' => $delMes['citas_atendidas'],
                'citas' => $citasMes,
            ],
            'ingresos_anio' => $ingresos['total_anual'] ?? 0,
            'servicios_mas_solicitados' => array_slice($servicios, 0, 5),
        ];
    }

    //Lee una ruta de la capa de datos y devuelve el cuerpo completo 
    private function leer(DataService $dataService, string $path, array $query = []): array {
        $upstream = $dataService->get($path, $query);
        $payload = json_decode((string) $upstream->getBody(), true);

        if ($upstream->getStatusCode() !== 200 || !is_array($payload)) {
            throw new DataException("La capa de datos respondió {$upstream->getStatusCode()} en {$path}.");
        }
        return $payload;
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
