<?php

namespace App\Repository;

use App\Entity\Categoria;
use App\Entity\Producto;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Producto>
 */
class ProductoRepository extends ServiceEntityRepository
{
    public const POR_PAGINA = 12;

    // Órdenes que acepta el catálogo. La clave viene de la URL; nunca se mete texto del usuario en el DQL.
    public const ORDENES = [
        'destacados' => ['p.destacado' => 'DESC', 'p.nombre' => 'ASC'],
        'precio-asc' => ['p.precioCentimos' => 'ASC'],
        'precio-desc' => ['p.precioCentimos' => 'DESC'],
        'nombre' => ['p.nombre' => 'ASC'],
        'novedades' => ['p.creadoEn' => 'DESC', 'p.id' => 'DESC'],
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Producto::class);
    }

    /** @return Paginator<Producto> */
    public function catalogo(?Categoria $categoria, string $busqueda, string $orden, int $pagina): Paginator
    {
        $qb = $this->activos();

        if ($categoria !== null) {
            $qb->andWhere('p.categoria = :categoria')->setParameter('categoria', $categoria);
        }

        if ($busqueda !== '') {
            $qb->andWhere('p.nombre LIKE :q OR p.resumen LIKE :q OR p.origen LIKE :q OR p.notasCata LIKE :q')
                ->setParameter('q', '%'.addcslashes($busqueda, '%_').'%');
        }

        foreach (self::ORDENES[$orden] ?? self::ORDENES['destacados'] as $campo => $sentido) {
            $qb->addOrderBy($campo, $sentido);
        }

        return $this->paginar($qb, $pagina);
    }

    /** @return list<Producto> */
    public function destacados(int $limite = 8): array
    {
        return $this->activos()
            ->andWhere('p.destacado = true')
            ->orderBy('p.nombre', 'ASC')
            ->setMaxResults($limite)
            ->getQuery()->getResult();
    }

    /** @return list<Producto> */
    public function relacionados(Producto $producto, int $limite = 4): array
    {
        return $this->activos()
            ->andWhere('p.categoria = :categoria AND p != :producto')
            ->setParameter('categoria', $producto->getCategoria())
            ->setParameter('producto', $producto)
            ->orderBy('p.destacado', 'DESC')
            ->addOrderBy('p.nombre', 'ASC')
            ->setMaxResults($limite)
            ->getQuery()->getResult();
    }

    public function activoPorSlug(string $slug): ?Producto
    {
        return $this->activos()
            ->andWhere('p.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()->getOneOrNullResult();
    }

    /**
     * Productos del carrito en una sola consulta, indexados por id.
     *
     * @param list<int> $ids
     *
     * @return array<int, Producto>
     */
    public function porIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->createQueryBuilder('p', 'p.id')
            ->andWhere('p.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()->getResult();
    }

    /** @return Paginator<Producto> */
    public function listadoAdmin(string $busqueda, int $pagina): Paginator
    {
        $qb = $this->createQueryBuilder('p')
            ->addSelect('c')
            ->join('p.categoria', 'c')
            ->orderBy('p.activo', 'DESC')
            ->addOrderBy('p.nombre', 'ASC');

        if ($busqueda !== '') {
            $qb->andWhere('p.nombre LIKE :q OR p.slug LIKE :q')->setParameter('q', '%'.addcslashes($busqueda, '%_').'%');
        }

        return $this->paginar($qb, $pagina, 20);
    }

    /** @return list<Producto> */
    public function conPocoStock(int $limite = 6): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.activo = true AND p.stock <= 5')
            ->orderBy('p.stock', 'ASC')
            ->setMaxResults($limite)
            ->getQuery()->getResult();
    }

    private function activos(): QueryBuilder
    {
        // Se trae la categoría en la misma consulta porque las tarjetas la muestran.
        return $this->createQueryBuilder('p')
            ->addSelect('c')
            ->join('p.categoria', 'c')
            ->andWhere('p.activo = true');
    }

    /** @return Paginator<Producto> */
    private function paginar(QueryBuilder $qb, int $pagina, int $porPagina = self::POR_PAGINA): Paginator
    {
        $qb->setFirstResult((max(1, $pagina) - 1) * $porPagina)->setMaxResults($porPagina);

        return new Paginator($qb);
    }
}
