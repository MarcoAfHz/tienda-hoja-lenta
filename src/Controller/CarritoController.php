<?php

namespace App\Controller;

use App\Entity\Producto;
use App\Tienda\Carrito;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/carrito')]
class CarritoController extends AbstractController
{
    public function __construct(private readonly Carrito $carrito)
    {
    }

    #[Route('', name: 'carrito', methods: ['GET'])]
    public function ver(): Response
    {
        return $this->render('carrito/ver.html.twig', ['resumen' => $this->carrito->resumen()]);
    }

    #[Route('/anadir/{id}', name: 'carrito_anadir', methods: ['POST'])]
    #[IsCsrfTokenValid('carrito')]
    public function anadir(Producto $producto, Request $request): RedirectResponse
    {
        try {
            $this->carrito->anadir($producto, max(1, $request->getPayload()->getInt('cantidad', 1)));
            $this->addFlash('exito', sprintf('«%s» está en tu carrito.', $producto->getNombre()));
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute('producto', ['slug' => $producto->getSlug()]);
        }

        if ($request->getPayload()->has('ir_al_carrito')) {
            return $this->redirectToRoute('carrito');
        }

        // Desde el catálogo se vuelve a la misma página. Solo se aceptan rutas internas
        // ("/tienda?..."), nunca una URL completa, para que nadie pueda usarlo para redirigir a otra web.
        $volver = $request->getPayload()->getString('volver');
        if (str_starts_with($volver, '/') && !str_starts_with($volver, '//')) {
            return $this->redirect($volver);
        }

        return $this->redirectToRoute('producto', ['slug' => $producto->getSlug()]);
    }

    #[Route('/cambiar/{id}', name: 'carrito_cambiar', methods: ['POST'])]
    #[IsCsrfTokenValid('carrito')]
    public function cambiar(Producto $producto, Request $request): RedirectResponse
    {
        try {
            $this->carrito->cambiarCantidad($producto, $request->getPayload()->getInt('cantidad'));
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('carrito');
    }

    #[Route('/quitar/{id}', name: 'carrito_quitar', methods: ['POST'])]
    #[IsCsrfTokenValid('carrito')]
    public function quitar(Producto $producto): RedirectResponse
    {
        $this->carrito->quitar($producto);
        $this->addFlash('exito', sprintf('Has quitado «%s» del carrito.', $producto->getNombre()));

        return $this->redirectToRoute('carrito');
    }
}
