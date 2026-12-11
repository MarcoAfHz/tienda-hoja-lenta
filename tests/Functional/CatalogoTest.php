<?php

namespace App\Tests\Functional;

class CatalogoTest extends TiendaTestCase
{
    public function testLaPortadaMuestraSoloDestacadosALaVenta(): void
    {
        $this->crearProducto('Sencha', destacado: true);
        $this->crearProducto('Gyokuro', destacado: false);
        $this->crearProducto('Matcha retirado', activo: false, destacado: true);

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, '#destacados .tarjeta-producto');
        self::assertSelectorTextContains('#destacados', 'Sencha');
    }

    public function testFiltraPorCategoriaYBusca(): void
    {
        $this->crearProducto('Sencha');
        $this->crearProducto('Bancha');

        $this->client->request('GET', '/tienda', ['categoria' => 'te-verde', 'q' => 'senc']);

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, '#catalogo .tarjeta-producto');
        self::assertSelectorTextContains('#catalogo', 'Sencha');
    }

    public function testUnaCategoriaQueNoExisteDa404(): void
    {
        $this->client->request('GET', '/tienda', ['categoria' => 'no-existe']);

        self::assertResponseStatusCodeSame(404);
    }

    public function testUnProductoRetiradoNoSePuedeVer(): void
    {
        $this->crearProducto('Matcha', activo: false);

        $this->client->request('GET', '/tienda/matcha');

        self::assertResponseStatusCodeSame(404);
    }

    public function testUnProductoAgotadoNoTieneBotonDeCompra(): void
    {
        $this->crearProducto('Sencha', stock: 0);

        $crawler = $this->client->request('GET', '/tienda/sencha');

        self::assertSelectorTextContains('#disponibilidad', 'Agotado');
        self::assertCount(0, $crawler->selectButton('Añadir al carrito'));
    }
}
