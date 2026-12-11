<?php

namespace App\Tests\Unit;

use App\Entity\DireccionEnvio;
use App\Entity\Pedido;
use App\Entity\Producto;
use App\Entity\Usuario;
use App\Tienda\GastosEnvio;
use PHPUnit\Framework\TestCase;

class PedidoTest extends TestCase
{
    public function testGastosDeEnvio(): void
    {
        self::assertSame(0, GastosEnvio::para(0));
        self::assertSame(395, GastosEnvio::para(3499));
        self::assertSame(0, GastosEnvio::para(3500));
        self::assertSame(1, GastosEnvio::faltaParaGratis(3499));
        self::assertSame(0, GastosEnvio::faltaParaGratis(5000));
    }

    public function testTotalesYDesgloseDeIva(): void
    {
        $pedido = new Pedido(new Usuario(), new DireccionEnvio(), Pedido::TRANSFERENCIA, '  ', new \DateTimeImmutable());
        $pedido->agregarLinea($this->producto(1100, 10), 2);   // 22,00 € con IVA del 10 %
        $pedido->agregarLinea($this->producto(1210, 21), 1);   // 12,10 € con IVA del 21 %

        self::assertSame(3410, $pedido->getSubtotalCentimos());
        self::assertSame(395, $pedido->getEnvioCentimos());
        self::assertSame(3805, $pedido->getTotalCentimos());
        self::assertSame(3, $pedido->getUnidades());
        self::assertNull($pedido->getNotas());
        self::assertSame([
            10 => ['base' => 2000, 'cuota' => 200],
            21 => ['base' => 1000, 'cuota' => 210],
        ], $pedido->getDesgloseIva());
    }

    public function testLaLineaGuardaElPrecioDelMomento(): void
    {
        $producto = $this->producto(990, 10);
        $pedido = new Pedido(new Usuario(), new DireccionEnvio(), Pedido::CONTRA_REEMBOLSO, null, new \DateTimeImmutable());
        $linea = $pedido->agregarLinea($producto, 1);

        $producto->setPrecioCentimos(1500)->setNombre('Otro nombre');

        self::assertSame(990, $linea->getPrecioUnitarioCentimos());
        self::assertSame('Sencha', $linea->getNombreProducto());
    }

    public function testNoSePuedeVenderMasStockDelQueHay(): void
    {
        $producto = $this->producto(990, 10)->setStock(2);

        $this->expectException(\DomainException::class);
        $producto->descontarStock(3);
    }

    public function testUnProductoRetiradoNoSeVende(): void
    {
        $producto = $this->producto(990, 10)->setStock(5)->setActivo(false);

        self::assertFalse($producto->sePuedeComprar());
    }

    public function testMetodoDePagoDesconocido(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Pedido(new Usuario(), new DireccionEnvio(), 'bitcoin', null, new \DateTimeImmutable());
    }

    private function producto(int $precio, int $iva): Producto
    {
        return (new Producto())->setNombre('Sencha')->setPrecioCentimos($precio)->setIva($iva)->setStock(100);
    }
}
