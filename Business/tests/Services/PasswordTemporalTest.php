<?php
declare(strict_types=1);

namespace App\Tests\Services;

use App\Services\PasswordTemporal;
use App\Validators\CambioPasswordValidator;
use PHPUnit\Framework\TestCase;

// La contraseña temporal debe cumplir las mismas reglas que una normal y ser fácil de dictar
final class PasswordTemporalTest extends TestCase
{
    public function testCumpleLasReglasDeContrasena(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $password = PasswordTemporal::generar();
            $errores = (new CambioPasswordValidator())->validate([
                'password_actual' => 'x',
                'password_nueva' => $password,
            ]);
            $this->assertSame([], $errores, "No cumple las reglas: $password");
        }
    }

    public function testNoUsaCaracteresQueSeConfunden(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $this->assertDoesNotMatchRegularExpression('/[IlO01]/', PasswordTemporal::generar());
        }
    }

    public function testSonDiferentesCadaVez(): void
    {
        $generadas = [];
        for ($i = 0; $i < 50; $i++) {
            $generadas[] = PasswordTemporal::generar();
        }
        $this->assertGreaterThan(45, count(array_unique($generadas)));
    }
}
