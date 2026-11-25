<?php
declare(strict_types=1);

use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

/*
 * Pedidos en línea vencidos
 *
 * Un pedido en línea aparta las unidades del inventario. Si el cliente no lo retira
 * en DIAS_PARA_RETIRAR días, antes de atender cualquier petición se cancela solo
 * y las unidades vuelven al inventario.
 */
const DIAS_PARA_RETIRAR = 3;

$app->add(function (Request $request, RequestHandler $handler) use ($container) {
    try {
        $corte = (new DateTimeImmutable())
            ->modify('-' . DIAS_PARA_RETIRAR . ' days')
            ->format('Y-m-d H:i:s');

        $db = $container->get('eloquent')->connection();
        $vencidos = $db->table('ventas')
            ->where('origen', 'En línea')
            ->where('estado', 'Pendiente')
            ->where('fecha', '<=', $corte)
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
