<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\AtencionValidator;
use App\Validators\MedicamentoValidator;
use PHPUnit\Framework\TestCase;

final class MedicamentoValidatorTest extends TestCase
{
    public function testAceptaUnMedicamentoValido(): void
    {
        self::assertSame([], (new MedicamentoValidator())->validate($this->medicamento()));
    }

    public function testRechazaUnaPresentacionFueraDeLaLista(): void
    {
        $medicamento = $this->medicamento();
        $medicamento['presentacion'] = 'Supositorio';

        self::assertArrayHasKey('presentacion', (new MedicamentoValidator())->validate($medicamento));
    }

    public function testAlEditarNoPermiteCambiarLasExistencias(): void
    {
        $errores = (new MedicamentoValidator())->validate(['precio' => 1600, 'stock' => 50], true);

        self::assertArrayHasKey('stock', $errores);
    }

    public function testLaEntradaDebeSerPositiva(): void
    {
        self::assertArrayHasKey('cantidad', (new MedicamentoValidator())->validarEntrada(['cantidad' => 0]));
        self::assertSame([], (new MedicamentoValidator())->validarEntrada(['cantidad' => 24]));
    }

    public function testLaRecetaEsOpcionalAlAtender(): void
    {
        $errores = (new AtencionValidator())->validate([
            'observaciones' => 'Control general sin hallazgos.',
            'medicamentos' => [],
        ]);

        self::assertSame([], $errores);
    }

    public function testCadaMedicamentoRecetadoNecesitaDosis(): void
    {
        $errores = (new AtencionValidator())->validate([
            'observaciones' => 'Parásitos intestinales.',
            'medicamentos' => [['medicamento_id' => 1, 'cantidad' => 1, 'dosis' => '', 'entregado' => true]],
        ]);

        self::assertArrayHasKey('medicamentos', $errores);
    }

    private function medicamento(): array
    {
        return [
            'nombre' => 'Drontal Plus',
            'marca' => 'Bayer',
            'presentacion' => 'Tableta',
            'contenido' => 'Perros hasta 10 kg',
            'precio' => 1550,
            'stock' => 40,
            'stock_minimo' => 10,
        ];
    }
}
