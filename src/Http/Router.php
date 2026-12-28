<?php

declare(strict_types=1);

namespace App\Http;

use Closure;

/**
 * Finds the handler for a URL. The application only reads data, so only GET routes exist.
 *
 * @phpstan-type Handler Closure(Request, array<string, string>): Response
 */
final class Router
{
    /** @var array<string, Handler> regular expression => handler */
    private array $routes = [];

    /**
     * @param string  $pattern for example /api/parcels/{id}
     * @param Handler $handler receives the request and the values found in the braces
     */
    public function get(string $pattern, Closure $handler): void
    {
        // /api/parcels/{id} becomes #^/api/parcels/(?<id>[^/]+)$#D
        $regex = preg_replace('/\\\\{(\w+)\\\\}/', '(?<$1>[^/]+)', preg_quote($pattern, '#'));

        $this->routes['#^' . $regex . '$#D'] = $handler;
    }

    public function dispatch(Request $request): Response
    {
        if ($request->method !== 'GET') {
            return Response::json(['error' => 'Only GET is supported'], 405);
        }

        foreach ($this->routes as $regex => $handler) {
            if (preg_match($regex, $request->path, $matches) === 1) {
                // preg_match returns each value twice, by name and by number. Keep the names.
                $parameters = array_filter($matches, is_string(...), ARRAY_FILTER_USE_KEY);

                return $handler($request, $parameters);
            }
        }

        return Response::json(['error' => 'Not found'], 404);
    }
}
