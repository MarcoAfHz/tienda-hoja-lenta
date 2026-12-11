<?php

namespace App\MessageHandler;

use App\Entity\Pedido;
use App\Message\PedidoEnviado;
use App\Message\PedidoRealizado;
use App\Repository\PedidoRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;

/**
 * Envía los correos de los pedidos. Se ejecuta en el worker (php bin/console messenger:consume async).
 */
class NotificadorPedidos
{
    public function __construct(
        private readonly PedidoRepository $pedidos,
        private readonly MailerInterface $mailer,
        private readonly string $emailRemitente,
    ) {
    }

    #[AsMessageHandler]
    public function pedidoRealizado(PedidoRealizado $mensaje): void
    {
        $pedido = $this->pedidos->find($mensaje->pedidoId);
        if ($pedido === null) {
            return;
        }

        $this->enviar($pedido, sprintf('Hemos recibido tu pedido %s', $pedido->getNumero()), 'emails/pedido_realizado.html.twig');
    }

    #[AsMessageHandler]
    public function pedidoEnviado(PedidoEnviado $mensaje): void
    {
        $pedido = $this->pedidos->find($mensaje->pedidoId);
        if ($pedido === null) {
            return;
        }

        $this->enviar($pedido, sprintf('Tu pedido %s va de camino', $pedido->getNumero()), 'emails/pedido_enviado.html.twig');
    }

    private function enviar(Pedido $pedido, string $asunto, string $plantilla): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address($this->emailRemitente, 'Hoja Lenta'))
            ->to(new Address($pedido->getCliente()->getEmail(), $pedido->getCliente()->getNombre()))
            ->subject($asunto)
            ->htmlTemplate($plantilla)
            ->context(['pedido' => $pedido]);

        // Si el servidor de correo falla, la excepción hace que Messenger reintente el mensaje.
        $this->mailer->send($email);
    }
}
