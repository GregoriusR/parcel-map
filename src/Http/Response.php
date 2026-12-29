<?php

declare(strict_types=1);

namespace App\Http;

final readonly class Response
{
    /** @param string $cacheControl 'no-cache' makes the browser ask again each time */
    public function __construct(
        public string $body,
        public int $status = 200,
        public string $contentType = 'text/html; charset=utf-8',
        public string $cacheControl = 'no-cache',
    ) {
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self(
            json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $status,
            'application/json',
        );
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('Content-Type: ' . $this->contentType);
        header('Cache-Control: ' . $this->cacheControl);
        echo $this->body;
    }
}
