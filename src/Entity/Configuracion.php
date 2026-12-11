<?php

namespace App\Entity;

use App\Repository\ConfiguracionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ConfiguracionRepository::class)]
class Configuracion
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    #[ORM\Column(type: 'integer')]
    private $diaFondoFijo;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $host;

    #[ORM\Column(type: 'text', nullable: true)]
    private $accessToken;

    #[ORM\Column(type: 'text', nullable: true)]
    private $verifyToken;

    #[ORM\Column(type: 'integer', nullable: true)]
    private $lotes;

    #[ORM\Column(type: 'integer', nullable: true)]
    private $valorMulta;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $tokuId;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $tokuSecret;

    #[ORM\Column(type: 'integer')]
    private $maxDiasComision;
    #[ORM\Column(type: 'integer')]
    private $deudaMinima;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $virtualPosUrl;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $virtualPosApiKey;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $virtualPosSecretKey;

    #[ORM\Column(type: 'string', length: 255)]
    private $virtualPosPlan;

    /** URL base de Virtualpos Cloud to Cloud (integración o producción). */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $c2cUrl;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $c2cApiKey;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $c2cWebhookSecret;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $OcultarBase64EnTrasa;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $claveEncriptacionDescargas;

    #[ORM\Column(type: 'integer', nullable: true)]
    private $diasMorisidadVip;

    #[ORM\Column(type: 'integer', nullable: true)]
    private $diasMorosidadPat;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private $morosidadPatIcono;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private $morosidadPatColor;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private $morosidadPatNombre;

    #[ORM\Column(type: 'integer', nullable: true)]
    private $morosidadTramitadorMax;

    #[ORM\Column(type: 'integer', nullable: true)]
    private $passwordHistorial;

    #[ORM\Column(type: 'integer', nullable: true)]
    private $passwordDiasExpiracion;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $pjudUrl;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $pjudUsuario;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $pjudPassword;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private $pjudAmbiente;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $crmApiKey;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $crmSecretKey;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $aderesoUrl;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $aderesoApiKey;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $soporteUrl;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $soporteApiKey;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $ftpHost;

    #[ORM\Column(type: 'integer', nullable: true)]
    private $ftpPuerto;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $ftpUsuario;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $ftpClave;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $ftpDirectorio;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $ftpSsl;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $ftpPasivo;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $ftpConsultorHost;

    #[ORM\Column(type: 'integer', nullable: true)]
    private $ftpConsultorPuerto;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $ftpConsultorUsuario;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $ftpConsultorClave;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $ftpConsultorDirectorio;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $ftpConsultorSsl;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $ftpConsultorPasivo;

    #[ORM\Column(type: 'time', nullable: true)]
    private $jornadaCerradorStart;

    #[ORM\Column(type: 'time', nullable: true)]
    private $jornadaCerradorEnd;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDiaFondoFijo(): ?int
    {
        return $this->diaFondoFijo;
    }

    public function setDiaFondoFijo(int $diaFondoFijo): self
    {
        $this->diaFondoFijo = $diaFondoFijo;

        return $this;
    }

    public function getHost(): ?string
    {
        return $this->host;
    }

    public function setHost(?string $host): self
    {
        $this->host = $host;

        return $this;
    }

    public function getAccessToken(): ?string
    {
        return $this->accessToken;
    }

    public function setAccessToken(?string $accessToken): self
    {
        $this->accessToken = $accessToken;

        return $this;
    }

    public function getVerifyToken(): ?string
    {
        return $this->verifyToken;
    }

    public function setVerifyToken(?string $verifyToken): self
    {
        $this->verifyToken = $verifyToken;

        return $this;
    }

    public function getLotes(): ?int
    {
        return $this->lotes;
    }

    public function setLotes(?int $lotes): self
    {
        $this->lotes = $lotes;

        return $this;
    }

    public function getValorMulta(): ?int
    {
        return $this->valorMulta;
    }

    public function setValorMulta(?int $valorMulta): self
    {
        $this->valorMulta = $valorMulta;

        return $this;
    }

    public function getTokuId(): ?string
    {
        return $this->tokuId;
    }

    public function setTokuId(?string $tokuId): self
    {
        $this->tokuId = $tokuId;

        return $this;
    }

    public function getTokuSecret(): ?string
    {
        return $this->tokuSecret;
    }

    public function setTokuSecret(?string $tokuSecret): self
    {
        $this->tokuSecret = $tokuSecret;

        return $this;
    }

    public function getMaxDiasComision(): ?int
    {
        return $this->maxDiasComision;
    }

    public function setMaxDiasComision(int $maxDiasComision): self
    {
        $this->maxDiasComision = $maxDiasComision;

        return $this;
    }
    public function getDeudaminima(): ?int
    {
        return $this->deudaMinima;
    }

    public function setDeudaMinima(int $deudaMinima): self
    {
        $this->deudaMinima = $deudaMinima;

        return $this;
    }

    public function getVirtualPosUrl(): ?string
    {
        return $this->virtualPosUrl;
    }

    public function setVirtualPosUrl(?string $virtualPosUrl): self
    {
        $this->virtualPosUrl = $virtualPosUrl;

        return $this;
    }

    public function getVirtualPosApiKey(): ?string
    {
        return $this->virtualPosApiKey;
    }

    public function setVirtualPosApiKey(?string $virtualPosApiKey): self
    {
        $this->virtualPosApiKey = $virtualPosApiKey;

        return $this;
    }

    public function getVirtualPosSecretKey(): ?string
    {
        return $this->virtualPosSecretKey;
    }

    public function setVirtualPosSecretKey(?string $virtualPosSecretKey): self
    {
        $this->virtualPosSecretKey = $virtualPosSecretKey;

        return $this;
    }

    public function getVirtualPosPlan(): ?string
    {
        return $this->virtualPosPlan;
    }

    public function setVirtualPosPlan(string $virtualPosPlan): self
    {
        $this->virtualPosPlan = $virtualPosPlan;

        return $this;
    }

    public function getC2cUrl(): ?string
    {
        return $this->c2cUrl;
    }

    public function setC2cUrl(?string $c2cUrl): self
    {
        $this->c2cUrl = $c2cUrl;

        return $this;
    }

    public function getC2cApiKey(): ?string
    {
        return $this->c2cApiKey;
    }

    public function setC2cApiKey(?string $c2cApiKey): self
    {
        $this->c2cApiKey = $c2cApiKey;

        return $this;
    }

    public function getC2cWebhookSecret(): ?string
    {
        return $this->c2cWebhookSecret;
    }

    public function setC2cWebhookSecret(?string $c2cWebhookSecret): self
    {
        $this->c2cWebhookSecret = $c2cWebhookSecret;

        return $this;
    }

    public function getOcultarBase64EnTrasa(): ?bool
    {
        return $this->OcultarBase64EnTrasa;
    }

    public function setOcultarBase64EnTrasa(?bool $OcultarBase64EnTrasa): self
    {
        $this->OcultarBase64EnTrasa = $OcultarBase64EnTrasa;

        return $this;
    }

    public function getClaveEncriptacionDescargas(): ?string
    {
        return $this->claveEncriptacionDescargas;
    }

    public function setClaveEncriptacionDescargas(?string $claveEncriptacionDescargas): self
    {
        $this->claveEncriptacionDescargas = $claveEncriptacionDescargas;

        return $this;
    }

    public function getDiasMorisidadVip(): ?int
    {
        return $this->diasMorisidadVip;
    }

    public function setDiasMorisidadVip(?int $diasMorisidadVip): self
    {
        $this->diasMorisidadVip = $diasMorisidadVip;

        return $this;
    }

    public function getDiasMorosidadPat(): ?int
    {
        return $this->diasMorosidadPat;
    }

    public function setDiasMorosidadPat(?int $diasMorosidadPat): self
    {
        $this->diasMorosidadPat = $diasMorosidadPat;

        return $this;
    }

    public function getMorosidadPatIcono(): ?string
    {
        return $this->morosidadPatIcono;
    }

    public function setMorosidadPatIcono(?string $morosidadPatIcono): self
    {
        $this->morosidadPatIcono = $morosidadPatIcono;

        return $this;
    }

    public function getMorosidadPatColor(): ?string
    {
        return $this->morosidadPatColor;
    }

    public function setMorosidadPatColor(?string $morosidadPatColor): self
    {
        $this->morosidadPatColor = $morosidadPatColor;

        return $this;
    }

    public function getMorosidadPatNombre(): ?string
    {
        return $this->morosidadPatNombre;
    }

    public function setMorosidadPatNombre(?string $morosidadPatNombre): self
    {
        $this->morosidadPatNombre = $morosidadPatNombre;

        return $this;
    }

    public function getMorosidadTramitadorMax(): ?int
    {
        return $this->morosidadTramitadorMax;
    }

    public function setMorosidadTramitadorMax(?int $morosidadTramitadorMax): self
    {
        $this->morosidadTramitadorMax = $morosidadTramitadorMax;

        return $this;
    }

    public function getPaswordHistorial(): ?int
    {
        return $this->passwordHistorial;
    }

    public function setPaswordHistorial(?int $passwordHistorial): self
    {
        $this->passwordHistorial = $passwordHistorial;

        return $this;
    }

    public function getPasswordDiasExpiracion(): ?int
    {
        return $this->passwordDiasExpiracion;
    }

    public function setPasswordDiasExpiracion(?int $passwordDiasExpiracion): self
    {
        $this->passwordDiasExpiracion = $passwordDiasExpiracion;

        return $this;
    }

    public function getPjudUrl(): ?string
    {
        return $this->pjudUrl;
    }

    public function setPjudUrl(?string $pjudUrl): self
    {
        $this->pjudUrl = $pjudUrl;

        return $this;
    }

    public function getPjudUsuario(): ?string
    {
        return $this->pjudUsuario;
    }

    public function setPjudUsuario(?string $pjudUsuario): self
    {
        $this->pjudUsuario = $pjudUsuario;

        return $this;
    }

    public function getPjudPassword(): ?string
    {
        return $this->pjudPassword;
    }

    public function setPjudPassword(?string $pjudPassword): self
    {
        $this->pjudPassword = $pjudPassword;

        return $this;
    }

    public function getPjudAmbiente(): ?string
    {
        return $this->pjudAmbiente;
    }

    public function setPjudAmbiente(?string $pjudAmbiente): self
    {
        $this->pjudAmbiente = $pjudAmbiente;

        return $this;
    }

    public function getCrmApiKey(): ?string
    {
        return $this->crmApiKey;
    }

    public function setCrmApiKey(?string $crmApiKey): self
    {
        $this->crmApiKey = $crmApiKey;

        return $this;
    }

    public function getCrmSecretKey(): ?string
    {
        return $this->crmSecretKey;
    }

    public function setCrmSecretKey(?string $crmSecretKey): self
    {
        $this->crmSecretKey = $crmSecretKey;

        return $this;
    }

    public function setAderesoUrl(?string $aderesoUrl): self
    {
        $this->aderesoUrl = $aderesoUrl;
        return $this;
    }
    public function getAderesoUrl(): ?string
    {
        return $this->aderesoUrl;
    }

    
    public function setAderesoApiKey(?string $aderesoApiKey): self
    {
        $this->aderesoApiKey = $aderesoApiKey;
        return $this;
    }
    public function getAderesoApiKey(): ?string
    {
        return $this->aderesoApiKey;
    }

    public function setSoporteUrl(?string $soporteUrl): self
    {
        $this->soporteUrl = $soporteUrl;
        return $this;
    }
    public function getSoporteUrl(): ?string
    {
        return $this->soporteUrl;
    }

    public function setSoporteApiKey(?string $soporteApiKey): self
    {
        $this->soporteApiKey = $soporteApiKey;
        return $this;
    }
    public function getSoporteApiKey(): ?string
    {
        return $this->soporteApiKey;
    }

    public function getFtpHost(): ?string
    {
        return $this->ftpHost;
    }
    public function setFtpHost(?string $ftpHost): self
    {
        $this->ftpHost = $ftpHost;
        return $this;
    }

    public function getFtpPuerto(): ?int
    {
        return $this->ftpPuerto;
    }
    public function setFtpPuerto(?int $ftpPuerto): self
    {
        $this->ftpPuerto = $ftpPuerto;
        return $this;
    }

    public function getFtpUsuario(): ?string
    {
        return $this->ftpUsuario;
    }
    public function setFtpUsuario(?string $ftpUsuario): self
    {
        $this->ftpUsuario = $ftpUsuario;
        return $this;
    }

    public function getFtpClave(): ?string
    {
        return $this->ftpClave;
    }
    public function setFtpClave(?string $ftpClave): self
    {
        $this->ftpClave = $ftpClave;
        return $this;
    }

    public function getFtpDirectorio(): ?string
    {
        return $this->ftpDirectorio;
    }
    public function setFtpDirectorio(?string $ftpDirectorio): self
    {
        $this->ftpDirectorio = $ftpDirectorio;
        return $this;
    }

    public function getFtpSsl(): ?bool
    {
        return $this->ftpSsl;
    }
    public function setFtpSsl(?bool $ftpSsl): self
    {
        $this->ftpSsl = $ftpSsl;
        return $this;
    }

    public function getFtpPasivo(): ?bool
    {
        return $this->ftpPasivo;
    }
    public function setFtpPasivo(?bool $ftpPasivo): self
    {
        $this->ftpPasivo = $ftpPasivo;
        return $this;
    }

    public function getFtpConsultorHost(): ?string
    {
        return $this->ftpConsultorHost;
    }
    public function setFtpConsultorHost(?string $ftpConsultorHost): self
    {
        $this->ftpConsultorHost = $ftpConsultorHost;
        return $this;
    }

    public function getFtpConsultorPuerto(): ?int
    {
        return $this->ftpConsultorPuerto;
    }
    public function setFtpConsultorPuerto(?int $ftpConsultorPuerto): self
    {
        $this->ftpConsultorPuerto = $ftpConsultorPuerto;
        return $this;
    }

    public function getFtpConsultorUsuario(): ?string
    {
        return $this->ftpConsultorUsuario;
    }
    public function setFtpConsultorUsuario(?string $ftpConsultorUsuario): self
    {
        $this->ftpConsultorUsuario = $ftpConsultorUsuario;
        return $this;
    }

    public function getFtpConsultorClave(): ?string
    {
        return $this->ftpConsultorClave;
    }
    public function setFtpConsultorClave(?string $ftpConsultorClave): self
    {
        $this->ftpConsultorClave = $ftpConsultorClave;
        return $this;
    }

    public function getFtpConsultorDirectorio(): ?string
    {
        return $this->ftpConsultorDirectorio;
    }
    public function setFtpConsultorDirectorio(?string $ftpConsultorDirectorio): self
    {
        $this->ftpConsultorDirectorio = $ftpConsultorDirectorio;
        return $this;
    }

    public function getFtpConsultorSsl(): ?bool
    {
        return $this->ftpConsultorSsl;
    }
    public function setFtpConsultorSsl(?bool $ftpConsultorSsl): self
    {
        $this->ftpConsultorSsl = $ftpConsultorSsl;
        return $this;
    }

    public function getFtpConsultorPasivo(): ?bool
    {
        return $this->ftpConsultorPasivo;
    }
    public function setFtpConsultorPasivo(?bool $ftpConsultorPasivo): self
    {
        $this->ftpConsultorPasivo = $ftpConsultorPasivo;
        return $this;
    }

    public function getJornadaCerradorStart(): ?\DateTimeInterface
    {
        return $this->jornadaCerradorStart;
    }

    public function setJornadaCerradorStart(?\DateTimeInterface $jornadaCerradorStart): self
    {
        $this->jornadaCerradorStart = $jornadaCerradorStart;

        return $this;
    }

    public function getJornadaCerradorEnd(): ?\DateTimeInterface
    {
        return $this->jornadaCerradorEnd;
    }

    public function setJornadaCerradorEnd(?\DateTimeInterface $jornadaCerradorEnd): self
    {
        $this->jornadaCerradorEnd = $jornadaCerradorEnd;

        return $this;
    }
}
