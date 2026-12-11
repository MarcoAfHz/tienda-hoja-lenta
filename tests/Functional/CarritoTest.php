<?php

namespace App\Tests\Functional;

class CarritoTest extends TiendaTestCase
{
    public function testAnadirProductosAlCarrito(): void
    {
        $sencha = $this->crearProducto('Sencha', precio: 990);

        $this->anadirAlCarrito($sencha, 2);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.aviso-exito', 'está en tu carrito');
        self::assertSelectorTextSame('[data-contador-carrito]', '2');

        $this->client->request('GET', '/carrito');
        self::assertSelectorTextContains('#lineas-carrito', 'Sencha');
        // 19,80 € de productos + 3,95 € de envío (no llega a 35 €).
        self::assertSelectorTextContains('#total-carrito', '23,75');
    }

    public function testNoSePuedeAnadirMasDeLoQueHayEnStock(): void
    {
        $sencha = $this->crearProducto('Sencha', stock: 3);

        $this->anadirAlCarrito($sencha, 2);
        $this->anadirAlCarrito($sencha, 2);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.aviso-error', 'Solo quedan 3 unidades');
        self::assertSelectorTextSame('[data-contador-carrito]', '2');
    }

    public function testCambiarCantidadYQuitar(): void
    {
        $sencha = $this->crearProducto('Sencha', precio: 1000);
        $this->anadirAlCarrito($sencha);

        $this->client->request('GET', '/carrito');
        $this->client->submitForm('Quitar');
        $this->client->followRedirect();

        self::assertSelectorTextContains('main', 'Tu carrito está vacío');
    }

    public function testElEnvioEsGratisDesde35Euros(): void
    {
        $tetera = $this->crearProducto('Tetera', precio: 3500);
        $this->anadirAlCarrito($tetera);

        $this->client->request('GET', '/carrito');

        self::assertSelectorTextContains('.resumen-compra', 'Gratis');
        self::assertSelectorTextContains('#total-carrito', '35,00');
    }

    public function testSinTokenCsrfNoSeAnade(): void
    {
        $sencha = $this->crearProducto('Sencha');

        $this->client->request('POST', '/carrito/anadir/'.$sencha->getId(), ['cantidad' => 1]);

        self::assertResponseStatusCodeSame(403);
    }
}
