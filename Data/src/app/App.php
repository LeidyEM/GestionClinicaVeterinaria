<?php

use Slim\Factory\AppFactory;
use Slim\Exception\HttpException;
use DI\Container;
use Psr\Http\Message\ServerRequestInterface as Request;

require __DIR__ . '/../../vendor/autoload.php';


date_default_timezone_set('America/Costa_Rica');

$container = new Container();

$dotenv = Dotenv\Dotenv::createImmutable('/var/www/html');
$dotenv->load();

AppFactory::setContainer($container);

$app = AppFactory::create();
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();

$errorMiddleware = $app->addErrorMiddleware(false, true, true);
$errorMiddleware->setDefaultErrorHandler(function (Request $request, Throwable $exception) use ($app) {
    error_log((string) $exception);

    $status = $exception instanceof HttpException ? $exception->getCode() : 500;
    $message = $exception instanceof HttpException ? $exception->getDescription() : 'Error interno del servidor.';

    $response = $app->getResponseFactory()->createResponse($status);
    $response->getBody()->write(json_encode(['error' => $message], JSON_UNESCAPED_UNICODE));
    return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
});

require_once "routes.php";
require_once "config.php";
require_once "conexion.php";
require_once "eloquent.php";
require_once "inasistencias.php";
require_once "pedidos_vencidos.php";

$app->run();
