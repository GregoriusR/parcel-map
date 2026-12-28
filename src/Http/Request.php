<?php

declare(strict_types=1);

namespace App\Http;

final readonly class Request
{
    /** @param array<string, mixed> $query */
    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        // REQUEST_URI also holds the query string, which PHP has already parsed into $_GET.
        $path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];

        return new self($_SERVER['REQUEST_METHOD'], rawurldecode($path), $_GET);
    }
}
