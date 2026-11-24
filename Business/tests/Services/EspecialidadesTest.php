<?php
declare(strict_types=1);

namespace App\Tests\Services;

use App\Services\Especialidades;
use PHPUnit\Framework\TestCase;

final class EspecialidadesTest extends TestCase
{
    public function testReconoceMedicinaGeneralSinImportarMayusculas(): void
    {
        self::assertTrue(Especialidades::esMedicinaGeneral('Medicina General'));
        self::assertTrue(Especialidades::esMedicinaGeneral(' medicina general '));
        self::assertFalse(Especialidades::esMedicinaGeneral('Dermatología'));
        self::assertFalse(Especialidades::esMedicinaGeneral(null));
    }

    public function testSoloAceptaEspecialidadesDeLaLista(): void
    {
        self::assertTrue(Especialidades::existe('Cirugía'));
        self::assertFalse(Especialidades::existe('Astrología'));
    }

    public function testLosEspecialistasNoIncluyenMedicinaGeneral(): void
    {
        self::assertNotContains(Especialidades::MEDICINA_GENERAL, Especialidades::especialistas());
        self::assertContains('Dermatología', Especialidades::especialistas());
    }
}
