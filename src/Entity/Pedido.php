<?php

namespace App\Entity;

use App\Repository\PedidoRepository;
use App\Tienda\GastosEnvio;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PedidoRepository::class)]
#[ORM\Index(columns: ['estado'])]
class Pedido
{
    public const TRANSFERENCIA = 'transferencia';
    public const CONTRA_REEMBOLSO = 'contra_reembolso';
    public const METODOS_PAGO = [
        'Transferencia bancaria' => self::TRANSFERENCIA,
        'Pago al recibir (contra reembolso)' => self::CONTRA_REEMBOLSO,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Número visible para el cliente (HL-2026-00042). Se asigna al guardar, porque usa el id.
    #[ORM\Column(length: 20, unique: true, nullable: true)]
    private ?string $numero = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Usuario $cliente;

    // Lo gestiona el componente Workflow (config/packages/workflow.yaml).
    #[ORM\Column(length: 20)]
    private string $estado = 'pendiente_pago';

    /** @var Collection<int, LineaPedido> */
    #[ORM\OneToMany(targetEntity: LineaPedido::class, mappedBy: 'pedido', cascade: ['persist'], orphanRemoval: true)]
    private Collection $lineas;

    #[ORM\Embedded(class: DireccionEnvio::class, columnPrefix: 'envio_')]
    private DireccionEnvio $direccion;

    #[ORM\Column(length: 20)]
    private string $metodoPago;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $notas;

    #[ORM\Column]
    private int $subtotalCentimos = 0;

    #[ORM\Column]
    private int $envioCentimos = 0;

    #[ORM\Column]
    private int $totalCentimos = 0;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $confirmadoEn = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $enviadoEn = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $entregadoEn = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $canceladoEn = null;

    public function __construct(Usuario $cliente, DireccionEnvio $direccion, string $metodoPago, ?string $notas, \DateTimeImmutable $creadoEn)
    {
        if (!in_array($metodoPago, self::METODOS_PAGO, true)) {
            throw new \InvalidArgumentException('Método de pago desconocido: '.$metodoPago);
        }

        $this->cliente = $cliente;
        $this->direccion = $direccion;
        $this->metodoPago = $metodoPago;
        $this->notas = $notas !== null && trim($notas) !== '' ? trim($notas) : null;
        $this->creadoEn = $creadoEn;
        $this->lineas = new ArrayCollection();
    }

    public function agregarLinea(Producto $producto, int $cantidad): LineaPedido
    {
        $linea = new LineaPedido($this, $producto, $cantidad);
        $this->lineas->add($linea);

        // Los totales se guardan para no recalcularlos en los listados y para que no cambien nunca.
        $this->subtotalCentimos += $linea->getTotalCentimos();
        $this->envioCentimos = GastosEnvio::para($this->subtotalCentimos);
        $this->totalCentimos = $this->subtotalCentimos + $this->envioCentimos;

        return $linea;
    }

    public function asignarNumero(): void
    {
        if ($this->id === null) {
            throw new \LogicException('El pedido tiene que estar guardado para tener número.');
        }

        $this->numero = sprintf('HL-%s-%05d', $this->creadoEn->format('Y'), $this->id);
    }

    // El subscriber del workflow guarda cuándo entra el pedido en cada estado.
    public function registrarFecha(string $estado, \DateTimeImmutable $fecha): void
    {
        match ($estado) {
            'preparando' => $this->confirmadoEn = $fecha,
            'enviado' => $this->enviadoEn = $fecha,
            'entregado' => $this->entregadoEn = $fecha,
            'cancelado' => $this->canceladoEn = $fecha,
            default => null,
        };
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function getCliente(): Usuario
    {
        return $this->cliente;
    }

    public function getEstado(): string
    {
        return $this->estado;
    }

    // Solo la usa el marking store del workflow. El resto del código aplica transiciones.
    public function setEstado(string $estado): void
    {
        $this->estado = $estado;
    }

    /** @return Collection<int, LineaPedido> */
    public function getLineas(): Collection
    {
        return $this->lineas;
    }

    public function getUnidades(): int
    {
        return array_sum($this->lineas->map(fn (LineaPedido $l) => $l->getCantidad())->toArray());
    }

    public function getDireccion(): DireccionEnvio
    {
        return $this->direccion;
    }

    public function getMetodoPago(): string
    {
        return $this->metodoPago;
    }

    public function getMetodoPagoTexto(): string
    {
        return (string) array_search($this->metodoPago, self::METODOS_PAGO, true);
    }

    public function getNotas(): ?string
    {
        return $this->notas;
    }

    public function getSubtotalCentimos(): int
    {
        return $this->subtotalCentimos;
    }

    public function getEnvioCentimos(): int
    {
        return $this->envioCentimos;
    }

    public function getTotalCentimos(): int
    {
        return $this->totalCentimos;
    }

    /**
     * Desglose de IVA de los productos para la factura simplificada: [tipo => [base, cuota]].
     *
     * @return array<int, array{base: int, cuota: int}>
     */
    public function getDesgloseIva(): array
    {
        $desglose = [];
        foreach ($this->lineas as $linea) {
            $tipo = $linea->getIva();
            $desglose[$tipo] ??= ['base' => 0, 'cuota' => 0];
            $desglose[$tipo]['cuota'] += $linea->getCuotaIvaCentimos();
            $desglose[$tipo]['base'] += $linea->getTotalCentimos() - $linea->getCuotaIvaCentimos();
        }
        ksort($desglose);

        return $desglose;
    }

    public function getCreadoEn(): \DateTimeImmutable
    {
        return $this->creadoEn;
    }

    public function getConfirmadoEn(): ?\DateTimeImmutable
    {
        return $this->confirmadoEn;
    }

    public function getEnviadoEn(): ?\DateTimeImmutable
    {
        return $this->enviadoEn;
    }

    public function getEntregadoEn(): ?\DateTimeImmutable
    {
        return $this->entregadoEn;
    }

    public function getCanceladoEn(): ?\DateTimeImmutable
    {
        return $this->canceladoEn;
    }
}
