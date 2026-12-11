<?php

namespace App\Repository;

use App\Entity\Pedido;
use App\Entity\Usuario;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Pedido>
 */
class PedidoRepository extends ServiceEntityRepository
{
    public const POR_PAGINA = 20;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pedido::class);
    }

    /** @return list<Pedido> */
    public function delCliente(Usuario $cliente): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('l')
            ->leftJoin('p.lineas', 'l')
            ->andWhere('p.cliente = :cliente')
            ->setParameter('cliente', $cliente)
            ->orderBy('p.creadoEn', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->getQuery()->getResult();
    }

    public function conLineasPorNumero(string $numero): ?Pedido
    {
        return $this->createQueryBuilder('p')
            ->addSelect('l', 'c')
            ->leftJoin('p.lineas', 'l')
            ->join('p.cliente', 'c')
            ->andWhere('p.numero = :numero')
            ->setParameter('numero', $numero)
            ->getQuery()->getOneOrNullResult();
    }

    /** @return Paginator<Pedido> */
    public function listadoAdmin(?string $estado, string $busqueda, int $pagina): Paginator
    {
        $qb = $this->createQueryBuilder('p')
            ->addSelect('c')
            ->join('p.cliente', 'c')
            ->orderBy('p.creadoEn', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->setFirstResult((max(1, $pagina) - 1) * self::POR_PAGINA)
            ->setMaxResults(self::POR_PAGINA);

        if ($estado !== null) {
            $qb->andWhere('p.estado = :estado')->setParameter('estado', $estado);
        }

        if ($busqueda !== '') {
            $qb->andWhere('p.numero LIKE :q OR c.nombre LIKE :q OR c.email LIKE :q')
                ->setParameter('q', '%'.addcslashes($busqueda, '%_').'%');
        }

        return new Paginator($qb, fetchJoinCollection: false);
    }

    /** @return array<string, int> número de pedidos por estado */
    public function contarPorEstado(): array
    {
        $filas = $this->createQueryBuilder('p')
            ->select('p.estado AS estado, COUNT(p.id) AS total')
            ->groupBy('p.estado')
            ->getQuery()->getArrayResult();

        return array_column(array_map(fn (array $f) => [$f['estado'], (int) $f['total']], $filas), 1, 0);
    }

    /** @return array{pedidos: int, importe: int} ventas no canceladas desde una fecha */
    public function ventasDesde(\DateTimeImmutable $desde): array
    {
        $fila = $this->createQueryBuilder('p')
            ->select('COUNT(p.id) AS pedidos, COALESCE(SUM(p.totalCentimos), 0) AS importe')
            ->andWhere('p.creadoEn >= :desde AND p.estado != :cancelado')
            ->setParameter('desde', $desde)
            ->setParameter('cancelado', 'cancelado')
            ->getQuery()->getSingleResult();

        return ['pedidos' => (int) $fila['pedidos'], 'importe' => (int) $fila['importe']];
    }

    /**
     * Importe vendido por día para la gráfica del panel.
     *
     * @return array<string, int> [Y-m-d => céntimos]
     */
    public function ventasPorDia(\DateTimeImmutable $desde): array
    {
        $pedidos = $this->createQueryBuilder('p')
            ->select('p.creadoEn, p.totalCentimos')
            ->andWhere('p.creadoEn >= :desde AND p.estado != :cancelado')
            ->setParameter('desde', $desde)
            ->setParameter('cancelado', 'cancelado')
            ->getQuery()->getArrayResult();

        // Se agrupa en PHP para no depender de funciones de fecha de MySQL en el DQL.
        $porDia = [];
        foreach ($pedidos as $pedido) {
            $dia = $pedido['creadoEn']->setTimezone(new \DateTimeZone('Europe/Madrid'))->format('Y-m-d');
            $porDia[$dia] = ($porDia[$dia] ?? 0) + $pedido['totalCentimos'];
        }

        return $porDia;
    }
}
