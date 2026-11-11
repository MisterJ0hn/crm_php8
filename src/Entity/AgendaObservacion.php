<?php

namespace App\Entity;

use App\Repository\AgendaObservacionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AgendaObservacionRepository::class)]
class AgendaObservacion
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    #[ORM\JoinColumn(nullable: false)]
    #[ORM\ManyToOne(targetEntity: Agenda::class, inversedBy: 'agendaObservacions')]
    private $agenda;

    #[ORM\JoinColumn(nullable: false)]
    #[ORM\ManyToOne(targetEntity: Usuario::class, inversedBy: 'agendaObservacions')]
    private $usuarioRegistro;

    #[ORM\ManyToOne(targetEntity: AgendaStatus::class, inversedBy: 'agendaObservacions')]
    private $status;

    #[ORM\Column(type: 'datetime')]
    private $fechaRegistro;

    #[ORM\Column(type: 'text')]
    private $observacion;

    #[ORM\ManyToOne(targetEntity: AgendaSubStatus::class, inversedBy: 'agendaObservacions')]
    private $subStatus;

    #[ORM\ManyToOne(targetEntity: Usuario::class)]
    private $abogadoDestino;
    
    #[ORM\Column(type: 'datetime')]
    private $fechaAsignado;
   

    #[ORM\Column(type: 'integer')]
    private $montoDeuda;

    #[ORM\Column(type: 'integer')]
    private $montoMensualDeuda;

    #[ORM\ManyToOne(targetEntity: Reunion::class, inversedBy: 'agendaHistorico')]
    private $reunion;
  #[ORM\Column(type: 'string', length: 255)]
    private $ciudad;

    #[ORM\Column(type: 'boolean')]
    private $desdePanelAbogado;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAgenda(): ?Agenda
    {
        return $this->agenda;
    }

    public function setAgenda(?Agenda $agenda): self
    {
        $this->agenda = $agenda;

        return $this;
    }

    public function getUsuarioRegistro(): ?Usuario
    {
        return $this->usuarioRegistro;
    }

    public function setUsuarioRegistro(?Usuario $usuarioRegistro): self
    {
        $this->usuarioRegistro = $usuarioRegistro;

        return $this;
    }

    public function getStatus(): ?AgendaStatus
    {
        return $this->status;
    }

    public function setStatus(?AgendaStatus $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getFechaRegistro(): ?\DateTimeInterface
    {
        return $this->fechaRegistro;
    }

    public function setFechaRegistro(\DateTimeInterface $fechaRegistro): self
    {
        $this->fechaRegistro = $fechaRegistro;

        return $this;
    }

    public function getObservacion(): ?string
    {
        return $this->observacion;
    }

    public function setObservacion(string $observacion): self
    {
        $this->observacion = $observacion;

        return $this;
    }

    public function getSubStatus(): ?AgendaSubStatus
    {
        return $this->subStatus;
    }

    public function setSubStatus(?AgendaSubStatus $subStatus): self
    {
        $this->subStatus = $subStatus;

        return $this;
    }

    public function getAbogadoDestino(): ?Usuario
    {
        return $this->abogadoDestino;
    }

    public function setAbogadoDestino(?Usuario $abogadoDestino): self
    {
        $this->abogadoDestino = $abogadoDestino;

        return $this;
    }
    public function getFechaAsignado(): ?\DateTimeInterface
    {
        return $this->fechaAsignado;
    }

    public function setFechaAsignado(\DateTimeInterface $fechaAsignado): self
    {
        $this->fechaAsignado = $fechaAsignado;

        return $this;
    }
  

    public function getMontoDeuda(): ?int
    {
        return $this->montoDeuda;
    }

    public function setMontoDeuda(int $montoDeuda): self
    {
        $this->montoDeuda = $montoDeuda;

        return $this;
    }

    public function getMontoMensualDeuda(): ?int
    {
        return $this->montoMensualDeuda;
    }

    public function setMontoMensualDeuda(int $montoMensualDeuda): self
    {
        $this->montoMensualDeuda = $montoMensualDeuda;

        return $this;
    }

    public function getReunion(): ?Reunion
    {
        return $this->reunion;
    }

    public function setReunion(?Reunion $reunion): self
    {
        $this->reunion = $reunion;

        return $this;
    }

    public function getCiudad(): ?string
    {
        return $this->ciudad;
    }

    public function setCiudad(string $ciudad): self
    {
        $this->ciudad = $ciudad;

        return $this;
    }

    public function getDesdePanelAbogado(): ?bool
    {
        return $this->desdePanelAbogado;
    }

    public function setDesdePanelAbogado(bool $desdePanelAbogado): self
    {
        $this->desdePanelAbogado = $desdePanelAbogado;

        return $this;
    }
   
}
