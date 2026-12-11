<?php

namespace App\Tienda;

use App\Entity\Producto;
use App\Repository\ProductoRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Carrito guardado en la sesión como [id de producto => cantidad].
 * En la sesión solo hay ids: precios y stock se leen siempre de la base de datos.
 */
class Carrito
{
    private const CLAVE = 'carrito';
    public const MAXIMO_POR_PRODUCTO = 20;

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ProductoRepository $productos,
    ) {
    }

    public function anadir(Producto $producto, int $cantidad): void
    {
        $contenido = $this->contenido();
        $nuevaCantidad = ($contenido[$producto->getId()] ?? 0) + $cantidad;

        $this->comprobar($producto, $nuevaCantidad);
        $contenido[$producto->getId()] = $nuevaCantidad;
        $this->guardar($contenido);
    }

    public function cambiarCantidad(Producto $producto, int $cantidad): void
    {
        if ($cantidad <= 0) {
            $this->quitar($producto);

            return;
        }

        $this->comprobar($producto, $cantidad);
        $contenido = $this->contenido();
        $contenido[$producto->getId()] = $cantidad;
        $this->guardar($contenido);
    }

    public function quitar(Producto $producto): void
    {
        $contenido = $this->contenido();
        unset($contenido[$producto->getId()]);
        $this->guardar($contenido);
    }

    public function vaciar(): void
    {
        $this->guardar([]);
    }

    /** @return list<LineaCarrito> */
    public function lineas(): array
    {
        $contenido = $this->contenido();
        $productos = $this->productos->porIds(array_keys($contenido));

        $lineas = [];
        foreach ($contenido as $id => $cantidad) {
            $producto = $productos[$id] ?? null;

            // Si el producto se ha borrado o retirado de la venta desaparece del carrito.
            if ($producto === null || !$producto->isActivo()) {
                unset($contenido[$id]);
                continue;
            }

            $lineas[] = new LineaCarrito($producto, $cantidad);
        }

        if (count($contenido) !== count($lineas)) {
            $this->guardar($contenido);
        }

        return $lineas;
    }

    public function resumen(): ResumenCarrito
    {
        return new ResumenCarrito($this->lineas());
    }

    // Para el contador de la cabecera: no consulta la base de datos.
    public function unidades(): int
    {
        $sesion = $this->sesion();

        // No se abre una sesión nueva solo para pintar un 0 en la cabecera.
        if ($sesion === null || !$this->requestStack->getCurrentRequest()?->hasPreviousSession()) {
            return 0;
        }

        return array_sum($this->contenido());
    }

    private function comprobar(Producto $producto, int $cantidad): void
    {
        if (!$producto->isActivo()) {
            throw new \DomainException('Este producto ya no está a la venta.');
        }

        if ($cantidad > self::MAXIMO_POR_PRODUCTO) {
            throw new \DomainException(sprintf('Puedes pedir como máximo %d unidades de cada producto.', self::MAXIMO_POR_PRODUCTO));
        }

        if ($cantidad > $producto->getStock()) {
            throw new \DomainException(sprintf('Solo quedan %d unidades de «%s».', $producto->getStock(), $producto->getNombre()));
        }
    }

    /** @return array<int, int> */
    private function contenido(): array
    {
        return $this->sesion()?->get(self::CLAVE, []) ?? [];
    }

    /** @param array<int, int> $contenido */
    private function guardar(array $contenido): void
    {
        $this->sesion()?->set(self::CLAVE, $contenido);
    }

    private function sesion(): ?SessionInterface
    {
        try {
            return $this->requestStack->getSession();
        } catch (\Throwable) {
            // Fuera de una petición HTTP (comandos, workers) no hay sesión.
            return null;
        }
    }
}
