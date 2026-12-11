<?php

namespace App\Tests\Functional;

use App\Entity\Producto;

class AdminTest extends TiendaTestCase
{
    public function testUnClienteNoEntraEnElPanel(): void
    {
        $this->entrarComo('ana@test.com');

        $this->client->request('GET', '/admin/pedidos');

        self::assertResponseStatusCodeSame(403);
    }

    public function testElPanelResumeLasVentasDelMes(): void
    {
        $sencha = $this->crearProducto('Sencha', precio: 1000);
        $this->crearPedido($this->usuario('ana@test.com'), $sencha, 4, 'preparando');
        $this->crearPedido($this->usuario('luis@test.com'), $sencha, 1, 'cancelado');
        $this->entrarComo('admin@test.com');

        $this->client->request('GET', '/admin');

        self::assertResponseIsSuccessful();
        // 40 € de un pedido; el cancelado no cuenta.
        self::assertSelectorTextContains('#kpis', '40,00');
        self::assertSelectorTextContains('#kpis', 'Por preparar');
    }

    public function testCrearProductoGeneraLaDireccionDesdeElNombre(): void
    {
        $this->entrarComo('admin@test.com');

        $this->client->request('GET', '/admin/productos/nuevo');
        $this->client->submitForm('Crear producto', [
            'producto[nombre]' => 'Té blanco Pai Mu Tan',
            'producto[categoria]' => (string) $this->categoria->getId(),
            'producto[resumen]' => 'Brotes y hojas jóvenes.',
            'producto[descripcion]' => 'Delicado y floral.',
            'producto[formato]' => 'Lata de 50 g',
            'producto[precioCentimos]' => '12,50',
            'producto[stock]' => '8',
        ]);

        self::assertResponseRedirects('/admin/productos');
        $producto = $this->em->getRepository(Producto::class)->findOneBy([]);
        self::assertSame('te-blanco-pai-mu-tan', $producto->getSlug());
        self::assertSame(1250, $producto->getPrecioCentimos());
    }

    public function testValidaElProducto(): void
    {
        $this->entrarComo('admin@test.com');

        $this->client->request('GET', '/admin/productos/nuevo');
        $this->client->submitForm('Crear producto', ['producto[nombre]' => '', 'producto[precioCentimos]' => '0']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form[name="producto"]', 'El precio tiene que ser mayor que cero.');
        self::assertSelectorTextContains('form[name="producto"]', 'Elige una categoría.');
    }
}
