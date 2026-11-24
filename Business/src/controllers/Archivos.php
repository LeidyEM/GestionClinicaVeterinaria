<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

// Sirve las fotos de las mascotas pasando por la capa de negocio. Así la capa de datos ya no
// necesita un puerto publicado: el navegador y la app solo hablan con la capa de negocio.
final class Archivos {

    public function __construct(private ContainerInterface $container) {}

    public function mascota(Request $request, Response $response, array $args): Response {
        $archivo = (string) ($args['archivo'] ?? '');
        // Solo nombres generados por la capa de datos (ej. 12.jpg): evita pedir otras rutas (../)
        if (preg_match('/^[0-9]+\.(jpg|jpeg|png|webp)$/', $archivo) !== 1) {
            return $response->withStatus(404);
        }

        try {
            $upstream = $this->container->get(DataService::class)->archivo('uploads/mascotas/' . $archivo);
        } catch (ConnectException | RequestException) {
            return $response->withStatus(502);
        }
        if ($upstream->getStatusCode() !== 200) {
            return $response->withStatus(404);
        }

        $response->getBody()->write((string) $upstream->getBody());
        return $response
            ->withHeader('Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'image/jpeg')
            ->withHeader('Cache-Control', 'public, max-age=300')
            ->withHeader('X-Content-Type-Options', 'nosniff');
    }
}
