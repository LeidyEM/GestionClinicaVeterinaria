<?php
declare(strict_types=1);

use Illuminate\Database\ConnectionInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

/*
 * Pedidos en línea vencidos
 *
 * Un pedido en línea aparta las unidades del inventario. El cliente tiene
 * DIAS_PARA_RETIRAR días hábiles para retirarlo: se cuentan desde el día siguiente
 * al pedido y solo los días en que la clínica abre (no domingos ni feriados en que
 * cierra). El plazo vence a la hora de cierre del último de esos días y se guarda
 * en ventas.fecha_limite al hacer el pedido.
 *
 * Antes de atender cualquier petición, los pedidos con el plazo vencido se cancelan
 * solos y las unidades vuelven al inventario.
 */
const DIAS_PARA_RETIRAR = 3;

/**
 * Fecha y hora límite para retirar un pedido hecho en $desde.
 * Devuelve 'Y-m-d H:i:s' (hora de Costa Rica).
 */
function fechaLimiteRetiro(ConnectionInterface $db, DateTimeImmutable $desde): string {
    // Hora de cierre de cada día de la semana (1 = lunes ... 6 = sábado)
    $cierres = [];
    foreach ($db->table('horarios_atencion')->selectRaw('dia_semana, MAX(hora_fin) AS cierre')->groupBy('dia_semana')->get() as $h) {
        $cierres[(int) $h->dia_semana] = (string) $h->cierre;
    }
    if ($cierres === []) {
        // Sin horario configurado: se usan días calendario hasta el final del día
        return $desde->modify('+' . DIAS_PARA_RETIRAR . ' days')->format('Y-m-d') . ' 23:59:59';
    }

    // Feriados en que la clínica cierra dentro de un rango holgado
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
        // Hora de Costa Rica (la de PHP), no la del servidor de MySQL
        $ahora = (new DateTimeImmutable())->format('Y-m-d H:i:s');

        $db = $container->get('eloquent')->connection();
        $vencidos = $db->table('ventas')
            ->where('origen', 'En línea')
            ->where('estado', 'Pendiente')
            ->where('fecha_limite', '<', $ahora)
            ->pluck('id');

        foreach ($vencidos as $ventaId) {
            $db->transaction(function () use ($db, $ventaId) {
                // Se vuelve a revisar dentro de la transacción por si otra petición ya lo canceló
                $sigue = $db->table('ventas')->where('id', $ventaId)->where('estado', 'Pendiente')
                    ->lockForUpdate()->exists();
                if (!$sigue) {
                    return;
                }
                foreach ($db->table('venta_detalles')->where('venta_id', $ventaId)->get() as $d) {
                    $db->table('medicamentos')->where('id', $d->medicamento_id)->increment('stock', (int) $d->cantidad);
                }
                $db->table('ventas')->where('id', $ventaId)->update([
                    'estado' => 'Cancelada',
                    'observaciones' => $db->raw("CONCAT_WS(' | ', observaciones, 'Cancelado automáticamente: no se retiró a tiempo')"),
                ]);
            });
        }
    } catch (Throwable $e) {
        // Si falla, no se bloquea la petición; se intentará de nuevo en la siguiente
        error_log('No se pudieron cancelar los pedidos vencidos: ' . $e->getMessage());
    }

    return $handler->handle($request);
});
