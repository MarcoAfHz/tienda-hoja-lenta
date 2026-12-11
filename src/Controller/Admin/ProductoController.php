<?php

namespace App\Controller\Admin;

use App\Entity\Producto;
use App\Form\ProductoType;
use App\Repository\ProductoRepository;
use App\Tienda\SubidaImagenes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/productos')]
class ProductoController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SubidaImagenes $imagenes,
    ) {
    }

    #[Route('', name: 'admin_productos', methods: ['GET'])]
    public function listado(ProductoRepository $productos, #[MapQueryParameter] string $q = '', #[MapQueryParameter] int $pagina = 1): Response
    {
        $listado = $productos->listadoAdmin(trim($q), $pagina);

        return $this->render('admin/productos.html.twig', [
            'productos' => $listado,
            'q' => trim($q),
            'pagina' => max(1, $pagina),
            'paginas' => max(1, (int) ceil(count($listado) / 20)),
        ]);
    }

    #[Route('/nuevo', name: 'admin_producto_nuevo', methods: ['GET', 'POST'])]
    public function nuevo(Request $request): Response
    {
        return $this->formulario($request, new Producto());
    }

    #[Route('/{id}/editar', name: 'admin_producto_editar', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function editar(Request $request, Producto $producto): Response
    {
        return $this->formulario($request, $producto);
    }

    private function formulario(Request $request, Producto $producto): Response
    {
        $form = $this->createForm(ProductoType::class, $producto);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $foto = $form->get('imagen')->getData();
            if ($foto !== null) {
                $producto->setImagen($this->imagenes->guardar($foto, $producto->getImagen()));
            }

            $esNuevo = $producto->getId() === null;
            $this->em->persist($producto);
            $this->em->flush();
            $this->addFlash('exito', $esNuevo ? 'Producto creado.' : 'Cambios guardados.');

            return $this->redirectToRoute('admin_productos');
        }

        return $this->render('admin/producto_formulario.html.twig', [
            'form' => $form,
            'producto' => $producto,
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }
}
