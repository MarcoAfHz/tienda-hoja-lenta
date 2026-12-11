<?php

namespace App\Tienda;

use App\Entity\Producto;

final readonly class LineaCarrito
{
    public function __construct(
        public Producto $producto,
        public int $cantidad,
    ) {
    }

    public function getTotalCentimos(): int
    {
        return $this->producto->getPrecioCentimos() * $this->cantidad;
    }

    // False si desde que se añadió al carrito se ha agotado o quedan menos unidades.
    public function estaDisponible(): bool
    {
        return $this->producto->sePuedeComprar($this->cantidad);
    }
}
