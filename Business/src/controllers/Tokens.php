<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Container\ContainerInterface;

// Este genera y valida el JWT y el token de refresco
class Tokens {

    public function __construct(protected ContainerInterface $container) {}

    protected function generarTokens(array $credenciales): array {
        $config = $this->container->get('config');
        $now = time();
        $perfilId = $credenciales['perfil_id'] !== null ? (int) $credenciales['perfil_id'] : null;
        // Marca de contraseña temporal
        $cambiarPassword = (bool) ($credenciales['debe_cambiar_password'] ?? false);

        $payload = [
            'iss' => 'clinica-veterinaria-business',
            'iat' => $now,
            'exp' => $now + $config->jwt_ttl,
            'sub' => (string) $credenciales['id'],
            'username' => $credenciales['username'],
            'rol_id' => (int) $credenciales['rol_id'],
            'rol' => $credenciales['rol'],
            'perfil_id' => $perfilId,
            'cambiar_password' => $cambiarPassword,
        ];

        // El tkRef se guarda en la base para poder invalidarlo
        $payloadRef = [
            'iss' => 'clinica-veterinaria-business',
            'typ' => 'refresh',
            'iat' => $now,
            'exp' => $now + $config->refresh_ttl,
            'sub' => (string) $credenciales['id'],
            'jti' => bin2hex(random_bytes(16)),
        ];

        return [
            'token' => JWT::encode($payload, $config->key, 'HS256'),
            'tkRef' => JWT::encode($payloadRef, $config->key, 'HS256'),
            'expires_in' => $config->jwt_ttl,
            'user' => [
                'id' => (int) $credenciales['id'],
                'username' => $credenciales['username'],
                'rol_id' => (int) $credenciales['rol_id'],
                'rol' => $credenciales['rol'],
                'perfil_id' => $perfilId,
                'nombre_completo' => $credenciales['nombre_completo'] ?? null,
                'debe_cambiar_password' => $cambiarPassword,
            ],
        ];
    }

    // Guarda el tkRef (vacío = cerrar sesión)
    protected function guardarTokenRefresco(int $id, string $tkRef): void {
        $this->container->get(DataService::class)
            ->put('auth/tkref/' . $id, json_encode(['tkRef' => $tkRef], JSON_THROW_ON_ERROR));
    }

    // Valida el tkRef
    protected function verificarTokenRefresco(int $id, string $tkRef): ?array {
        try {
            $claims = (array) JWT::decode($tkRef, new Key($this->container->get('config')->key, 'HS256'));
        } catch (\Throwable) {
            return null;
        }
        if (($claims['typ'] ?? '') !== 'refresh' || (string) ($claims['sub'] ?? '') !== (string) $id) {
            return null;
        }

        $upstream = $this->container->get(DataService::class)
            ->post('auth/verify_token/' . $id, json_encode(['tkRef' => $tkRef], JSON_THROW_ON_ERROR));
        $datos = json_decode((string) $upstream->getBody(), true);

        return $upstream->getStatusCode() === 200 && is_array($datos) ? $datos : null;
    }
}
