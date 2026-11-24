<?php

declare(strict_types=1);

namespace App\Services;

// Especialidades de la clínica. La lista es fija para que "Medicina General" se escriba
// siempre igual: es la especialidad que se asigna cuando el cliente elige "cualquier veterinario".
// Debe coincidir con la tabla `especialidades` de la base de datos: la base guarda la llave
// foránea y rechaza cualquier nombre que no esté en el catálogo.
final class Especialidades {

    public const MEDICINA_GENERAL = 'Medicina General';

    public const TODAS = [
        self::MEDICINA_GENERAL,
        'Cirugía',
        'Dermatología',
        'Cardiología',
        'Odontología',
        'Oftalmología',
        'Traumatología',
        'Animales exóticos',
    ];

    // Compara sin importar mayúsculas ni espacios de más
    public static function igual(?string $a, ?string $b): bool {
        return $a !== null && $b !== null
            && mb_strtolower(trim($a)) === mb_strtolower(trim($b));
    }

    public static function esMedicinaGeneral(?string $especialidad): bool {
        return self::igual($especialidad, self::MEDICINA_GENERAL);
    }

    public static function existe(?string $especialidad): bool {
        foreach (self::TODAS as $nombre) {
            if (self::igual($especialidad, $nombre)) {
                return true;
            }
        }
        return false;
    }

    // Especialidades a las que el médico general puede remitir
    public static function especialistas(): array {
        return array_values(array_filter(self::TODAS, fn($e) => !self::esMedicinaGeneral($e)));
    }
}
