<?php

namespace App\Message;

final readonly class PedidoEnviado
{
    public function __construct(public int $pedidoId)
    {
    }
}
