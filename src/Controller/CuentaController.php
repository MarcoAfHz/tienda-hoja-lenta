<?php

namespace App\Controller;

use App\Entity\Usuario;
use App\Repository\PedidoRepository;
use App\Security\PedidoVoter;
use App\Tienda\GestorPedidos;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/mi-cuenta')]
class CuentaController extends AbstractController
{
    public function __construct(private readonly PedidoRepository $pedidos)
    {
    }

    #[Route('', name: 'cuenta', methods: ['GET'])]
    public function pedidos(#[CurrentUser] Usuario $usuario): Response
    {
        return $this->render('cuenta/pedidos.html.twig', ['pedidos' => $this->pedidos->delCliente($usuario)]);
    }

    #[Route('/pedidos/{numero}', name: 'cuenta_pedido', methods: ['GET'])]
    public function pedido(string $numero): Response
    {
        $pedido = $this->pedidos->conLineasPorNumero($numero) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted(PedidoVoter::VER, $pedido);

        return $this->render('cuenta/pedido.html.twig', ['pedido' => $pedido]);
    }

    #[Route('/pedidos/{numero}/cancelar', name: 'cuenta_pedido_cancelar', methods: ['POST'])]
    #[IsCsrfTokenValid('cancelar-pedido')]
    public function cancelar(string $numero, GestorPedidos $gestor): RedirectResponse
    {
        $pedido = $this->pedidos->conLineasPorNumero($numero) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted(PedidoVoter::VER, $pedido);

        try {
            $gestor->aplicar($pedido, 'cancelar');
            $this->addFlash('exito', 'Hemos cancelado tu pedido.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('cuenta_pedido', ['numero' => $numero]);
    }
}
