<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\Sesion;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

class Roles {

    // $conPasswordTemporal = true: la ruta también se permite a quien todavía tiene la contraseña
    // temporal (cambiar la contraseña, ver la sesión y cerrarla). Las demás rutas se le niegan.
    public function __construct(private array $roles, private bool $conPasswordTemporal = false) {}

    public function __invoke(Request $request, RequestHandler $handler): Response {
        $sesion = Sesion::desde($request);

        if ($sesion === null) {
            return $this->error(401, 'Token invalido o ausente.');
        }
        if (!in_array($sesion->rol, $this->roles, true)) {
            return $this->error(403, 'Su rol no tiene permiso para realizar esta acción.');
        }
        if ($sesion->debeCambiarPassword && !$this->conPasswordTemporal) {
            return $this->error(403, 'Debe cambiar su contraseña temporal antes de continuar.', 'CAMBIAR_PASSWORD');
        }

        return $handler->handle($request->withAttribute('sesion', $sesion));
    }

    private function error(int $status, string $message, ?string $codigo = null): Response {
        $response = new SlimResponse($status);
        $payload = ['error' => $message] + ($codigo !== null ? ['codigo' => $codigo] : []);
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}
