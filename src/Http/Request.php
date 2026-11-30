<?php

declare(strict_types=1);

namespace App\Http;

final class Request
{
    public ?array $user = null;
    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public array $body = [],
        public array $headers = [],
        public string $ip = '127.0.0.1',
    ) {
    }

    public static function capture(): self
    {
        $headers = array_change_key_case(getallheaders() ?: [], CASE_LOWER);
        $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $body = $_POST;
        if (str_starts_with($path, '/api/') && in_array($method, ['POST', 'PATCH', 'PUT'], true)) {
            if (!str_contains($headers['content-type'] ?? '', 'application/json')) {
                throw new HttpException(415, 'Send the request as application/json.');
            }
            $raw = file_get_contents('php://input');
            if (strlen($raw) > 65536) {
                throw new HttpException(413, 'Request body is too large.');
            }
            try {
                $object = json_decode($raw, false, 32, JSON_THROW_ON_ERROR);
                if (!($object instanceof \stdClass)) {
                    throw new \JsonException();
                }
                $body = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw new HttpException(400, 'Send a valid JSON object.');
            }
        }

        return new self(
            $method,
            rtrim($path, '/') ?: '/',
            $_GET,
            $body,
            $headers,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        );
    }
    public function isApi(): bool
    {
        return str_starts_with($this->path, '/api/');
    }
    public function wantsJson(): bool
    {
        return $this->isApi() || str_contains($this->headers['accept'] ?? '', 'application/json');
    }
    public function text(string $key, string $default = ''): string
    {
        return is_scalar($this->body[$key] ?? null) ? (string) $this->body[$key] : $default;
    }
    public function queryText(string $key, string $default = ''): string
    {
        return is_scalar($this->query[$key] ?? null) ? (string) $this->query[$key] : $default;
    }
    public function userId(): int
    {
        if (!$this->user) {
            throw new HttpException(401, 'Please sign in to continue.');
        }

        return (int) $this->user['id'];
    }
}
