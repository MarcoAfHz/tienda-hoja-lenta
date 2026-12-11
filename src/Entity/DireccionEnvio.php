<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Datos de entrega de un pedido. Es un Embeddable: sus columnas se guardan en la tabla del pedido,
 * pero en el código se trata como un objeto propio y se reutiliza en el formulario de compra.
 */
#[ORM\Embeddable]
class DireccionEnvio
{
    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Escribe el nombre de quien recibe el pedido.')]
    #[Assert\Length(max: 120)]
    public string $nombre = '';

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'Escribe la dirección.')]
    #[Assert\Length(max: 200)]
    public string $direccion = '';

    #[ORM\Column(length: 5)]
    #[Assert\NotBlank(message: 'Escribe el código postal.')]
    #[Assert\Regex('/^(0[1-9]|[1-4]\d|5[0-2])\d{3}$/', message: 'El código postal no es válido.')]
    public string $codigoPostal = '';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Escribe la población.')]
    public string $ciudad = '';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Escribe la provincia.')]
    public string $provincia = '';

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'Escribe un teléfono para el repartidor.')]
    #[Assert\Regex('/^(\+34)?[6-9]\d{8}$/', message: 'Escribe un teléfono español de 9 cifras.', normalizer: [self::class, 'limpiarTelefono'])]
    public string $telefono = '';

    public static function limpiarTelefono(string $telefono): string
    {
        return preg_replace('/[\s.-]/', '', $telefono) ?? $telefono;
    }

    public function getLineaCiudad(): string
    {
        return sprintf('%s %s (%s)', $this->codigoPostal, $this->ciudad, $this->provincia);
    }
}
