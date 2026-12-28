<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        $this->router->get('/', fn () => new Response('home'));
        $this->router->get(
            '/tiles/{z}/{x}/{y}.mvt',
            fn (Request $request, array $parameters) => new Response(implode(',', $parameters)),
        );
    }

    public function testMatchesAFixedPath(): void
    {
        self::assertSame('home', $this->router->dispatch(new Request('GET', '/'))->body);
    }

    public function testPassesValuesFromThePathToTheHandler(): void
    {
        $response = $this->router->dispatch(new Request('GET', '/tiles/14/8890/5525.mvt'));

        self::assertSame('14,8890,5525', $response->body);
    }

    #[DataProvider('unknownPaths')]
    public function testAnswers404ForAnUnknownPath(string $path): void
    {
        self::assertSame(404, $this->router->dispatch(new Request('GET', $path))->status);
    }

    /** @return array<string, array{string}> */
    public static function unknownPaths(): array
    {
        return [
            'no such route' => ['/nothing'],
            'missing value' => ['/tiles/14/8890'],
            'the dot is a literal dot' => ['/tiles/14/8890/5525xmvt'],
            'too many parts' => ['/tiles/14/8890/5525/1.mvt'],
        ];
    }

    public function testAnswers405ForOtherMethods(): void
    {
        self::assertSame(405, $this->router->dispatch(new Request('POST', '/'))->status);
    }
}
