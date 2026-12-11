<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Una línea del pedido. Guarda una copia del nombre, el precio y el IVA del momento de la compra:
 * si después cambia el precio del producto o se borra, el pedido sigue mostrando lo que se cobró.
 */
#[ORM\Entity]
class LineaPedido
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lineas')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Pedido $pedido;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Producto $producto;

    #[ORM\Column(length: 120)]
    private string $nombreProducto;

    #[ORM\Column]
    private int $precioUnitarioCentimos;

    #[ORM\Column]
    private int $iva;

    #[ORM\Column]
    private int $cantidad;

    public function __construct(Pedido $pedido, Producto $producto, int $cantidad)
    {
        $this->pedido = $pedido;
        $this->producto = $producto;
        $this->nombreProducto = $producto->getNombre();
        $this->precioUnitarioCentimos = $producto->getPrecioCentimos();
        $this->iva = $producto->getIva();
        $this->cantidad = $cantidad;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProducto(): ?Producto
    {
        return $this->producto;
    }

    public function getNombreProducto(): string
    {
        return $this->nombreProducto;
    }

    public function getPrecioUnitarioCentimos(): int
    {
        return $this->precioUnitarioCentimos;
    }

    public function getIva(): int
    {
        return $this->iva;
    }

    public function getCantidad(): int
    {
        return $this->cantidad;
    }

    public function getTotalCentimos(): int
    {
        return $this->precioUnitarioCentimos * $this->cantidad;
    }

    // Parte del total que es IVA. El precio ya lo incluye: base = total / (1 + tipo).
    public function getCuotaIvaCentimos(): int
    {
        $total = $this->getTotalCentimos();

        return $total - (int) round($total * 100 / (100 + $this->iva));
    }
}
