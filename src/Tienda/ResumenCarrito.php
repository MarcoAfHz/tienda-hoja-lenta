<?php

namespace App\Tienda;

final readonly class ResumenCarrito
{
    public int $unidades;
    public int $subtotalCentimos;
    public int $envioCentimos;
    public int $totalCentimos;
    public int $faltaParaEnvioGratisCentimos;

    /** @param list<LineaCarrito> $lineas */
    public function __construct(public array $lineas)
    {
        $this->unidades = array_sum(array_map(fn (LineaCarrito $l) => $l->cantidad, $lineas));
        $this->subtotalCentimos = array_sum(array_map(fn (LineaCarrito $l) => $l->getTotalCentimos(), $lineas));
        $this->envioCentimos = GastosEnvio::para($this->subtotalCentimos);
        $this->totalCentimos = $this->subtotalCentimos + $this->envioCentimos;
        $this->faltaParaEnvioGratisCentimos = GastosEnvio::faltaParaGratis($this->subtotalCentimos);
    }

    public function estaVacio(): bool
    {
        return $this->lineas === [];
    }

    public function todoDisponible(): bool
    {
        foreach ($this->lineas as $linea) {
            if (!$linea->estaDisponible()) {
                return false;
            }
        }

        return true;
    }

    // Porcentaje del camino hacia el envío gratis, para la barra del carrito.
    public function progresoEnvioGratis(): int
    {
        return min(100, (int) floor($this->subtotalCentimos * 100 / GastosEnvio::GRATIS_DESDE_CENTIMOS));
    }
}
