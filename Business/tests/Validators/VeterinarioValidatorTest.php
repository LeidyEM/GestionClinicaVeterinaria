<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\VeterinarioValidator;
use PHPUnit\Framework\TestCase;

final class VeterinarioValidatorTest extends TestCase
{
    public function testAceptaUnVeterinarioValido(): void
    {
        self::assertSame([], (new VeterinarioValidator())->validate($this->veterinario()));
    }

    public function testRechazaUnaEspecialidadFueraDeLaLista(): void
    {
        $veterinario = $this->veterinario();
        $veterinario['especialidad'] = 'Medicina general de mascotas';

        self::assertArrayHasKey('especialidad', (new VeterinarioValidator())->validate($veterinario));
    }

    public function testRechazaCedulaConGuiones(): void
    {
        $veterinario = $this->veterinario();
        $veterinario['cedula'] = '7-0345-0678';

        self::assertArrayHasKey('cedula', (new VeterinarioValidator())->validate($veterinario));
    }

    private function veterinario(): array
    {
        return [
            'nombre_completo' => 'Daniela Mora Quirós',
            'cedula' => '703450678',
            'especialidad' => 'Medicina General',
            'telefono' => '8800-2201',
            'correo' => 'daniela.mora@clinicavet.cr',
            'username' => 'danielamora',
            'password' => 'Clave123#',
        ];
    }
}
