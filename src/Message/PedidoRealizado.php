<?php

namespace App\Message;

// Se guarda solo el id: el worker vuelve a leer el pedido de la base de datos al procesarlo.
final readonly class PedidoRealizado
{
    public function __construct(public int $pedidoId)
    {
    }
}
