<?php

declare(strict_types=1);

namespace Tycho\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tycho\Http\LookupUrl;

final class LookupUrlTest extends TestCase
{
    private array $server;
    private array $get;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        $this->get = $_GET;
        $_GET = [];
        $_SERVER['SCRIPT_NAME'] = '/tycho/index.php';
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_GET = $this->get;
    }

    public function testBase(): void
    {
        self::assertSame('/tycho/', LookupUrl::base());
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        self::assertSame('/', LookupUrl::base());
    }

    /** @return iterable<string,array{string,string,bool}> [REQUEST_URI, query, ignored] */
    public static function paths(): iterable
    {
        yield 'home' => ['/tycho/', '', false];
        yield 'home without slash' => ['/tycho', '', false];
        yield 'index.php' => ['/tycho/index.php', '', false];
        yield 'domain' => ['/tycho/google.com/', 'google.com', false];
        yield 'domain, no trailing slash' => ['/tycho/google.com', 'google.com', false];
        yield 'full URL' => ['/tycho/https://example.com/some/page', 'https://example.com/some/page', false];
        yield 'URL with slashes merged by the server' => ['/tycho/https:/example.com/', 'https://example.com', false];
        yield 'percent-encoded' => ['/tycho/m%C3%BCnchen.de/', 'münchen.de', false];
        yield 'query string is not part of the domain' => ['/tycho/google.com/?utm=x', 'google.com', false];
        yield 'favicon' => ['/tycho/favicon.ico', 'favicon.ico', true];
        yield 'favicon at the site root' => ['/favicon.ico', 'favicon.ico', true];
        yield 'robots' => ['/tycho/robots.txt', 'robots.txt', true];
    }

    #[DataProvider('paths')]
    public function testRequested(string $uri, string $query, bool $ignored): void
    {
        $_SERVER['REQUEST_URI'] = $uri;
        $request = LookupUrl::requested('/tycho/');
        self::assertSame($query, $request['query']);
        self::assertSame($ignored, $request['ignored']);
        self::assertFalse($request['legacy']);
    }

    public function testLegacyQueryString(): void
    {
        $_SERVER['REQUEST_URI'] = '/tycho/?q=github.com';
        $_GET['q'] = ' github.com ';
        self::assertSame(['query' => 'github.com', 'legacy' => true, 'ignored' => false], LookupUrl::requested('/tycho/'));
    }

    public function testTo(): void
    {
        self::assertSame('/tycho/google.com/', LookupUrl::to('/tycho/', 'google.com'));
    }
}
