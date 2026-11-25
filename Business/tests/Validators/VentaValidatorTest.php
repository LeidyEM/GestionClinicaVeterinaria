<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\VentaValidator;
use PHPUnit\Framework\TestCase;

final class VentaValidatorTest extends TestCase
{
    public function testAceptaUnaVentaSinClienteRegistrado(): void
    {
        self::assertSame([], (new VentaValidator())->validate($this->venta()));
    }

    public function testNecesitaAlMenosUnProducto(): void
    {
        $venta = $this->venta();
        $venta['detalles'] = [];

        self::assertArrayHasKey('detalles', (new VentaValidator())->validate($venta));
    }

    public function testNoPermiteRepetirUnProducto(): void
    {
        $venta = $this->venta();
        $venta['detalles'][] = ['medicamento_id' => 2, 'cantidad' => 1];

        self::assertArrayHasKey('detalles', (new VentaValidator())->validate($venta));
    }

    public function testRechazaUnMetodoDePagoDesconocido(): void
    {
        $venta = $this->venta();
        $venta['metodo_pago'] = 'Cheque';

        self::assertArrayHasKey('metodo_pago', (new VentaValidator())->validate($venta));
    }

    public function testUnPedidoEnLineaNoNecesitaMetodoDePago(): void
    {
        $errores = (new VentaValidator())->validatePedido([
            'detalles' => [['medicamento_id' => 1, 'cantidad' => 2]],
        ]);

        self::assertSame([], $errores);
    }

    public function testAlEntregarSeIndicaComoPago(): void
    {
        self::assertArrayHasKey('metodo_pago', (new VentaValidator())->validateEntrega([]));
        self::assertSame([], (new VentaValidator())->validateEntrega(['metodo_pago' => 'Tarjeta']));
    }

    private function venta(): array
    {
        return [
            'metodo_pago' => 'SINPE Móvil',
            'observaciones' => 'Cliente de paso',
            'detalles' => [['medicamento_id' => 2, 'cantidad' => 2]],
        ];
    }
}
