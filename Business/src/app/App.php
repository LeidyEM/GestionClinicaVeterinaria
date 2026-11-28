<?php

use Slim\Factory\AppFactory;
use Slim\Exception\HttpException;
use DI\Container;
use JimTools\JwtAuth\Decoder\FirebaseDecoder;
use JimTools\JwtAuth\Exceptions\AuthorizationException;
use JimTools\JwtAuth\Middleware\JwtAuthentication;
use JimTools\JwtAuth\Options;
use JimTools\JwtAuth\Rules\RequestPathRule;
use JimTools\JwtAuth\Secret;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

require __DIR__ . '/../../vendor/autoload.php';

date_default_timezone_set('America/Costa_Rica');

$container = new Container();

$dotenv = Dotenv\Dotenv::createImmutable('/var/www/html');
$dotenv->load();

AppFactory::setContainer($container);

$app = AppFactory::create();

$app->addRoutingMiddleware();
$app->addBodyParsingMiddleware();

require_once "routes.php";
require_once "config.php";

// JWT en todas las rutas menos login, registro, refresco y fotos
$app->add(new JwtAuthentication(
    new Options(isSecure: false),
    new FirebaseDecoder(new Secret($_ENV['KEY'], 'HS256')),
    [new RequestPathRule(['/'], ['/api/auth/login', '/api/auth/register', '/api/auth/refresh-session', '/uploads'])]
));

$errorMiddleware = $app->addErrorMiddleware(false,true,true);
$errorMiddleware->setErrorHandler(AuthorizationException::class,
    function ($request,AuthorizationException $exception, bool $displayErrorDetails) use($app) {
        $response = $app->getResponseFactory()->createResponse(401);
        $response->getBody()->write(json_encode([
            'error' => 'Token invalido o ausente.',
        ], JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
);
// Los errores también salen en JSON
$errorMiddleware->setDefaultErrorHandler(function (ServerRequestInterface $request, Throwable $exception) use ($app) {
    $status = $exception instanceof HttpException ? $exception->getCode() : 500;
    $message = $exception instanceof HttpException ? $exception->getDescription() : 'Error interno del servidor.';

    $response = $app->getResponseFactory()->createResponse($status);
    $response->getBody()->write(json_encode(['error' => $message], JSON_UNESCAPED_UNICODE));
    return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
});

$app->add(function (ServerRequestInterface $request, RequestHandlerInterface $handler) use ($app): ResponseInterface {
	$origin = $request->getHeaderLine('Origin');
	// Orígenes permitidos (ng serve, contenedor y app Android)
	$permitidos = array_map('trim', explode(',',
		$_ENV['CORS_ALLOWED_ORIGINS']
			?? $_ENV['CORS_ALLOWED_ORIGIN']
			?? 'http://localhost:4201,http://127.0.0.1:4201,http://localhost,https://localhost,capacitor://localhost'));
	$permitido = $origin !== '' && in_array($origin, $permitidos, true);

	if ($request->getMethod() === 'OPTIONS' && $permitido) {
		$response = $app->getResponseFactory()->createResponse(204);
	} else {
		$response = $handler->handle($request);
	}

	// Cabeceras de seguridad
	$response = $response
		->withHeader('X-Content-Type-Options', 'nosniff')
		->withHeader('X-Frame-Options', 'DENY')
		->withHeader('Referrer-Policy', 'no-referrer');

	if (!$permitido) {
		return $response;
	}

	return $response
		->withHeader('Access-Control-Allow-Origin', $origin)
		->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
		->withHeader('Access-Control-Allow-Headers', 'Accept, Authorization, Content-Type, Origin, X-Requested-With')
		->withHeader('Vary', 'Origin');
});

$app->run();
