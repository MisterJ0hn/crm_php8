<?php

namespace App\Service;

use App\Repository\ConfiguracionRepository;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Cliente de Virtualpos POS Cloud (Cloud to Cloud).
 * Auth: header X-Api-Key. Credenciales en Configuracion (id 1): c2cUrl, c2cApiKey, c2cWebhookSecret.
 */
class VirtualPosC2CClient
{
    private const VENTANA_FIRMA_SEG = 300;

    private ?Client $http = null;

    public function __construct(private readonly ConfiguracionRepository $configuracionRepository)
    {
    }

    public function configurado(): bool
    {
        $c = $this->configuracionRepository->find(1);

        return $c && trim((string) $c->getC2cUrl()) !== '' && trim((string) $c->getC2cApiKey()) !== '';
    }

    /**
     * Envía una venta al POS. 201 = creada, 200 = ya existía el externalPaymentId (idempotente).
     *
     * @return array<string,mixed> respuesta de Virtualpos (paymentRequestId, status, ...)
     */
    public function crearVenta(string $posSerial, string $externalPaymentId, int $monto, ?string $callbackUrl): array
    {
        $body = [
            'posSerial' => $posSerial,
            'operationType' => 'SALE',
            'externalPaymentId' => $externalPaymentId,
            'amount' => $monto,
            'tipAmount' => 0,
            'currency' => 'CLP',
        ];
        if ($callbackUrl) {
            $body['callbackUrl'] = $callbackUrl;
        }

        return $this->request('POST', 'api/v1/pos-operations', ['json' => $body]);
    }

    /** @return array<string,mixed> */
    public function consultar(string $paymentRequestId): array
    {
        return $this->request('GET', 'api/v1/pos-operations/' . rawurlencode($paymentRequestId));
    }

    /**
     * Contenido del webhook con el estado actual (incluye resultPayload con el detalle de la tarjeta).
     * Su eventId/createdAt se generan al consultar: no sirven para idempotencia.
     *
     * @return array<string,mixed>
     */
    public function consultarEvento(string $paymentRequestId): array
    {
        return $this->request('GET', 'api/v1/pos-operations/' . rawurlencode($paymentRequestId) . '/callback-event');
    }

    /**
     * Verifica la firma HMAC-SHA256 del webhook sobre el body crudo y que el timestamp esté dentro de 5 minutos.
     */
    public function verificarFirma(string $rawBody, ?string $firma, ?string $timestamp): bool
    {
        $secreto = (string) $this->configuracionRepository->find(1)?->getC2cWebhookSecret();
        if ($secreto === '' || !$firma || !$timestamp) {
            return false;
        }
        $esperada = 'sha256=' . hash_hmac('sha256', $rawBody, $secreto);
        if (!hash_equals($esperada, $firma)) {
            return false;
        }
        try {
            $ts = (new \DateTimeImmutable($timestamp))->getTimestamp();
        } catch (\Exception) {
            return false;
        }

        return abs(time() - $ts) <= self::VENTANA_FIRMA_SEG;
    }

    /** @return array<string,mixed> */
    private function request(string $metodo, string $ruta, array $opciones = []): array
    {
        $c = $this->configuracionRepository->find(1);
        $url = trim((string) $c?->getC2cUrl());
        $key = trim((string) $c?->getC2cApiKey());
        if ($url === '' || $key === '') {
            throw new \RuntimeException('Virtualpos Cloud to Cloud no está configurado (URL y API key en Configuración)');
        }
        $this->http ??= new Client(['timeout' => 15, 'connect_timeout' => 5, 'http_errors' => false]);

        try {
            $resp = $this->http->request($metodo, rtrim($url, '/') . '/' . $ruta, $opciones + [
                'headers' => ['X-Api-Key' => $key, 'Accept' => 'application/json'],
            ]);
        } catch (GuzzleException $e) {
            // Timeout/red: el cobro pudo haber llegado. Reintentar con el MISMO externalPaymentId (idempotente).
            throw new \RuntimeException('No se pudo contactar a Virtualpos: ' . $e->getMessage(), 0, $e);
        }

        $codigo = $resp->getStatusCode();
        $datos = json_decode((string) $resp->getBody(), true);
        $datos = is_array($datos) ? $datos : [];
        if ($codigo >= 200 && $codigo < 300) {
            return $datos;
        }

        throw new \RuntimeException(match (true) {
            $codigo === 401 => 'Virtualpos rechazó la API key (401)',
            $codigo === 403 => 'El POS no está habilitado para este comercio (403)',
            default => 'Virtualpos respondió con error ' . $codigo,
        });
    }
}
