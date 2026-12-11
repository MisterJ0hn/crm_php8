<?php

namespace App\Entity;

use App\Repository\PosDispositivoRepository;
use Doctrine\ORM\Mapping as ORM;

/** Terminal POS físico habilitado en Virtualpos Cloud to Cloud. */
#[ORM\Entity(repositoryClass: PosDispositivoRepository::class)]
class PosDispositivo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    #[ORM\Column(type: 'string', length: 255)]
    private $nombre;

    #[ORM\Column(type: 'string', length: 100)]
    private $serial;

    #[ORM\ManyToOne(targetEntity: Empresa::class)]
    private $empresa;

    #[ORM\Column(type: 'boolean')]
    private $estado = true;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNombre(): ?string
    {
        return $this->nombre;
    }

    public function setNombre(string $nombre): self
    {
        $this->nombre = $nombre;

        return $this;
    }

    public function getSerial(): ?string
    {
        return $this->serial;
    }

    public function setSerial(string $serial): self
    {
        $this->serial = $serial;

        return $this;
    }

    public function getEmpresa(): ?Empresa
    {
        return $this->empresa;
    }

    public function setEmpresa(?Empresa $empresa): self
    {
        $this->empresa = $empresa;

        return $this;
    }

    public function getEstado(): bool
    {
        return (bool) $this->estado;
    }

    public function setEstado(bool $estado): self
    {
        $this->estado = $estado;

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->nombre;
    }
}
