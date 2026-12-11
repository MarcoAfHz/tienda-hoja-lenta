<?php

namespace App\Controller\Admin;

use App\Repository\PedidoRepository;
use App\Tienda\GestorPedidos;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Workflow\WorkflowInterface;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/pedidos')]
class PedidoController extends AbstractController
{
    public function __construct(private readonly PedidoRepository $pedidos)
    {
    }

    #[Route('', name: 'admin_pedidos', methods: ['GET'])]
    public function listado(
        WorkflowInterface $pedidoStateMachine,
        #[MapQueryParameter] ?string $estado = null,
        #[MapQueryParameter] string $q = '',
        #[MapQueryParameter] int $pagina = 1,
    ): Response {
        // Solo se aceptan estados que existen en el workflow.
        $estados = $pedidoStateMachine->getDefinition()->getPlaces();
        if ($estado !== null && !in_array($estado, $estados, true)) {
            $estado = null;
        }

        $pedidos = $this->pedidos->listadoAdmin($estado, trim($q), $pagina);

        return $this->render('admin/pedidos.html.twig', [
            'pedidos' => $pedidos,
            'estados' => $estados,
            'por_estado' => $this->pedidos->contarPorEstado(),
            'estado' => $estado,
            'q' => trim($q),
            'pagina' => max(1, $pagina),
            'paginas' => max(1, (int) ceil(count($pedidos) / PedidoRepository::POR_PAGINA)),
        ]);
    }

    #[Route('/{numero}', name: 'admin_pedido', methods: ['GET'])]
    public function ver(string $numero): Response
    {
        $pedido = $this->pedidos->conLineasPorNumero($numero) ?? throw $this->createNotFoundException();

        return $this->render('admin/pedido.html.twig', ['pedido' => $pedido]);
    }

    #[Route('/{numero}/{transicion}', name: 'admin_pedido_transicion', methods: ['POST'], requirements: ['transicion' => '[a-z_]+'])]
    public function transicion(string $numero, string $transicion, Request $request, GestorPedidos $gestor): RedirectResponse
    {
        $pedido = $this->pedidos->conLineasPorNumero($numero) ?? throw $this->createNotFoundException();

        if (!$this->isCsrfTokenValid('pedido-'.$numero, $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'La sesión ha caducado. Vuelve a intentarlo.');

            return $this->redirectToRoute('admin_pedido', ['numero' => $numero]);
        }

        try {
            $gestor->aplicar($pedido, $transicion);
            $this->addFlash('exito', 'Pedido actualizado.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('admin_pedido', ['numero' => $numero]);
    }
}
