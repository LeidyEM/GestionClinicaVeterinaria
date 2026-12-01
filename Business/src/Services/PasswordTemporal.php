<?php

declare(strict_types=1);

namespace App\Services;

// Contraseña temporal fácil de dictar (sin I, l, O, 0, 1)
final class PasswordTemporal {

    private const MAYUSCULAS = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    private const MINUSCULAS = 'abcdefghijkmnpqrstuvwxyz';
    private const NUMEROS = '23456789';
    private const SIMBOLOS = '#$@*';

    public static function generar(): string {
        return self::uno(self::MAYUSCULAS)
            . self::uno(self::MINUSCULAS) . self::uno(self::MINUSCULAS) . self::uno(self::MINUSCULAS)
            . self::uno(self::SIMBOLOS)
            . self::uno(self::NUMEROS) . self::uno(self::NUMEROS) . self::uno(self::NUMEROS) . self::uno(self::NUMEROS);
    }

    // random_int es seguro para las contraseñas
    private static function uno(string $caracteres): string {
        return $caracteres[random_int(0, strlen($caracteres) - 1)];
    }
}
