<?php

namespace Everest\Api;

/**
 * Everest API Client
 *
 * Simple HTTP client for interacting with the Everest Logistics API.
 * Handles authentication, requests, and provides easy access to all API endpoints.
 */
class EverestApi
{
    private $baseUrl;
    private $clientId;
    private $clientSecret;
    private $token;
    private $debug;
    private $verifySSL;

    /**
     * Create a new Everest API client instance
     *
     * @param string $baseUrl API base URL (e.g., https://platform.everst.io/api)
     * @param string $clientId OAuth client ID for authentication
     * @param string $clientSecret OAuth client secret for authentication
     * @param bool $debug Enable debug mode to output request/response details
     */
    public function __construct(string $baseUrl, string $clientId, string $clientSecret, bool $debug = false)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->debug = $debug;
        $this->verifySSL = true;
    }

    /**
     * Enable or disable SSL certificate verification
     *
     * @param bool $verify Whether to verify SSL certificates
     * @return self Returns instance for method chaining
     */
    public function setVerifySSL(bool $verify): self
    {
        $this->verifySSL = $verify;
        return $this;
    }

    /**
     * Authenticate with the API and store the access token
     *
     * Uses client credentials to obtain a bearer token that will be
     * automatically included in subsequent requests.
     *
     * @return EverestApiResponse Response containing authentication result and token
     */
    public function auth(): EverestApiResponse
    {
        $response = $this->post('auth', [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ]);

        if ($response->isSuccess() && isset($response->getData()->token)) {
            $this->token = $response->getData()->token;
        }

        return $response;
    }

    /**
     * Get the current authentication token
     *
     * @return string|null Current bearer token or null if not authenticated
     */
    public function getToken(): ?string
    {
        return $this->token;
    }

    /**
     * Manually set the authentication token
     *
     * Useful when reusing a previously obtained token without re-authenticating.
     *
     * @param string $token Bearer token to use for authentication
     * @return self Returns instance for method chaining
     */
    public function setToken(string $token): self
    {
        $this->token = $token;
        return $this;
    }

    /**
     * Send a GET request to the API
     *
     * @param string $endpoint API endpoint path (e.g., /missions/get)
     * @param array $params Query parameters or request body
     * @return EverestApiResponse Response object containing status and data
     */
    public function get(string $endpoint, array $params = []): EverestApiResponse
    {
        return $this->request('GET', $endpoint, $params);
    }

    /**
     * Send a POST request to the API
     *
     * @param string $endpoint API endpoint path (e.g., /missions/create)
     * @param array $params Request parameters to send in the body
     * @return EverestApiResponse Response object containing status and data
     */
    public function post(string $endpoint, array $params = []): EverestApiResponse
    {
        return $this->request('POST', $endpoint, $params);
    }

    /**
     * Send a PUT request to the API
     *
     * @param string $endpoint API endpoint path (e.g., /missions/update)
     * @param array $params Request parameters to send in the body
     * @return EverestApiResponse Response object containing status and data
     */
    public function put(string $endpoint, array $params = []): EverestApiResponse
    {
        return $this->request('PUT', $endpoint, $params);
    }

    /**
     * Send a DELETE request to the API
     *
     * @param string $endpoint API endpoint path (e.g., /missions/delete)
     * @param array $params Request parameters to send in the body
     * @return EverestApiResponse Response object containing status and data
     */
    public function delete(string $endpoint, array $params = []): EverestApiResponse
    {
        return $this->request('DELETE', $endpoint, $params);
    }

    /**
     * Execute an HTTP request to the API
     *
     * @param string $method HTTP method (GET, POST, PUT, DELETE)
     * @param string $endpoint API endpoint path
     * @param array $params Request parameters
     * @return EverestApiResponse Response object
     * @throws EverestApiException If cURL request fails
     */
    private function request(string $method, string $endpoint, array $params = []): EverestApiResponse
    {
        $endpoint = ltrim($endpoint, '/');
        $url = $this->baseUrl . '/' . $endpoint;

        $requestBody = empty($params) ? '' : json_encode($params);
        $requestHeaders = [
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Length: ' . mb_strlen($requestBody),
        ];

        if (!empty($this->token)) {
            $requestHeaders[] = 'Authorization: Bearer ' . $this->token;
        }

        if ($this->debug) {
            $this->debugOutput('Request', [
                'Method' => $method,
                'URL' => $url,
                'Headers' => $requestHeaders,
                'Body' => $params,
            ]);
        }

        $responseHeaders = [];
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $requestHeaders);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $this->verifySSL ? 2 : 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->verifySSL ? 1 : 0);

        if (!empty($requestBody)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
        }

        curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($curl, $header) use (&$responseHeaders) {
            $len = strlen($header);
            $header = explode(':', $header, 2);

            if (count($header) < 2) {
                return $len;
            }

            $name = strtolower(trim($header[0]));
            if (!array_key_exists($name, $responseHeaders)) {
                $responseHeaders[$name] = [trim($header[1])];
            } else {
                $responseHeaders[$name][] = trim($header[1]);
            }

            return $len;
        });

        $responseBody = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        curl_close($ch);

        if ($curlError) {
            throw new EverestApiException('cURL error: ' . $curlError);
        }

        $response = new EverestApiResponse($responseBody, $statusCode, $responseHeaders);

        if ($this->debug) {
            $this->debugOutput('Response', [
                'Status Code' => $statusCode,
                'Headers' => $responseHeaders,
                'Body' => $response->getData(),
            ]);
        }

        return $response;
    }

    /**
     * Output debug information to console
     *
     * @param string $title Section title (Request/Response)
     * @param array $data Data to display
     */
    private function debugOutput(string $title, array $data): void
    {
        echo "\n" . str_repeat('=', 60) . "\n";
        echo strtoupper($title) . "\n";
        echo str_repeat('=', 60) . "\n";

        foreach ($data as $key => $value) {
            echo "\n{$key}:\n";
            echo is_array($value) || is_object($value)
                ? print_r($value, true)
                : $value;
            echo "\n";
        }

        echo str_repeat('=', 60) . "\n\n";
    }
}
