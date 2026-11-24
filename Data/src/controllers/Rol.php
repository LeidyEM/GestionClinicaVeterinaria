<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Rol as RolModel;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

// Los roles son fijos (los asigna el sistema), por eso solo hay lectura.
class Rol {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $rol = RolModel::find($args['id']);

            if ($rol === null) {
                return $this->json($response, ['error' => 'Rol no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $rol->toArray()], 200);
        }

        $roles = RolModel::query()->orderBy('id')->get()->toArray();
        return $this->json($response, ['data' => $roles], 200);
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
