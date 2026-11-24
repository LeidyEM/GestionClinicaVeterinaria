<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\AtencionValidator;
use PHPUnit\Framework\TestCase;

final class AtencionValidatorTest extends TestCase
{
    public function testPermiteRemitirAUnEspecialista(): void
    {
        $errores = (new AtencionValidator())->validate([
            'observaciones' => 'Dermatitis en el lomo, se indica champú medicado.',
            'especialidad_remitida' => 'Dermatología',
        ]);

        self::assertSame([], $errores);
    }

    public function testNoPermiteRemitirAMedicinaGeneral(): void
    {
        $errores = (new AtencionValidator())->validate([
            'observaciones' => 'Control general.',
            'especialidad_remitida' => 'Medicina General',
        ]);

        self::assertArrayHasKey('especialidad_remitida', $errores);
    }

    public function testLasObservacionesSonObligatorias(): void
    {
        self::assertArrayHasKey('observaciones', (new AtencionValidator())->validate(['observaciones' => '']));
    }
}
