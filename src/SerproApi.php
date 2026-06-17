<?php

/**
 * Cliente da API SERPRO para PGDAS-D (Simples Nacional)
 *
 * Autenticação: OAuth 2.0 Client Credentials
 * Documentação: https://apihub.serpro.gov.br
 *
 * Ambientes:
 *   trial    → https://apigateway.serpro.gov.br/pgdas-d-trial/1/
 *   producao → https://apigateway.serpro.gov.br/pgdas-d/1/
 *   sandbox  → https://api-sandbox.serpro.gov.br/pgdas-d/1/
 */
class SerproApi {

    private const TOKEN_URLS = [
        'trial'    => 'https://apigateway.serpro.gov.br/token',
        'producao' => 'https://apigateway.serpro.gov.br/token',
        'sandbox'  => 'https://api-sandbox.serpro.gov.br/token',
    ];

    private const BASE_URLS = [
        'trial'    => 'https://apigateway.serpro.gov.br/pgdas-d-trial/1',
        'producao' => 'https://apigateway.serpro.gov.br/pgdas-d/1',
        'sandbox'  => 'https://api-sandbox.serpro.gov.br/pgdas-d/1',
    ];

    private const AMBIENTES_VALIDOS = ['trial', 'producao', 'sandbox'];

    private string $consumerKey;
    private string $consumerSecret;
    private string $ambiente;

    /** @var string|null Token em cache para a requisição atual */
    private ?string $accessToken = null;

    public function __construct(string $consumerKey, string $consumerSecret, string $ambiente = 'trial') {
        $this->consumerKey    = $consumerKey;
        $this->consumerSecret = $consumerSecret;
        $this->ambiente       = in_array($ambiente, self::AMBIENTES_VALIDOS, true) ? $ambiente : 'trial';
    }

    // ── Autenticação OAuth2 ──────────────────────────────────────────────────

    /**
     * Obtém o Bearer token via client_credentials.
     * Faz cache na sessão PHP pelo tempo de expiração informado pela API.
     */
    public function autenticar(): string {
        $cacheKey = 'serpro_token_' . md5($this->consumerKey . $this->ambiente);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $cached = $_SESSION[$cacheKey] ?? null;
        if ($cached && $cached['expires_at'] > time() + 30) {
            return $this->accessToken = $cached['token'];
        }

        $ch = curl_init(self::TOKEN_URLS[$this->ambiente]);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => 'grant_type=client_credentials',
            CURLOPT_HTTPHEADER     => [
                'Authorization: Basic ' . base64_encode($this->consumerKey . ':' . $this->consumerSecret),
                'Content-Type: application/x-www-form-urlencoded',
            ],
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $body      = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        if ($curlError) {
            throw new RuntimeException("Erro cURL ao autenticar no SERPRO: $curlError");
        }

        $data = json_decode($body, true);

        if ($httpCode !== 200 || empty($data['access_token'])) {
            $erro = $data['error_description'] ?? $data['error'] ?? "HTTP $httpCode";
            throw new RuntimeException("Falha na autenticação SERPRO: $erro");
        }

        $expiresIn = (int)($data['expires_in'] ?? 3600);
        $_SESSION[$cacheKey] = [
            'token'      => $data['access_token'],
            'expires_at' => time() + $expiresIn,
        ];

        return $this->accessToken = $data['access_token'];
    }

    // ── Endpoints PGDAS-D ────────────────────────────────────────────────────

    /**
     * Consulta a situação de uma declaração PGDAS-D.
     *
     * @param  string $cnpj CNPJ (somente dígitos)
     * @param  string $pa   Período no formato YYYYMM (ex: 202301)
     * @return array  Resposta decodificada da API
     */
    public function consultarSituacao(string $cnpj, string $pa): array {
        $paSerpro = $this->paParaSerpro($pa);
        $cnpj     = preg_replace('/\D/', '', $cnpj);

        return $this->request('GET', "/situacao/{$cnpj}/{$paSerpro}");
    }

    /**
     * Transmite a declaração PGDAS-D ao SERPRO.
     *
     * @param  array $payload Dados formatados por ExportarPgdas::formatarParaSerpro()
     * @return array Resposta decodificada da API
     */
    public function transmitirDeclaracao(array $payload): array {
        return $this->request('POST', '/transmissao', $payload);
    }

    /**
     * Calcula o DAS (documento de arrecadação) para o período.
     *
     * @param  string $cnpj CNPJ (somente dígitos)
     * @param  string $pa   Período no formato YYYYMM
     * @return array  Resposta decodificada da API
     */
    public function calcularDas(string $cnpj, string $pa): array {
        $paSerpro = $this->paParaSerpro($pa);
        $cnpj     = preg_replace('/\D/', '', $cnpj);

        return $this->request('GET', "/calculo/{$cnpj}/{$paSerpro}");
    }

    // ── Privado ──────────────────────────────────────────────────────────────

    /**
     * Executa uma requisição HTTP autenticada contra a API PGDAS-D.
     */
    private function request(string $method, string $endpoint, ?array $body = null): array {
        $token = $this->accessToken ?? $this->autenticar();
        $url   = self::BASE_URLS[$this->ambiente] . $endpoint;

        $headers = [
            'Authorization: Bearer ' . $token,
            'Accept: application/json',
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        if ($method === 'POST') {
            $json      = json_encode($body, JSON_UNESCAPED_UNICODE);
            $headers[] = 'Content-Type: application/json';
            $headers[] = 'Content-Length: ' . strlen($json);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $responseBody = curl_exec($ch);
        $httpCode     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError    = curl_error($ch);

        if ($curlError) {
            throw new RuntimeException("Erro cURL ({$method} {$endpoint}): $curlError");
        }

        $data = json_decode($responseBody, true);

        if ($httpCode === 401) {
            $cacheKey = 'serpro_token_' . md5($this->consumerKey . $this->ambiente);
            unset($_SESSION[$cacheKey]);
            throw new RuntimeException('Token expirado. Tente novamente.');
        }

        if ($httpCode >= 400) {
            $msg = $data['mensagem'] ?? $data['message'] ?? $data['error'] ?? "HTTP $httpCode";
            throw new RuntimeException("Erro na API SERPRO ($httpCode): $msg");
        }

        return $data ?? [];
    }

    /**
     * Converte PA do formato do banco (YYYYMM) para o formato SERPRO (MMAAAA).
     * Ex: 202301 → 012023
     */
    private function paParaSerpro(string $pa): string {
        if (strlen($pa) !== 6) {
            throw new InvalidArgumentException("PA inválido: '$pa'. Esperado YYYYMM.");
        }
        return substr($pa, 4, 2) . substr($pa, 0, 4);
    }

    public function getAmbiente(): string {
        return $this->ambiente;
    }
}
