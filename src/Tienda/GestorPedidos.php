<?php

namespace App\Tienda;

use App\Entity\Pedido;
use App\Entity\Producto;
use App\Message\PedidoEnviado;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Workflow\Exception\UndefinedTransitionException;
use Symfony\Component\Workflow\TransitionBlocker;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Cambia el estado de un pedido. Lo usan el panel de administración y el cliente (para cancelar).
 */
class GestorPedidos
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly WorkflowInterface $pedidoStateMachine,
        private readonly MessageBusInterface $bus,
    ) {
    }

    /**
     * @throws \DomainException si la transición no está permitida, con el motivo
     */
    public function aplicar(Pedido $pedido, string $transicion): void
    {
        try {
            $bloqueos = $this->pedidoStateMachine->buildTransitionBlockerList($pedido, $transicion);
        } catch (UndefinedTransitionException) {
            throw new \DomainException('Acción desconocida.');
        }

        foreach ($bloqueos as $bloqueo) {
            // Si el bloqueo viene del estado actual se da un mensaje genérico; si viene de una regla
            // del subscriber (por ejemplo, quién puede cancelar) se muestra su motivo.
            throw new \DomainException($bloqueo->getCode() === TransitionBlocker::BLOCKED_BY_MARKING
                ? 'Este pedido no admite ese cambio en su estado actual.'
                : $bloqueo->getMessage());
        }

        $conexion = $this->em->getConnection();
        $conexion->beginTransaction();

        try {
            $this->pedidoStateMachine->apply($pedido, $transicion);

            if ($transicion === 'cancelar') {
                $this->devolverStock($pedido);
            }

            $this->em->flush();
            $conexion->commit();
        } catch (\Throwable $e) {
            $conexion->rollBack();
            throw $e;
        }

        if ($transicion === 'enviar') {
            $this->bus->dispatch(new PedidoEnviado($pedido->getId()));
        }
    }

    private function devolverStock(Pedido $pedido): void
    {
        foreach ($pedido->getLineas() as $linea) {
            if ($linea->getProducto() === null) {
                continue;
            }

            // Suma atómica en la base de datos: no pisa otras ventas que estén ocurriendo a la vez.
            $this->em->createQueryBuilder()
                ->update(Producto::class, 'p')
                ->set('p.stock', 'p.stock + :cantidad')
                ->where('p.id = :id')
                ->setParameter('cantidad', $linea->getCantidad())
                ->setParameter('id', $linea->getProducto()->getId())
                ->getQuery()->execute();
        }
    }
}
