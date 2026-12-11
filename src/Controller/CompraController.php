<?php

namespace App\Controller;

use App\Entity\DireccionEnvio;
use App\Entity\Pedido;
use App\Entity\Usuario;
use App\Form\CompraType;
use App\Form\Model\DatosCompra;
use App\Repository\PedidoRepository;
use App\Security\PedidoVoter;
use App\Tienda\Carrito;
use App\Tienda\ProcesadorPedidos;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/pedido')]
class CompraController extends AbstractController
{
    #[Route('/finalizar', name: 'compra', methods: ['GET', 'POST'])]
    public function finalizar(
        Request $request,
        #[CurrentUser] Usuario $usuario,
        Carrito $carrito,
        ProcesadorPedidos $procesador,
        PedidoRepository $pedidos,
    ): Response {
        $resumen = $carrito->resumen();
        if ($resumen->estaVacio()) {
            $this->addFlash('error', 'Tu carrito está vacío.');

            return $this->redirectToRoute('carrito');
        }

        // Se rellena con la dirección del último pedido para no tener que escribirla otra vez.
        $ultimo = $pedidos->findOneBy(['cliente' => $usuario], ['id' => 'DESC']);
        $direccion = $ultimo !== null ? clone $ultimo->getDireccion() : new DireccionEnvio();
        if ($direccion->nombre === '') {
            $direccion->nombre = $usuario->getNombre();
        }

        $datos = new DatosCompra($direccion);
        $form = $this->createForm(CompraType::class, $datos);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $datos->direccion->telefono = DireccionEnvio::limpiarTelefono($datos->direccion->telefono);
                $pedido = $procesador->crear($usuario, $datos->direccion, $datos->metodoPago, $datos->notas);

                return $this->redirectToRoute('compra_confirmada', ['numero' => $pedido->getNumero()]);
            } catch (\DomainException $e) {
                // Por ejemplo, otro cliente se ha llevado las últimas unidades mientras rellenabas los datos.
                $this->addFlash('error', $e->getMessage());

                return $this->redirectToRoute('carrito');
            }
        }

        return $this->render('compra/finalizar.html.twig', [
            'form' => $form,
            'resumen' => $resumen,
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/{numero}/confirmado', name: 'compra_confirmada', methods: ['GET'])]
    public function confirmado(string $numero, PedidoRepository $pedidos): Response
    {
        $pedido = $pedidos->conLineasPorNumero($numero) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted(PedidoVoter::VER, $pedido);

        return $this->render('compra/confirmado.html.twig', [
            'pedido' => $pedido,
            'es_transferencia' => $pedido->getMetodoPago() === Pedido::TRANSFERENCIA,
        ]);
    }
}
