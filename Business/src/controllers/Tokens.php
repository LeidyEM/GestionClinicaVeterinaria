<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Container\ContainerInterface;

// Misma idea que la clase Tokens de CitasMedicas: genera el token de acceso (JWT corto) y el
// token de refresco (tkRef), y guarda o verifica el tkRef en la capa de datos.
class Tokens {

    public function __construct(protected ContainerInterface $container) {}

    // $credenciales: lo que devuelve la capa de datos (id, username, rol_id, rol, perfil_id, nombre_completo)
    protected function generarTokens(array $credenciales): array {
        $config = $this->container->get('config');
        $now = time();
        $perfilId = $credenciales['perfil_id'] !== null ? (int) $credenciales['perfil_id'] : null;
        // Con contraseña temporal solo puede cambiarla (lo revisa el middleware Roles)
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

        // El token de refresco solo identifica al usuario y vence (refresh_ttl). Además se guarda
        // en la base: al cerrar sesión se borra y deja de servir aunque no haya vencido.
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

    // Guarda el tkRef vigente del usuario; con "" lo borra (cierre de sesión)
    protected function guardarTokenRefresco(int $id, string $tkRef): void {
        $this->container->get(DataService::class)
            ->put('auth/tkref/' . $id, json_encode(['tkRef' => $tkRef], JSON_THROW_ON_ERROR));
    }

    // Devuelve las credenciales si el tkRef es válido (firma, vencimiento y coincide con el guardado)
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
