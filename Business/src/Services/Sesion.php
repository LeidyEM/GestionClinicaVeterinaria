<?php

declare(strict_types=1);

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Sesion {

    public const ADMINISTRADOR = 'Administrador';
    public const RECEPCIONISTA = 'Recepcionista';
    public const VETERINARIO = 'Veterinario';
    public const CLIENTE = 'Cliente';

    public function __construct(
        public readonly int $usuarioId,
        public readonly string $username,
        public readonly string $rol,
        public readonly ?int $perfilId,
        // La contraseña temporal
        public readonly bool $debeCambiarPassword = false,
    ) {}

    // Lee el JWT del encabezado
    public static function desde(Request $request): ?self {
        if (preg_match('/^Bearer\s+(\S+)$/i', $request->getHeaderLine('Authorization'), $m) !== 1) {
            return null;
        }

        try {
            $claims = (array) JWT::decode($m[1], new Key($_ENV['KEY'], 'HS256'));
        } catch (\Throwable) {
            return null;
        }

        if (!isset($claims['sub'], $claims['username'], $claims['rol'])) {
            return null;
        }

        return new self(
            (int) $claims['sub'],
            (string) $claims['username'],
            (string) $claims['rol'],
            isset($claims['perfil_id']) ? (int) $claims['perfil_id'] : null,
            (bool) ($claims['cambiar_password'] ?? false)
        );
    }

    public function es(string ...$roles): bool {
        return in_array($this->rol, $roles, true);
    }

    // El Admin o recepción
    public function esPersonal(): bool {
        return $this->es(self::ADMINISTRADOR, self::RECEPCIONISTA);
    }
}
