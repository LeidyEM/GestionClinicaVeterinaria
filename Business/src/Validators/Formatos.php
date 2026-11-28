<?php

declare(strict_types=1);

namespace App\Validators;

// Cédula: 9 dígitos; DIMEX: 11 o 12; sin guiones
final class Formatos {
    public const CEDULA = '/^(?:[1-9][0-9]{8}|[1-9][0-9]{10,11})$/';
    public const MENSAJE_CEDULA = 'La cédula es obligatoria: 9 dígitos sin guiones (ej. 701230456) o DIMEX de 11 a 12 dígitos.';

    // Valida según el tipo
    public const TIPOS_IDENTIFICACION = ['NACIONAL', 'DIMEX'];
    public const CEDULA_NACIONAL = '/^[1-9][0-9]{8}$/';
    public const DIMEX = '/^[1-9][0-9]{10,11}$/';
    public const MENSAJE_CEDULA_NACIONAL = 'La cédula nacional debe tener 9 dígitos sin guiones y no empezar con 0 (ej. 701230456).';
    public const MENSAJE_DIMEX = 'El DIMEX debe tener 11 o 12 dígitos sin guiones y no empezar con 0 (ej. 155812345678).';

    // Mensaje de error o null
    public static function errorIdentificacion(string $tipo, string $cedula): ?string {
        if ($tipo === 'DIMEX') {
            return preg_match(self::DIMEX, $cedula) === 1 ? null : self::MENSAJE_DIMEX;
        }
        return preg_match(self::CEDULA_NACIONAL, $cedula) === 1 ? null : self::MENSAJE_CEDULA_NACIONAL;
    }
}
