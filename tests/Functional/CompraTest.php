<?php

namespace App\Tests\Functional;

use App\Entity\Pedido;
use App\Entity\Producto;
use App\Message\PedidoRealizado;

class CompraTest extends TiendaTestCase
{
    private const DATOS = [
        'compra[direccion][nombre]' => 'Ana Prueba',
        'compra[direccion][direccion]' => 'Calle Recogidas 14',
        'compra[direccion][codigoPostal]' => '18005',
        'compra[direccion][ciudad]' => 'Granada',
        'compra[direccion][provincia]' => 'Granada',
        'compra[direccion][telefono]' => '600 123 456',
    ];

    public function testSinCuentaPideEntrarAntesDePagar(): void
    {
        $this->anadirAlCarrito($this->crearProducto('Sencha'));

        $this->client->request('GET', '/pedido/finalizar');

        self::assertResponseRedirects('/entrar');
    }

    public function testComprarCreaElPedidoDescuentaStockYMandaElCorreoALaCola(): void
    {
        $sencha = $this->crearProducto('Sencha', stock: 10, precio: 990);
        $this->entrarComo('ana@test.com');
        $this->anadirAlCarrito($sencha, 3);

        $this->client->request('GET', '/pedido/finalizar');
        $this->client->submitForm('Confirmar pedido', self::DATOS + ['compra[metodoPago]' => Pedido::TRANSFERENCIA]);

        $pedido = $this->em->getRepository(Pedido::class)->findOneBy([]);
        self::assertNotNull($pedido);
        self::assertResponseRedirects('/pedido/'.$pedido->getNumero().'/confirmado');
        self::assertMatchesRegularExpression('/^HL-\d{4}-00001$/', $pedido->getNumero());
        self::assertSame('pendiente_pago', $pedido->getEstado());
        self::assertSame(2970, $pedido->getSubtotalCentimos());
        self::assertSame(2970 + 395, $pedido->getTotalCentimos());
        self::assertSame('600123456', $pedido->getDireccion()->telefono);
        self::assertSame(7, $this->recargar($sencha)->getStock());

        // El correo no se envía en la petición: queda un mensaje en la cola async.
        $mensajes = $this->colaAsync()->getSent();
        self::assertCount(1, $mensajes);
        self::assertInstanceOf(PedidoRealizado::class, $mensajes[0]->getMessage());

        $this->client->followRedirect();
        self::assertSelectorTextContains('#numero-pedido', $pedido->getNumero());
        self::assertSelectorNotExists('[data-contador-carrito]');
    }

    public function testPagandoAlRecibirElPedidoPasaAPreparacion(): void
    {
        $this->entrarComo('ana@test.com');
        $this->anadirAlCarrito($this->crearProducto('Sencha'));

        $this->client->request('GET', '/pedido/finalizar');
        $this->client->submitForm('Confirmar pedido', self::DATOS + ['compra[metodoPago]' => Pedido::CONTRA_REEMBOLSO]);

        $pedido = $this->em->getRepository(Pedido::class)->findOneBy([]);
        self::assertSame('preparando', $pedido->getEstado());
        self::assertNotNull($pedido->getConfirmadoEn());
    }

    public function testSiOtroClienteSeLlevaLasUltimasUnidadesNoSeCreaElPedido(): void
    {
        $sencha = $this->crearProducto('Sencha', stock: 2);
        $this->entrarComo('ana@test.com');
        $this->anadirAlCarrito($sencha, 2);
        $crawler = $this->client->request('GET', '/pedido/finalizar');

        // Mientras Ana rellena los datos, se venden las unidades.
        $this->em->createQuery('UPDATE '.Producto::class.' p SET p.stock = 1')->execute();

        $this->client->submit($crawler->selectButton('Confirmar pedido')->form(self::DATOS));

        self::assertResponseRedirects('/carrito');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.aviso-error', 'No quedan suficientes unidades');
        self::assertSame(0, $this->em->getRepository(Pedido::class)->count([]));
        self::assertSame(1, $this->recargar($sencha)->getStock());
    }

    public function testDatosDeEnvioIncorrectos(): void
    {
        $this->entrarComo('ana@test.com');
        $this->anadirAlCarrito($this->crearProducto('Sencha'));

        $this->client->request('GET', '/pedido/finalizar');
        $this->client->submitForm('Confirmar pedido', ['compra[direccion][codigoPostal]' => '99999', 'compra[direccion][telefono]' => '123'] + self::DATOS);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#form-compra', 'El código postal no es válido.');
        self::assertSelectorTextContains('#form-compra', 'Escribe un teléfono español de 9 cifras.');
    }
}
