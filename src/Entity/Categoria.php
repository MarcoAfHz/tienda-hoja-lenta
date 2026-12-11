<?php

namespace App\Entity;

use App\Repository\CategoriaRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CategoriaRepository::class)]
class Categoria
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    private string $nombre;

    // Parte de la URL: /tienda?categoria=te-verde
    #[ORM\Column(length: 80, unique: true)]
    private string $slug;

    #[ORM\Column(length: 255)]
    private string $descripcion;

    // Orden en el menú y en la portada.
    #[ORM\Column]
    private int $orden;

    public function __construct(string $nombre, string $slug, string $descripcion, int $orden = 0)
    {
        $this->nombre = $nombre;
        $this->slug = $slug;
        $this->descripcion = $descripcion;
        $this->orden = $orden;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getDescripcion(): string
    {
        return $this->descripcion;
    }

    public function getOrden(): int
    {
        return $this->orden;
    }

    public function __toString(): string
    {
        return $this->nombre;
    }
}
