<?php

namespace App\Form\Model;

use App\Entity\DireccionEnvio;
use App\Entity\Pedido;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Lo que el cliente rellena al finalizar la compra. No es una entidad: el pedido se crea
 * a partir de estos datos en ProcesadorPedidos.
 */
class DatosCompra
{
    #[Assert\Valid]
    public DireccionEnvio $direccion;

    #[Assert\NotBlank(message: 'Elige cómo quieres pagar.')]
    #[Assert\Choice(choices: Pedido::METODOS_PAGO)]
    public ?string $metodoPago = Pedido::TRANSFERENCIA;

    #[Assert\Length(max: 255)]
    public ?string $notas = null;

    public function __construct(?DireccionEnvio $direccion = null)
    {
        $this->direccion = $direccion ?? new DireccionEnvio();
    }
}
