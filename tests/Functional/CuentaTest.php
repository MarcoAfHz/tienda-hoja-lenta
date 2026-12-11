<?php

namespace App\Tests\Functional;

use App\Entity\Usuario;
use App\Message\PedidoRealizado;
use App\MessageHandler\NotificadorPedidos;

class CuentaTest extends TiendaTestCase
{
    public function testRegistroIniciaSesion(): void
    {
        $this->client->request('GET', '/registro');
        $this->client->submitForm('Crear cuenta', [
            'registro[nombre]' => 'Elena Gómez',
            'registro[email]' => 'Elena@Correo.test',
            'registro[contrasena][first]' => 'una-clave-larga',
            'registro[contrasena][second]' => 'una-clave-larga',
        ]);

        self::assertResponseRedirects();
        $usuario = $this->em->getRepository(Usuario::class)->findOneBy(['email' => 'elena@correo.test']);
        self::assertNotNull($usuario);
        self::assertNotSame('una-clave-larga', $usuario->getPassword());

        $this->client->request('GET', '/mi-cuenta');
        self::assertResponseIsSuccessful();
    }

    public function testNoSePuedeRepetirEmail(): void
    {
        $this->client->request('GET', '/registro');
        $this->client->submitForm('Crear cuenta', [
            'registro[nombre]' => 'Otra Ana',
            'registro[email]' => 'ana@test.com',
            'registro[contrasena][first]' => 'una-clave-larga',
            'registro[contrasena][second]' => 'una-clave-larga',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form[name="registro"]', 'Ya hay una cuenta con este email.');
    }

    public function testElWorkerEnviaElCorreoDeConfirmacion(): void
    {
        $pedido = $this->crearPedido($this->usuario('ana@test.com'), $this->crearProducto('Sencha'));

        // Es lo que hace el worker al sacar el mensaje de la cola.
        static::getContainer()->get(NotificadorPedidos::class)->pedidoRealizado(new PedidoRealizado($pedido->getId()));

        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'To', 'ana@test.com');
        self::assertEmailHeaderSame($email, 'Subject', 'Hemos recibido tu pedido '.$pedido->getNumero());
        self::assertEmailHtmlBodyContains($email, 'Sencha');
    }
}
