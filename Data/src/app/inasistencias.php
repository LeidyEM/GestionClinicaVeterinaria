<?php
declare(strict_types=1);

use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

/*
 * Inasistencias automáticas
 *
 * Antes de atender cualquier petición, las citas que siguen "Programada" pero cuya
 * hora ya pasó se marcan como "No asistió". Así, sin importar quién consulte
 * (administrador, recepción, veterinario o dueño), siempre ve el estado correcto.
 *
 * Se deja un margen después de la hora de la cita para que el veterinario
 * tenga tiempo de atenderla y registrarla aunque vaya un poco atrasado:
 * la cita dura 30 minutos y luego hay 30 minutos de tolerancia.
 */
const MARGEN_INASISTENCIA_MINUTOS = 60;

$app->add(function (Request $request, RequestHandler $handler) use ($container) {
    try {
        // La hora se calcula en PHP (America/Costa_Rica) y no con NOW() de MySQL,
        // porque el servidor de base de datos puede estar en otra zona horaria.
        $corte = (new DateTimeImmutable())
            ->modify('-' . MARGEN_INASISTENCIA_MINUTOS . ' minutes')
            ->format('Y-m-d H:i:s');

        $container->get('eloquent')->connection()->update(
            "UPDATE citas SET estado = 'No asistió' WHERE estado = 'Programada' AND fecha_hora <= ?",
            [$corte]
        );
    } catch (Throwable $e) {
        // Si falla, no se bloquea la petición; se intentará de nuevo en la siguiente
        error_log('No se pudieron marcar las inasistencias: ' . $e->getMessage());
    }

    return $handler->handle($request);
});
