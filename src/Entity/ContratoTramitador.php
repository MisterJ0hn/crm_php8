<?php

namespace App\Entity;

use App\Repository\ContratoTramitadorRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ContratoTramitadorRepository::class)]
class ContratoTramitador
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    #[ORM\JoinColumn(nullable: false)]
    #[ORM\ManyToOne(targetEntity: Usuario::class)]
    private $tramitadores;

    #[ORM\JoinColumn(nullable: false)]
    #[ORM\ManyToOne(targetEntity: Contrato::class, inversedBy: 'contratoTramitadores')]
    private $contrato;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTramitadores(): ?Usuario
    {
        return $this->tramitadores;
    }

    public function setTramitadores(?Usuario $tramitadores): self
    {
        $this->tramitadores = $tramitadores;

        return $this;
    }

    public function getContrato(): ?Contrato
    {
        return $this->contrato;
    }

    public function setContrato(?Contrato $contrato): self
    {
        $this->contrato = $contrato;

        return $this;
    }
}
