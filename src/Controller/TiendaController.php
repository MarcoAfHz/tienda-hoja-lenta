<?php

namespace App\Controller;

use App\Repository\CategoriaRepository;
use App\Repository\ProductoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

class TiendaController extends AbstractController
{
    public function __construct(
        private readonly ProductoRepository $productos,
        private readonly CategoriaRepository $categorias,
    ) {
    }

    #[Route('/', name: 'inicio', methods: ['GET'])]
    public function inicio(): Response
    {
        return $this->render('tienda/inicio.html.twig', [
            'destacados' => $this->productos->destacados(8),
            'categorias' => $this->categorias->ordenadas(),
        ]);
    }

    #[Route('/tienda', name: 'catalogo', methods: ['GET'])]
    public function catalogo(
        #[MapQueryParameter] ?string $categoria = null,
        #[MapQueryParameter] string $q = '',
        #[MapQueryParameter] string $orden = 'destacados',
        #[MapQueryParameter] int $pagina = 1,
    ): Response {
        $categoriaActual = $categoria !== null ? $this->categorias->findOneBy(['slug' => $categoria]) : null;
        if ($categoria !== null && $categoriaActual === null) {
            throw $this->createNotFoundException('Categoría no encontrada.');
        }

        if (!array_key_exists($orden, ProductoRepository::ORDENES)) {
            $orden = 'destacados';
        }

        $productos = $this->productos->catalogo($categoriaActual, trim($q), $orden, $pagina);

        return $this->render('tienda/catalogo.html.twig', [
            'productos' => $productos,
            'categorias' => $this->categorias->ordenadas(),
            'categoria_actual' => $categoriaActual,
            'q' => trim($q),
            'orden' => $orden,
            'pagina' => max(1, $pagina),
            'paginas' => max(1, (int) ceil(count($productos) / ProductoRepository::POR_PAGINA)),
        ]);
    }

    #[Route('/tienda/{slug}', name: 'producto', methods: ['GET'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function producto(string $slug): Response
    {
        // Los productos retirados de la venta dan 404 en la tienda aunque existan.
        $producto = $this->productos->activoPorSlug($slug) ?? throw $this->createNotFoundException('Producto no encontrado.');

        return $this->render('tienda/producto.html.twig', [
            'producto' => $producto,
            'relacionados' => $this->productos->relacionados($producto),
        ]);
    }
}
