<?php
declare(strict_types=1);

use Illuminate\Database\ConnectionInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

// Cancela los pedidos en línea que no se retiraron a tiempo y devuelve el stock
const DIAS_PARA_RETIRAR = 3;

// Fecha límite es de 3 días hábiles, a la hora de cierre
function fechaLimiteRetiro(ConnectionInterface $db, DateTimeImmutable $desde): string {
    // Hora de cierre por día, el 1 = lunes, etc
    $cierres = [];
    foreach ($db->table('horarios_atencion')->get(['dia_semana', 'hora_fin']) as $h) {
        $dia = (int) $h->dia_semana;
        $cierres[$dia] = max($cierres[$dia] ?? '', (string) $h->hora_fin);
    }
    if ($cierres === []) {
        // Sin horario, días calendario
        return $desde->modify('+' . DIAS_PARA_RETIRAR . ' days')->format('Y-m-d') . ' 23:59:59';
    }

    // Feriados en que se cierra
    $hasta = $desde->modify('+60 days');
    $cerrados = $db->table('feriados')
        ->where('clinica_cierra', 1)
        ->whereBetween('fecha', [$desde->format('Y-m-d'), $hasta->format('Y-m-d')])
        ->pluck('fecha')
        ->map(fn($f) => substr((string) $f, 0, 10))
        ->all();

    $dia = $desde;
    $contados = 0;
    while ($contados < DIAS_PARA_RETIRAR && $dia < $hasta) {
        $dia = $dia->modify('+1 day');
        $abre = isset($cierres[(int) $dia->format('N')]) && !in_array($dia->format('Y-m-d'), $cerrados, true);
        if ($abre) {
            $contados++;
        }
    }

    $cierre = $cierres[(int) $dia->format('N')] ?? '23:59:59';
    return $dia->format('Y-m-d') . ' ' . $cierre;
}

$app->add(function (Request $request, RequestHandler $handler) use ($container) {
    try {
        // Hora de Costa Rica
        $ahora = (new DateTimeImmutable())->format('Y-m-d H:i:s');

        $db = $container->get('eloquent')->connection();
        $vencidos = $db->table('ventas')
            ->where('origen', 'En línea')
            ->where('estado', 'Pendiente')
            ->where('fecha_limite', '<', $ahora)
            ->pluck('id');

        foreach ($vencidos as $ventaId) {
            $db->transaction(function () use ($db, $ventaId) {
                // Por si otra petición ya lo canceló
                $venta = $db->table('ventas')->where('id', $ventaId)->where('estado', 'Pendiente')
                    ->lockForUpdate()->first(['observaciones']);
                if ($venta === null) {
                    return;
                }
                foreach ($db->table('venta_detalles')->where('venta_id', $ventaId)->get() as $d) {
                    $db->table('medicamentos')->where('id', $d->medicamento_id)->increment('stock', (int) $d->cantidad);
                }
                $nota = 'Cancelado automáticamente: no se retiró a tiempo';
                $db->table('ventas')->where('id', $ventaId)->update([
                    'estado' => 'Cancelada',
                    'observaciones' => $venta->observaciones ? $venta->observaciones . ' | ' . $nota : $nota,
                ]);
            });
        }
    } catch (Throwable $e) {
        // Si falla, se intenta en la siguiente petición
        error_log('No se pudieron cancelar los pedidos vencidos: ' . $e->getMessage());
    }

    return $handler->handle($request);
});
