<?php
declare(strict_types=1);

use App\Models\Cita;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

// Este marca "No asistió" las citas programadas que pasaron hace más de 60 minutos
const MARGEN_INASISTENCIA_MINUTOS = 60;

$app->add(function (Request $request, RequestHandler $handler) use ($container) {
    try {
        // Hora de Costa Rica
        $corte = (new DateTimeImmutable())
            ->modify('-' . MARGEN_INASISTENCIA_MINUTOS . ' minutes')
            ->format('Y-m-d H:i:s');

        $container->get('eloquent');
        Cita::query()
            ->where('estado', 'Programada')
            ->where('fecha_hora', '<=', $corte)
            ->update(['estado' => 'No asistió']);
    } catch (Throwable $e) {
        // Si falla, se intenta en la siguiente petición
        error_log('No se pudieron marcar las inasistencias: ' . $e->getMessage());
    }

    return $handler->handle($request);
});
