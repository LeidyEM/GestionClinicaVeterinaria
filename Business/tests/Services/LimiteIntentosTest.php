<?php
declare(strict_types=1);

namespace App\Tests\Services;

use App\Services\LimiteIntentos;
use PHPUnit\Framework\TestCase;

final class LimiteIntentosTest extends TestCase
{
    private string $carpeta;

    protected function setUp(): void
    {
        $this->carpeta = sys_get_temp_dir() . '/limite_prueba_' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->carpeta . '/*') ?: []);
        @rmdir($this->carpeta);
    }

    public function testBloqueaDespuesDelMaximoDeFallos(): void
    {
        $limite = new LimiteIntentos($this->carpeta);

        for ($i = 0; $i < LimiteIntentos::MAX_INTENTOS - 1; $i++) {
            $limite->fallo('10.0.0.1', 'marialopez');
        }
        self::assertSame(0, $limite->bloqueado('10.0.0.1', 'marialopez'));

        $limite->fallo('10.0.0.1', 'marialopez');
        self::assertGreaterThan(0, $limite->bloqueado('10.0.0.1', 'marialopez'));
    }

    public function testUnInicioCorrectoReiniciaElContador(): void
    {
        $limite = new LimiteIntentos($this->carpeta);
        for ($i = 0; $i < LimiteIntentos::MAX_INTENTOS; $i++) {
            $limite->fallo('10.0.0.1', 'marialopez');
        }

        $limite->limpiar('10.0.0.1', 'marialopez');

        self::assertSame(0, $limite->bloqueado('10.0.0.1', 'marialopez'));
    }

    public function testCadaUsuarioTieneSuPropioContador(): void
    {
        $limite = new LimiteIntentos($this->carpeta);
        for ($i = 0; $i < LimiteIntentos::MAX_INTENTOS; $i++) {
            $limite->fallo('10.0.0.1', 'marialopez');
        }

        self::assertSame(0, $limite->bloqueado('10.0.0.1', 'carlosrojas'));
    }
}
