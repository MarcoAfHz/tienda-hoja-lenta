<?php

namespace App\Twig;

use App\Repository\CategoriaRepository;
use App\Tienda\Carrito;
use Twig\Attribute\AsTwigFunction;

/**
 * Datos que necesita la cabecera en todas las páginas.
 */
class TiendaExtension
{
    public function __construct(
        private readonly Carrito $carrito,
        private readonly CategoriaRepository $categorias,
    ) {
    }

    #[AsTwigFunction('carrito_unidades')]
    public function unidadesCarrito(): int
    {
        return $this->carrito->unidades();
    }

    /** @return list<\App\Entity\Categoria> */
    #[AsTwigFunction('categorias_menu')]
    public function categoriasMenu(): array
    {
        return $this->categorias->ordenadas();
    }
}
