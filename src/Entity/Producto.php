<?php

namespace App\Entity;

use App\Repository\ProductoRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductoRepository::class)]
#[ORM\Index(columns: ['activo', 'destacado'])]
#[UniqueEntity('slug', message: 'Ya hay un producto con esta dirección.')]
class Producto
{
    // Dibujo que se usa en la tienda cuando el producto no tiene foto.
    public const ILUSTRACIONES = ['Lata' => 'lata', 'Bolsa' => 'bolsa', 'Tetera' => 'tetera', 'Taza' => 'taza'];

    // Tipos de IVA en España: reducido para alimentación (té e infusiones) y general para el resto.
    public const TIPOS_IVA = ['10 % (alimentación)' => 10, '21 % (general)' => 21];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Elige una categoría.')]
    private ?Categoria $categoria = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private string $nombre = '';

    #[ORM\Column(length: 140, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Solo minúsculas, números y guiones.')]
    private string $slug = '';

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 160)]
    private string $resumen = '';

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private string $descripcion = '';

    // Datos de ficha: de dónde viene, a qué sabe y cómo se presenta.
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $origen = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $notasCata = null;

    #[ORM\Column(length: 60)]
    #[Assert\NotBlank]
    private string $formato = '';

    // Cómo se prepara: "80 °C · 2 min · 3 g por taza". Vacío en los accesorios.
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $preparacion = null;

    // Precio de venta al público con IVA incluido, en céntimos.
    #[ORM\Column]
    #[Assert\Positive(message: 'El precio tiene que ser mayor que cero.')]
    private int $precioCentimos = 0;

    #[ORM\Column]
    #[Assert\Choice(choices: [10, 21])]
    private int $iva = 10;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $stock = 0;

    #[ORM\Column]
    private bool $activo = true;

    #[ORM\Column]
    private bool $destacado = false;

    #[ORM\Column(length: 10)]
    #[Assert\Choice(choices: ['lata', 'bolsa', 'tetera', 'taza'])]
    private string $ilustracion = 'lata';

    #[ORM\Column(length: 7)]
    #[Assert\Regex('/^#[0-9a-f]{6}$/i', message: 'Usa un color en formato #rrggbb.')]
    private string $color = '#6b8f5e';

    // Nombre del fichero subido en public/uploads/productos.
    #[ORM\Column(length: 120, nullable: true)]
    private ?string $imagen = null;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    public function __construct()
    {
        $this->creadoEn = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCategoria(): ?Categoria
    {
        return $this->categoria;
    }

    public function setCategoria(?Categoria $categoria): static
    {
        $this->categoria = $categoria;

        return $this;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function setNombre(string $nombre): static
    {
        $this->nombre = trim($nombre);

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getResumen(): string
    {
        return $this->resumen;
    }

    public function setResumen(string $resumen): static
    {
        $this->resumen = trim($resumen);

        return $this;
    }

    public function getDescripcion(): string
    {
        return $this->descripcion;
    }

    public function setDescripcion(string $descripcion): static
    {
        $this->descripcion = trim($descripcion);

        return $this;
    }

    public function getOrigen(): ?string
    {
        return $this->origen;
    }

    public function setOrigen(?string $origen): static
    {
        $this->origen = $origen;

        return $this;
    }

    public function getNotasCata(): ?string
    {
        return $this->notasCata;
    }

    public function setNotasCata(?string $notasCata): static
    {
        $this->notasCata = $notasCata;

        return $this;
    }

    public function getFormato(): string
    {
        return $this->formato;
    }

    public function setFormato(string $formato): static
    {
        $this->formato = trim($formato);

        return $this;
    }

    public function getPreparacion(): ?string
    {
        return $this->preparacion;
    }

    public function setPreparacion(?string $preparacion): static
    {
        $this->preparacion = $preparacion;

        return $this;
    }

    public function getPrecioCentimos(): int
    {
        return $this->precioCentimos;
    }

    public function setPrecioCentimos(int $precioCentimos): static
    {
        $this->precioCentimos = $precioCentimos;

        return $this;
    }

    public function getIva(): int
    {
        return $this->iva;
    }

    public function setIva(int $iva): static
    {
        $this->iva = $iva;

        return $this;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    // Solo para el formulario de administración y los datos de prueba.
    // Las ventas y cancelaciones usan descontarStock() y reponerStock().
    public function setStock(int $stock): static
    {
        $this->stock = $stock;

        return $this;
    }

    public function estaAgotado(): bool
    {
        return $this->stock <= 0;
    }

    public function quedanPocas(): bool
    {
        return $this->stock > 0 && $this->stock <= 5;
    }

    public function sePuedeComprar(int $cantidad = 1): bool
    {
        return $this->activo && $cantidad > 0 && $cantidad <= $this->stock;
    }

    public function descontarStock(int $cantidad): void
    {
        if (!$this->sePuedeComprar($cantidad)) {
            throw new \DomainException(sprintf('No quedan suficientes unidades de «%s» (disponibles: %d).', $this->nombre, $this->activo ? $this->stock : 0));
        }

        $this->stock -= $cantidad;
    }

    public function reponerStock(int $cantidad): void
    {
        $this->stock += $cantidad;
    }

    public function isActivo(): bool
    {
        return $this->activo;
    }

    public function setActivo(bool $activo): static
    {
        $this->activo = $activo;

        return $this;
    }

    public function isDestacado(): bool
    {
        return $this->destacado;
    }

    public function setDestacado(bool $destacado): static
    {
        $this->destacado = $destacado;

        return $this;
    }

    public function getIlustracion(): string
    {
        return $this->ilustracion;
    }

    public function setIlustracion(string $ilustracion): static
    {
        $this->ilustracion = $ilustracion;

        return $this;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function setColor(string $color): static
    {
        $this->color = strtolower($color);

        return $this;
    }

    public function getImagen(): ?string
    {
        return $this->imagen;
    }

    public function setImagen(?string $imagen): static
    {
        $this->imagen = $imagen;

        return $this;
    }

    public function getCreadoEn(): \DateTimeImmutable
    {
        return $this->creadoEn;
    }
}
