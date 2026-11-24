<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\CitasValidator;
use PHPUnit\Framework\TestCase;

final class CitasValidatorTest extends TestCase
{
    public function testElVeterinarioEsOpcional(): void
    {
        $errores = (new CitasValidator())->validate([
            'mascota_id' => 1,
            'fecha_hora' => '2026-12-07 09:00:00',
        ]);

        self::assertSame([], $errores);
    }

    public function testRechazaFechaConFormatoIncorrecto(): void
    {
        $errores = (new CitasValidator())->validate([
            'mascota_id' => 1,
            'fecha_hora' => '07/12/2026 09:00',
        ]);

        self::assertArrayHasKey('fecha_hora', $errores);
    }

    public function testRechazaUnaCitaDeOrigenInvalida(): void
    {
        $errores = (new CitasValidator())->validate([
            'mascota_id' => 1,
            'fecha_hora' => '2026-12-07 09:00:00',
            'cita_origen_id' => -3,
        ]);

        self::assertArrayHasKey('cita_origen_id', $errores);
    }
}
