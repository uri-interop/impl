<?php
declare(strict_types=1);

namespace UriInterop\Impl;

use UriInterop\Interface\UriThrowable;

/**
 * @property ReadonlyUriUtility $uriUtility
 */
class ReadonlyUriTest extends UriTestCase
{
    protected function setUp() : void
    {
        $this->uriUtility = new ReadonlyUriUtility();
    }

    public function testUtilityTypes() : void
    {
        $uri = $this->uriUtility->parseUri($this->stringable('HTTP://h/a/../b'));
        $normalized = $this->uriUtility->normalizeUri($uri);
        $resolved = $this->uriUtility->resolveUri($normalized, $uri);
        $this->assertSame('http://h/b', (string) $normalized);
        $this->assertSame('HTTP://h/b', (string) $resolved);
    }

    public function testCannotBeReconstructed() : void
    {
        $uri = $this->uriUtility->newUri(scheme: 'http', host: 'example.com');

        try {
            $uri->__construct(scheme: 'evil', host: 'evil.example');
            $this->fail('Expected Error');
        } catch (\Error $e) {
            $this->assertStringStartsWith(
                'Cannot modify readonly property',
                $e->getMessage(),
            );
        }

        $this->assertSame('http://example.com', (string) $uri);
    }

    public function testDynamicPropertiesNotAllowed() : void
    {
        $uri = $this->uriUtility->parseUri('http://h/p');
        $same = $this->uriUtility->parseUri('http://h/p');
        $name = 'extra';

        try {
            /** @phpstan-ignore property.notFound */
            $uri->{$name} = ['x'];
            $this->fail('Expected UriThrowable');
        } catch (UriThrowable $e) {
            $this->assertSame(
                'Cannot create dynamic property '
                    . ReadonlyUri::class
                    . '::$extra.',
                $e->getMessage(),
            );
        }

        try {
            $uri->{$name}[] = 'y';
            $this->fail('Expected UriThrowable');
        } catch (UriThrowable $e) {
            $this->assertSame(
                'Cannot read undefined property '
                    . ReadonlyUri::class
                    . '::$extra.',
                $e->getMessage(),
            );
        }

        $this->assertEquals($same, $uri);
        $this->assertArrayNotHasKey($name, get_object_vars($uri));
    }

    public function test() : void
    {
        $uri = $this->uriUtility
            ->newUri(
                scheme: 'https',
                username: 'boshag',
                password: 'bopass',
                host: 'example.net',
                port: 443,
                path: '/path/to/file',
                query: 'foo=bar&baz=dib',
                fragment: 'results',
            );

        $expect = 'https://boshag:bopass@example.net:443/path/to/file?foo=bar&baz=dib#results';
        $this->assertSame($expect, (string) $uri);

        $expect = ['foo' => 'bar', 'baz' => 'dib'];
        $this->assertSame($expect, $uri->queryParams);

        $expect = 'boshag:bopass';
        $this->assertSame($expect, $uri->userinfo);

        $expect = 'boshag:bopass@example.net:443';
        $this->assertSame($expect, $uri->authority);
    }
}
