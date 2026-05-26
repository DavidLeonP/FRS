<?php

declare(strict_types=1);

namespace App\Http;

final class Response
{
    private $status;
    private $headers;
    private $body;

    public function __construct(int $status = 200, array $headers = [], string $body = '')
    {
        $this->status = $status;
        $this->headers = $headers;
        $this->body = $body;
    }

    public static function json(array $payload, int $status = 200, array $headers = []): self
    {
        return new self(
            $status,
            array_merge(['Content-Type' => 'application/json; charset=utf-8'], $headers),
            (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }

    public function send(): void
    {
        http_response_code($this->status);

        foreach ($this->headers as $name => $value) {
            header(sprintf('%s: %s', $name, $value));
        }

        echo $this->body;
    }
}
