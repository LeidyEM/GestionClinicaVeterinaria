<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\DuenoValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DuenoValidatorTest extends TestCase
{
    public function testAceptaUnDuenoValido(): void
    {
        self::assertSame([], (new DuenoValidator())->validate($this->dueno()));
    }

    public function testAceptaUnDimex(): void
    {
        $dueno = $this->dueno();
        $dueno['tipo_identificacion'] = 'DIMEX';
        $dueno['cedula'] = '155812345678';

        self::assertSame([], (new DuenoValidator())->validate($dueno));
    }

    public function testRechazaUnDimexMarcadoComoCedulaNacional(): void
    {
        $dueno = $this->dueno();
        $dueno['tipo_identificacion'] = 'NACIONAL';
        $dueno['cedula'] = '155812345678';

        self::assertArrayHasKey('cedula', (new DuenoValidator())->validate($dueno));
    }

    public function testRechazaUnaCedulaNacionalMarcadaComoDimex(): void
    {
        $dueno = $this->dueno();
        $dueno['tipo_identificacion'] = 'DIMEX';

        self::assertArrayHasKey('cedula', (new DuenoValidator())->validate($dueno));
    }

    public function testRechazaUnTipoDeIdentificacionDesconocido(): void
    {
        $dueno = $this->dueno();
        $dueno['tipo_identificacion'] = 'PASAPORTE';

        self::assertArrayHasKey('tipo_identificacion', (new DuenoValidator())->validate($dueno));
    }

    #[DataProvider('cedulasInvalidas')]
    public function testRechazaCedulasInvalidas(string $cedula): void
    {
        $dueno = $this->dueno();
        $dueno['cedula'] = $cedula;

        self::assertArrayHasKey('cedula', (new DuenoValidator())->validate($dueno));
    }

    public static function cedulasInvalidas(): array
    {
        return [
            'con guiones' => ['7-0123-0456'],
            'muy corta' => ['70123045'],
            'empieza con cero' => ['012345678'],
            'con letras' => ['70123045A'],
            'diez dígitos' => ['7012304567'],
        ];
    }

    public function testElRegistroPublicoExigeUsuarioYContrasena(): void
    {
        $errores = (new DuenoValidator(true))->validate($this->dueno());

        self::assertArrayHasKey('username', $errores);
        self::assertArrayHasKey('password', $errores);
    }

    private function dueno(): array
    {
        return [
            'nombre_completo' => 'María López Fernández',
            'tipo_identificacion' => 'NACIONAL',
            'cedula' => '706780901',
            'telefono' => '8800-3301',
            'correo' => 'maria.lopez@correo.cr',
        ];
    }
}
