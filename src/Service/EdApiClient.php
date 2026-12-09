<?php

namespace App\Service;

use App\Entity\Empresa;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Cliente de la API de Estado Diario / Lexflow (edapi).
 * Autentica con el header X-API-Key; X-Cliente-Guid es opcional (multi-cliente).
 */
class EdApiClient
{
    private Client $http;

    private string $apiKey = '';
    private string $clienteGuid = '';

    public function __construct(private readonly string $baseUrl)
    {
        $this->http = new Client(['base_uri' => rtrim($baseUrl, '/') . '/', 'timeout' => 30]);
    }

    /** Toma las credenciales configuradas en la Empresa. */
    public function paraEmpresa(?Empresa $empresa): self
    {
        $this->apiKey = trim((string) $empresa?->getEdapiKey());
        $this->clienteGuid = trim((string) $empresa?->getEdapiClienteGuid());
        return $this;
    }

    public function configurado(): bool
    {
        return $this->apiKey !== '';
    }

    /** @return array<string,mixed> */
    public function get(string $ruta, array $query = []): array
    {
        if (!$this->configurado()) {
            throw new \RuntimeException('La empresa no tiene API Key de Estado Diario (configúrela en Empresa)');
        }
        $headers = ['X-API-Key' => $this->apiKey, 'Accept' => 'application/json'];
        if ($this->clienteGuid !== '') {
            $headers['X-Cliente-Guid'] = $this->clienteGuid;
        }
        // Se omiten vacíos para no ensuciar la consulta. Excepción: `vigencia` vacía = todas las causas (si se omite,
        // edapi asume "vigentes").
        $query = array_filter($query, static fn($v, $k) => $k === 'vigencia' ? $v !== null : ($v !== null && $v !== '' && $v !== false), ARRAY_FILTER_USE_BOTH);
        try {
            $resp = $this->http->get('api/v1/' . ltrim($ruta, '/'), ['headers' => $headers, 'query' => $query]);
        } catch (GuzzleException $e) {
            throw new \RuntimeException('No se pudo consultar Estado Diario: ' . $e->getMessage(), 0, $e);
        }
        return json_decode((string) $resp->getBody(), true) ?? [];
    }

    public function post(string $ruta, array $json = []): array
    {
        if (!$this->configurado()) {
            throw new \RuntimeException('La empresa no tiene API Key de Estado Diario (configúrela en Empresa)');
        }
        $headers = ['X-API-Key' => $this->apiKey, 'Accept' => 'application/json'];
        if ($this->clienteGuid !== '') {
            $headers['X-Cliente-Guid'] = $this->clienteGuid;
        }
        try {
            // Guzzle serializa [] como lista JSON y la API exige un objeto: sin datos, no se envía body.
            $opciones = ['headers' => $headers] + ($json ? ['json' => $json] : []);
            $resp = $this->http->post('api/v1/' . ltrim($ruta, '/'), $opciones);
        } catch (GuzzleException $e) {
            throw new \RuntimeException('No se pudo actualizar en Estado Diario: ' . $e->getMessage(), 0, $e);
        }
        return json_decode((string) $resp->getBody(), true) ?? [];
    }

    /**
     * Crea una causa en Lexflow (POST api/v1/causas).
     *
     * @param array<string,string> $payload materia, rol, tribunal, tipo_causa, ruc, fecha_ingreso, caratulado, estado_causa, institucion
     * @return array{estado:'creada'|'duplicada'|'error',mensaje:string}
     */
    public function crearCausa(array $payload): array
    {
        if (!$this->configurado()) {
            return ['estado' => 'error', 'mensaje' => 'La empresa no tiene API Key de Estado Diario'];
        }
        $headers = ['X-API-Key' => $this->apiKey, 'Accept' => 'application/json'];
        if ($this->clienteGuid !== '') {
            $headers['X-Cliente-Guid'] = $this->clienteGuid;
        }
        /*try {
            $resp = $this->http->post('api/v1/causas', ['headers' => $headers, 'json' => $payload, 'http_errors' => false, 'timeout' => 10]);
            //$resp=[];
        } catch (GuzzleException $e) {
            return ['estado' => 'error', 'mensaje' => 'No se pudo conectar con Lexflow: ' . mb_substr($e->getMessage(), 0, 160)];
        }
        $codigo = $resp->getStatusCode();
        if ($codigo >= 200 && $codigo < 300) {
            return ['estado' => 'creada', 'mensaje' => ''];
        }
        if ($codigo === 409) {
            return ['estado' => 'duplicada', 'mensaje' => 'La causa ya existe en Lexflow'];
        }
        $cuerpo = json_decode((string) $resp->getBody(), true);
        $detalle = is_array($cuerpo) ? ($cuerpo['detail'] ?? $cuerpo['mensaje'] ?? $cuerpo['message'] ?? null) : null;

        return ['estado' => 'error', 'mensaje' => match (true) {
            $codigo === 401 => 'Lexflow rechazó la API Key (inválida, revocada, vencida o IP no permitida)',
            $codigo === 403 => 'La API Key de Lexflow no tiene permiso para crear causas',
            is_string($detalle) && $detalle !== '' => 'Lexflow respondió ' . $codigo . ': ' . mb_substr($detalle, 0, 200),
            is_array($detalle) => 'Lexflow respondió ' . $codigo . ': ' . mb_substr((string) json_encode($detalle, JSON_UNESCAPED_UNICODE), 0, 200),
            default => 'Lexflow respondió con error ' . $codigo,
        }];*/

        return ['estado' => 'error', 'mensaje' => 'No tiene permitido crear causas'];
    }
}
