<?php

namespace App\Tests\Functional;

use App\Entity\Usuario;
use App\Message\PedidoEnviado;
use App\Tienda\GestorPedidos;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

class PedidosTest extends TiendaTestCase
{
    public function testUnClienteNoPuedeVerPedidosDeOtro(): void
    {
        $pedido = $this->crearPedido($this->usuario('luis@test.com'), $this->crearProducto());
        $this->entrarComo('ana@test.com');

        $this->client->request('GET', '/mi-cuenta/pedidos/'.$pedido->getNumero());

        self::assertResponseStatusCodeSame(403);
    }

    public function testElClienteCancelaUnPedidoPendienteYSeDevuelveElStock(): void
    {
        $sencha = $this->crearProducto('Sencha', stock: 10);
        $pedido = $this->crearPedido($this->usuario('ana@test.com'), $sencha, 4);
        $this->entrarComo('ana@test.com');

        $this->client->request('GET', '/mi-cuenta/pedidos/'.$pedido->getNumero());
        $this->client->submitForm('Cancelar pedido');
        $this->client->followRedirect();

        self::assertSelectorTextContains('.aviso-exito', 'Hemos cancelado tu pedido');
        self::assertSame('cancelado', $this->recargar($pedido)->getEstado());
        self::assertSame(10, $this->recargar($sencha)->getStock());
    }

    public function testUnPedidoEnPreparacionYaNoLoPuedeCancelarElCliente(): void
    {
        $pedido = $this->crearPedido($this->usuario('ana@test.com'), $this->crearProducto(), estado: 'preparando');
        $ana = $this->entrarComo('ana@test.com');

        $crawler = $this->client->request('GET', '/mi-cuenta/pedidos/'.$pedido->getNumero());
        self::assertCount(0, $crawler->selectButton('Cancelar pedido'));

        // Aunque se salte la interfaz, el guard del workflow lo bloquea con su motivo.
        $this->actuarComo($ana);
        $this->expectExceptionMessage('Tu pedido ya se está preparando');
        static::getContainer()->get(GestorPedidos::class)->aplicar($pedido, 'cancelar');
    }

    public function testAdministracionSiPuedeCancelarUnPedidoEnPreparacion(): void
    {
        $pedido = $this->crearPedido($this->usuario('ana@test.com'), $this->crearProducto(), estado: 'preparando');

        $this->actuarComo($this->usuario('admin@test.com'));
        static::getContainer()->get(GestorPedidos::class)->aplicar($pedido, 'cancelar');

        self::assertSame('cancelado', $this->recargar($pedido)->getEstado());
    }

    public function testAdministracionEnviaUnPedidoYSeAvisaAlCliente(): void
    {
        $pedido = $this->crearPedido($this->usuario('ana@test.com'), $this->crearProducto(), estado: 'preparando');
        $this->entrarComo('admin@test.com');

        $this->client->request('GET', '/admin/pedidos/'.$pedido->getNumero());
        $this->client->submitForm('Marcar como enviado');

        // La cola en memoria se pierde al reiniciar el kernel en la siguiente petición: se mira antes de seguir la redirección.
        self::assertInstanceOf(PedidoEnviado::class, $this->colaAsync()->getSent()[0]->getMessage());
        $this->client->followRedirect();

        self::assertSelectorTextContains('.aviso-exito', 'Pedido actualizado');
        $pedido = $this->recargar($pedido);
        self::assertSame('enviado', $pedido->getEstado());
        self::assertNotNull($pedido->getEnviadoEn());
    }

    public function testSoloSeOfrecenLasTransicionesPermitidas(): void
    {
        $pedido = $this->crearPedido($this->usuario('ana@test.com'), $this->crearProducto(), estado: 'pendiente_pago');
        $this->entrarComo('admin@test.com');

        $this->client->request('GET', '/admin/pedidos/'.$pedido->getNumero());

        self::assertSelectorTextContains('#acciones-pedido', 'Confirmar pago');
        self::assertSelectorTextContains('#acciones-pedido', 'Cancelar pedido');
        self::assertSelectorTextNotContains('#acciones-pedido', 'Marcar como enviado');
    }

    public function testUnaTransicionNoPermitidaSeRechaza(): void
    {
        $pedido = $this->crearPedido($this->usuario('ana@test.com'), $this->crearProducto(), estado: 'entregado');
        $this->actuarComo($this->usuario('admin@test.com'));

        $this->expectExceptionMessage('Este pedido no admite ese cambio en su estado actual.');
        static::getContainer()->get(GestorPedidos::class)->aplicar($pedido, 'enviar');
    }

    // Deja un usuario autenticado en el contenedor para llamar a los servicios fuera de una petición.
    private function actuarComo(Usuario $usuario): void
    {
        static::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($usuario, 'main', $usuario->getRoles()));
    }
}
