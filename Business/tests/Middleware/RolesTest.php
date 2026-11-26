<?php
declare(strict_types=1);

namespace App\Tests\Middleware;

use App\Middleware\Roles;
use Firebase\JWT\JWT;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Response;

// Con contraseña temporal solo se permiten las rutas marcadas (cambiar contraseña, ver la sesión, salir)
final class RolesTest extends TestCase
{
    private const KEY = 'clave-de-prueba-para-los-tests-de-roles-0123456789';

    protected function setUp(): void
    {
        $_ENV['KEY'] = self::KEY;
    }

    public function testConPasswordTemporalSeBloqueanLasDemasRutas(): void
    {
        $respuesta = (new Roles(['Cliente']))($this->peticion(true), $this->siguiente());

        $this->assertSame(403, $respuesta->getStatusCode());
        $cuerpo = json_decode((string) $respuesta->getBody(), true);
        $this->assertSame('CAMBIAR_PASSWORD', $cuerpo['codigo']);
    }

    public function testConPasswordTemporalSePuedeCambiarLaContrasena(): void
    {
        $respuesta = (new Roles(['Cliente'], true))($this->peticion(true), $this->siguiente());

        $this->assertSame(200, $respuesta->getStatusCode());
    }

    public function testSinPasswordTemporalPasaNormal(): void
    {
        $respuesta = (new Roles(['Cliente']))($this->peticion(false), $this->siguiente());

        $this->assertSame(200, $respuesta->getStatusCode());
    }

    public function testOtroRolNoPasa(): void
    {
        $respuesta = (new Roles(['Administrador'], true))($this->peticion(false), $this->siguiente());

        $this->assertSame(403, $respuesta->getStatusCode());
    }

    private function peticion(bool $temporal): ServerRequestInterface
    {
        $token = JWT::encode([
            'sub' => '6', 'username' => 'marialopez', 'rol' => 'Cliente', 'perfil_id' => 1,
            'cambiar_password' => $temporal, 'exp' => time() + 300,
        ], self::KEY, 'HS256');

        return (new ServerRequestFactory())->createServerRequest('GET', '/api/mascotas')
            ->withHeader('Authorization', 'Bearer ' . $token);
    }

    private function siguiente(): RequestHandlerInterface
    {
        return new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(200);
            }
        };
    }
}
