<?php

namespace App\Controller\Admin;

use App\Repository\PedidoRepository;
use App\Repository\ProductoRepository;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class PanelController extends AbstractController
{
    #[Route('/admin', name: 'admin', methods: ['GET'])]
    public function panel(PedidoRepository $pedidos, ProductoRepository $productos, ClockInterface $reloj): Response
    {
        $madrid = new \DateTimeZone('Europe/Madrid');
        $hoy = $reloj->now()->setTimezone($madrid)->setTime(0, 0);
        $inicioMes = $hoy->modify('first day of this month');

        // Últimos 14 días para la gráfica, con los días sin ventas a cero.
        $desde = $hoy->modify('-13 days');
        $ventas = $pedidos->ventasPorDia($desde->setTimezone(new \DateTimeZone('UTC')));
        $grafica = [];
        for ($dia = $desde; $dia <= $hoy; $dia = $dia->modify('+1 day')) {
            $grafica[] = ['dia' => $dia, 'importe' => $ventas[$dia->format('Y-m-d')] ?? 0];
        }

        $hora = (int) $reloj->now()->setTimezone($madrid)->format('G');

        return $this->render('admin/panel.html.twig', [
            'saludo' => match (true) { $hora < 6 => 'Buenas noches', $hora < 14 => 'Buenos días', $hora < 21 => 'Buenas tardes', default => 'Buenas noches' },
            'mes' => $pedidos->ventasDesde($inicioMes->setTimezone(new \DateTimeZone('UTC'))),
            'por_estado' => $pedidos->contarPorEstado(),
            'grafica' => $grafica,
            'maximo_grafica' => max(1, ...array_column($grafica, 'importe')),
            'ultimos' => $pedidos->listadoAdmin(null, '', 1),
            'poco_stock' => $productos->conPocoStock(),
        ]);
    }
}
