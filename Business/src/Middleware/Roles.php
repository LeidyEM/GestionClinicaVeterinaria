<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\Sesion;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

class Roles {

    public function __construct(private array $roles) {}

    public function __invoke(Request $request, RequestHandler $handler): Response {
        $sesion = Sesion::desde($request);

        if ($sesion === null) {
            return $this->error(401, 'Token invalido o ausente.');
        }
        if (!in_array($sesion->rol, $this->roles, true)) {
            return $this->error(403, 'Su rol no tiene permiso para realizar esta acción.');
        }

        return $handler->handle($request->withAttribute('sesion', $sesion));
    }

    private function error(int $status, string $message): Response {
        $response = new SlimResponse($status);
        $response->getBody()->write(json_encode(['error' => $message], JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}
