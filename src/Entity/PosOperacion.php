<?php

namespace App\Entity;

use App\Repository\PosOperacionRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Cobro enviado a un POS (Virtualpos Cloud to Cloud). Es la fuente de verdad del cobro:
 * el Pago solo se crea cuando la operación llega a APPROVED.
 */
#[ORM\Entity(repositoryClass: PosOperacionRepository::class)]
#[ORM\Index(columns: ['status'], name: 'idx_pos_operacion_status')]
class PosOperacion
{
    public const FINALES = ['APPROVED', 'REJECTED', 'REVERSED', 'FAILED', 'EXPIRED', 'CANCELLED'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    #[ORM\ManyToOne(targetEntity: Contrato::class)]
    #[ORM\JoinColumn(nullable: false)]
    private $contrato;

    #[ORM\ManyToOne(targetEntity: Usuario::class)]
    #[ORM\JoinColumn(nullable: false)]
    private $usuario;

    #[ORM\ManyToOne(targetEntity: PosDispositivo::class)]
    #[ORM\JoinColumn(nullable: false)]
    private $posDispositivo;

    #[ORM\ManyToOne(targetEntity: PagoTipo::class)]
    #[ORM\JoinColumn(nullable: false)]
    private $pagoTipo;

    #[ORM\Column(type: 'integer')]
    private $monto;

    #[ORM\Column(type: 'datetime')]
    private $fechaPago;

    #[ORM\Column(type: 'string', length: 100, unique: true)]
    private $externalPaymentId;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private $paymentRequestId;

    #[ORM\Column(type: 'string', length: 20)]
    private $status = 'CREATED';

    #[ORM\Column(type: 'json', nullable: true)]
    private $resultPayload;

    #[ORM\Column(type: 'json', nullable: true)]
    private $errorPayload;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private $ultimoEventId;

    #[ORM\OneToOne(targetEntity: Pago::class)]
    private $pago;

    #[ORM\Column(type: 'datetime')]
    private $createdAt;

    #[ORM\Column(type: 'datetime')]
    private $updatedAt;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    public function esFinal(): bool
    {
        return in_array($this->status, self::FINALES, true);
    }

    public function getId(): ?int { return $this->id; }

    public function getContrato(): ?Contrato { return $this->contrato; }
    public function setContrato(Contrato $c): self { $this->contrato = $c; return $this; }

    public function getUsuario(): ?Usuario { return $this->usuario; }
    public function setUsuario(Usuario $u): self { $this->usuario = $u; return $this; }

    public function getPosDispositivo(): ?PosDispositivo { return $this->posDispositivo; }
    public function setPosDispositivo(PosDispositivo $p): self { $this->posDispositivo = $p; return $this; }

    public function getPagoTipo(): ?PagoTipo { return $this->pagoTipo; }
    public function setPagoTipo(PagoTipo $t): self { $this->pagoTipo = $t; return $this; }

    public function getMonto(): ?int { return $this->monto; }
    public function setMonto(int $m): self { $this->monto = $m; return $this; }

    public function getFechaPago(): ?\DateTimeInterface { return $this->fechaPago; }
    public function setFechaPago(\DateTimeInterface $f): self { $this->fechaPago = $f; return $this; }

    public function getExternalPaymentId(): ?string { return $this->externalPaymentId; }
    public function setExternalPaymentId(string $id): self { $this->externalPaymentId = $id; return $this; }

    public function getPaymentRequestId(): ?string { return $this->paymentRequestId; }
    public function setPaymentRequestId(?string $id): self { $this->paymentRequestId = $id; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $s): self { $this->status = $s; $this->updatedAt = new \DateTime(); return $this; }

    public function getResultPayload(): ?array { return $this->resultPayload; }
    public function setResultPayload(?array $p): self { $this->resultPayload = $p; return $this; }

    public function getErrorPayload(): ?array { return $this->errorPayload; }
    public function setErrorPayload(?array $p): self { $this->errorPayload = $p; return $this; }

    public function getUltimoEventId(): ?string { return $this->ultimoEventId; }
    public function setUltimoEventId(?string $id): self { $this->ultimoEventId = $id; return $this; }

    public function getPago(): ?Pago { return $this->pago; }
    public function setPago(?Pago $p): self { $this->pago = $p; return $this; }

    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeInterface { return $this->updatedAt; }
}
