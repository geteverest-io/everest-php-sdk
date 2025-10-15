<?php

namespace Everest\Api;

/**
 * Everest API Response
 *
 * Wraps HTTP response data from API requests and provides
 * convenient methods for accessing response data, headers, and status.
 */
class EverestApiResponse
{
    private $data;
    private $statusCode;
    private $headers;
    private $rawBody;

    /**
     * Create a new API response instance
     *
     * @param string $responseBody Raw HTTP response body
     * @param int $statusCode HTTP status code
     * @param array $headers Response headers as associative array
     */
    public function __construct(string $responseBody, int $statusCode, array $headers)
    {
        $this->rawBody = $responseBody;
        $this->statusCode = $statusCode;
        $this->headers = $headers;
        $this->data = json_decode($responseBody);
    }

    /**
     * Get parsed JSON response data as object
     *
     * @return object|null Decoded JSON object or null if decoding failed
     */
    public function getData(): ?object
    {
        return $this->data;
    }

    /**
     * Get raw response body string
     *
     * @return string Raw HTTP response body
     */
    public function getRawBody(): string
    {
        return $this->rawBody;
    }

    /**
     * Get HTTP status code
     *
     * @return int HTTP status code (e.g., 200, 404, 500)
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Get all response headers
     *
     * @return array Associative array of headers
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Get specific response header by name
     *
     * @param string $name Header name (case-insensitive)
     * @return array|null Array of header values or null if not found
     */
    public function getHeader(string $name): ?array
    {
        $name = strtolower($name);
        return $this->headers[$name] ?? null;
    }

    /**
     * Check if the request was successful (2xx status code)
     *
     * @return bool True if status code is between 200-299
     */
    public function isSuccess(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    /**
     * Check if the request failed (non-2xx status code)
     *
     * @return bool True if status code is not in 200-299 range
     */
    public function isError(): bool
    {
        return !$this->isSuccess();
    }

    /**
     * Check if response contains an error
     *
     * Checks both HTTP status code and presence of error field in response data.
     *
     * @return bool True if error exists in response or status indicates failure
     */
    public function hasError(): bool
    {
        return isset($this->data->error) || $this->isError();
    }

    /**
     * Get error message from response
     *
     * Attempts to extract error message from response data.
     * Checks 'error' and 'message' fields in response object.
     *
     * @return string|null Error message or null if no error found
     */
    public function getErrorMessage(): ?string
    {
        if (isset($this->data->error)) {
            return is_string($this->data->error) ? $this->data->error : json_encode($this->data->error);
        }

        if (isset($this->data->message)) {
            return $this->data->message;
        }

        return null;
    }

    /**
     * Convert response to array format
     *
     * @return array Array containing data, status_code, and headers
     */
    public function toArray(): array
    {
        return [
            'data' => $this->data,
            'status_code' => $this->statusCode,
            'headers' => $this->headers,
        ];
    }
}
