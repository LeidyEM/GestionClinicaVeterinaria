<?php
declare(strict_types=1);

use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

// Marca "No asistió" las citas programadas que pasaron hace más de 60 min
const MARGEN_INASISTENCIA_MINUTOS = 60;

$app->add(function (Request $request, RequestHandler $handler) use ($container) {
    try {
        // Hora de Costa Rica (PHP), no la de MySQL
        $corte = (new DateTimeImmutable())
            ->modify('-' . MARGEN_INASISTENCIA_MINUTOS . ' minutes')
            ->format('Y-m-d H:i:s');

        $container->get('eloquent')->connection()->update(
            "UPDATE citas SET estado = 'No asistió' WHERE estado = 'Programada' AND fecha_hora <= ?",
            [$corte]
        );
    } catch (Throwable $e) {
        // Si falla, se intenta en la siguiente petición
        error_log('No se pudieron marcar las inasistencias: ' . $e->getMessage());
    }

    return $handler->handle($request);
});
