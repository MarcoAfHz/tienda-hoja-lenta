<?php

namespace App\Tienda;

use App\Entity\DireccionEnvio;
use App\Entity\Pedido;
use App\Entity\Usuario;
use App\Message\PedidoRealizado;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Convierte el carrito en un pedido: descuenta el stock y guarda el pedido en una sola transacción.
 */
class ProcesadorPedidos
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Carrito $carrito,
        private readonly WorkflowInterface $pedidoStateMachine,
        private readonly MessageBusInterface $bus,
        private readonly ClockInterface $reloj,
    ) {
    }

    /**
     * @throws \DomainException si el carrito está vacío o falta stock de algún producto
     */
    public function crear(Usuario $cliente, DireccionEnvio $direccion, string $metodoPago, ?string $notas): Pedido
    {
        $lineas = $this->carrito->lineas();
        if ($lineas === []) {
            throw new \DomainException('Tu carrito está vacío.');
        }

        // Se bloquean los productos siempre en el mismo orden (por id) para evitar interbloqueos
        // si dos clientes compran a la vez los mismos productos.
        usort($lineas, fn (LineaCarrito $a, LineaCarrito $b) => $a->producto->getId() <=> $b->producto->getId());

        $pedido = new Pedido($cliente, $direccion, $metodoPago, $notas, $this->reloj->now());
        $conexion = $this->em->getConnection();
        $conexion->beginTransaction();

        try {
            foreach ($lineas as $linea) {
                // SELECT ... FOR UPDATE: relee el stock real y nadie más puede cambiarlo hasta el commit.
                $this->em->refresh($linea->producto, LockMode::PESSIMISTIC_WRITE);
                $linea->producto->descontarStock($linea->cantidad);
                $pedido->agregarLinea($linea->producto, $linea->cantidad);
            }

            $this->em->persist($pedido);
            $this->em->flush();
            $pedido->asignarNumero();

            // Con pago al recibir no hay que esperar a nadie: el pedido pasa directamente a preparación.
            if ($metodoPago === Pedido::CONTRA_REEMBOLSO) {
                $this->pedidoStateMachine->apply($pedido, 'confirmar_pago');
            }

            $this->em->flush();
            $conexion->commit();
        } catch (\Throwable $e) {
            // No se ha hecho flush del stock descontado en memoria y la petición termina con una redirección,
            // así que basta con deshacer la transacción.
            $conexion->rollBack();
            throw $e;
        }

        $this->carrito->vaciar();

        // El correo de confirmación sale en segundo plano. Se envía después del commit
        // para que el worker encuentre el pedido ya guardado.
        $this->bus->dispatch(new PedidoRealizado($pedido->getId()));

        return $pedido;
    }
}
