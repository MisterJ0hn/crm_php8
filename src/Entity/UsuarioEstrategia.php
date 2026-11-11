<?php

namespace App\Entity;

use App\Repository\UsuarioEstrategiaRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Servicios (estrategias juridicas) que atiende cada tramitador.
 */
#[ORM\Table(name: 'usuario_estrategia')]
#[ORM\UniqueConstraint(name: 'uq_usuario_estrategia', columns: ['usuario_id', 'estrategia_juridica_id'])]
#[ORM\Entity(repositoryClass: UsuarioEstrategiaRepository::class)]
class UsuarioEstrategia
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    #[ORM\JoinColumn(nullable: false)]
    #[ORM\ManyToOne(targetEntity: Usuario::class)]
    private $usuario;

    #[ORM\JoinColumn(nullable: false)]
    #[ORM\ManyToOne(targetEntity: EstrategiaJuridica::class)]
    private $estrategiaJuridica;


    public function getId(): ?int
    {
        return $this->id;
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

    public function getEstrategiaJuridica(): ?EstrategiaJuridica
    {
        return $this->estrategiaJuridica;
    }

    public function setEstrategiaJuridica(?EstrategiaJuridica $estrategiaJuridica): self
    {
        $this->estrategiaJuridica = $estrategiaJuridica;

        return $this;
    }
}
