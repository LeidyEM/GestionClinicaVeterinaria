<?php

declare(strict_types=1);

namespace App\Services;

/*
 * Contraseña temporal para las cuentas que crea la clínica (dueños registrados en mostrador
 * o cuando recepción restablece la contraseña). Cumple las mismas reglas que una contraseña
 * normal (mayúscula, minúscula, número y un símbolo #$@*) y es fácil de dictar o copiar:
 * no usa letras ni números que se confunden (I, l, O, 0, 1). Ejemplo: Kmtq#4827
 * El cliente debe cambiarla la primera vez que inicia sesión.
 */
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

    // Un carácter al azar (random_int es seguro para contraseñas, rand no)
    private static function uno(string $caracteres): string {
        return $caracteres[random_int(0, strlen($caracteres) - 1)];
    }
}
