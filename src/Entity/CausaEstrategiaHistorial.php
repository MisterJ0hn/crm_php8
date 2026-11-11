<?php

namespace App\Entity;

use App\Repository\CausaEstrategiaHistorialRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CausaEstrategiaHistorialRepository::class)]
class CausaEstrategiaHistorial
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    #[ORM\JoinColumn(nullable: false)]
    #[ORM\ManyToOne(targetEntity: Causa::class)]
    private $causa;

    #[ORM\JoinColumn(nullable: false)]
    #[ORM\ManyToOne(targetEntity: ContratoAnexo::class)]
    private $anexo;

    #[ORM\ManyToOne(targetEntity: MateriaEstrategia::class)]
    private $materiaEstrategiaAnterior;

    #[ORM\ManyToOne(targetEntity: MateriaEstrategia::class)]
    private $materiaEstrategiaNueva;

    #[ORM\Column(type: 'datetime')]
    private $fechaRegistro;

    #[ORM\ManyToOne(targetEntity: Usuario::class)]
    private $usuario;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCausa(): ?Causa
    {
        return $this->causa;
    }

    public function setCausa(?Causa $causa): self
    {
        $this->causa = $causa;

        return $this;
    }

    public function getAnexo(): ?ContratoAnexo
    {
        return $this->anexo;
    }

    public function setAnexo(?ContratoAnexo $anexo): self
    {
        $this->anexo = $anexo;

        return $this;
    }

    public function getMateriaEstrategiaAnterior(): ?MateriaEstrategia
    {
        return $this->materiaEstrategiaAnterior;
    }

    public function setMateriaEstrategiaAnterior(?MateriaEstrategia $materiaEstrategiaAnterior): self
    {
        $this->materiaEstrategiaAnterior = $materiaEstrategiaAnterior;

        return $this;
    }

    public function getMateriaEstrategiaNueva(): ?MateriaEstrategia
    {
        return $this->materiaEstrategiaNueva;
    }

    public function setMateriaEstrategiaNueva(?MateriaEstrategia $materiaEstrategiaNueva): self
    {
        $this->materiaEstrategiaNueva = $materiaEstrategiaNueva;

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

    public function getUsuario(): ?Usuario
    {
        return $this->usuario;
    }

    public function setUsuario(?Usuario $usuario): self
    {
        $this->usuario = $usuario;

        return $this;
    }
}
