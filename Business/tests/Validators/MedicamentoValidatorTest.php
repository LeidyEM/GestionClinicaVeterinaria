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

    public function testExigeCategoriaYAlMenosUnaEspecie(): void
    {
        $medicamento = $this->medicamento();
        unset($medicamento['categoria_id']);
        $medicamento['especies'] = [];

        $errores = (new MedicamentoValidator())->validate($medicamento);

        self::assertArrayHasKey('categoria_id', $errores);
        self::assertArrayHasKey('especies', $errores);
    }

    public function testElPesoMaximoNoPuedeSerMenorQueElMinimo(): void
    {
        $medicamento = $this->medicamento();
        $medicamento['peso_min_kg'] = 20;
        $medicamento['peso_max_kg'] = 10;

        self::assertArrayHasKey('peso_max_kg', (new MedicamentoValidator())->validate($medicamento));
    }

    public function testLaImagenDebeSerUnaRutaSegura(): void
    {
        $medicamento = $this->medicamento();
        $medicamento['imagen'] = '../../etc/passwd.png';

        self::assertArrayHasKey('imagen', (new MedicamentoValidator())->validate($medicamento));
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
            'categoria_id' => 5,
            'especies' => [1],
            'descripcion' => 'Desparasitante interno de amplio espectro.',
            'imagen' => 'medicamentos/desparasitantes-internos/drontal-plus.webp',
            'peso_min_kg' => null,
            'peso_max_kg' => 10,
            'precio' => 1550,
            'stock' => 40,
            'stock_minimo' => 10,
        ];
    }
}
