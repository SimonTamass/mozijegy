<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public function __construct(
        public readonly mixed $body,
        public readonly int $status = 200,
        public readonly array $headers = ['Content-Type' => 'application/json; charset=utf-8']
    ) {
    }

    public static function json(mixed $body, int $status = 200): self
    {
        return new self($body, $status);
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->secureHeaders() + $this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        if (($this->headers['Content-Type'] ?? '') === 'application/json; charset=utf-8') {
            echo json_encode($this->body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            return;
        }

        echo $this->body;
    }

    private function secureHeaders(): array
    {
        return [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];
    }
}
