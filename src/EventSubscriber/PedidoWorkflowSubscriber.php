<?php

namespace App\EventSubscriber;

use App\Entity\Pedido;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Workflow\Event\EnteredEvent;
use Symfony\Component\Workflow\Event\GuardEvent;

/**
 * Reglas del workflow de pedidos que no se pueden expresar en el YAML.
 */
class PedidoWorkflowSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly ClockInterface $reloj,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'workflow.pedido.guard.cancelar' => 'puedeCancelar',
            'workflow.pedido.entered' => 'guardarFecha',
        ];
    }

    // Un cliente solo puede cancelar mientras el pedido no se ha empezado a preparar.
    // Administración puede cancelar también un pedido en preparación.
    public function puedeCancelar(GuardEvent $evento): void
    {
        /** @var Pedido $pedido */
        $pedido = $evento->getSubject();

        if ($pedido->getEstado() !== 'pendiente_pago' && !$this->security->isGranted('ROLE_ADMIN')) {
            $evento->setBlocked(true, 'Tu pedido ya se está preparando. Escríbenos y lo gestionamos.');
        }
    }

    public function guardarFecha(EnteredEvent $evento): void
    {
        /** @var Pedido $pedido */
        $pedido = $evento->getSubject();

        foreach (array_keys($evento->getMarking()->getPlaces()) as $estado) {
            $pedido->registrarFecha($estado, $this->reloj->now());
        }
    }
}
