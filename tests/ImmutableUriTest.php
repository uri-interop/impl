<?php
declare(strict_types=1);

namespace UriInterop\Impl;

use UriInterop\Interface\UriThrowable;
use UriInterop\Interface\UriTypeAliases;

/**
 * @phpstan-import-type query_params_array from UriTypeAliases
 *
 * @property ImmutableUriUtility $uriUtility
 */
class ImmutableUriTest extends UriTestCase
{
    protected function setUp() : void
    {
        $this->uriUtility = new ImmutableUriUtility();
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

        $uri = $uri->withScheme('http')
            ->withUsername(null)
            ->withPassword(null)
            ->withHost('example.net')
            ->withPort(null)
            ->withPath('/path/to/other')
            ->withQueryParams(['zim' => 'gir', 'irk' => ['gaz' => 'doom']])
            ->withFragment(null);

        $expect = 'http://example.net/path/to/other?zim=gir&irk%5Bgaz%5D=doom';
        $this->assertSame($expect, (string) $uri);

        $uri = $uri->withQuery('foo=bar&baz=dib');
        $expect = ['foo' => 'bar', 'baz' => 'dib'];
        $this->assertSame($expect, $uri->queryParams);
    }

    public function testMutableNotAllowed() : void
    {
        $uri = $this->uriUtility->newUri();
        $this->expectException(UriThrowable::class);

        $this->expectExceptionMessage(
            'Immutable values must be null, scalar, or array.',
        );

        /** @phpstan-ignore argument.type */
        $uri->withQueryParams([(object) []]);
    }

    public function testUtilityTypes() : void
    {
        $uri = $this->uriUtility->parseUri($this->stringable('HTTP://h/a/../b'));
        $normalized = $this->uriUtility->normalizeUri($uri)->withQuery('x=1');
        $this->assertSame('http://h/b?x=1', (string) $normalized);
    }

    public function testCannotBeReconstructed() : void
    {
        $uri = $this->uriUtility->newUri(scheme: 'http', host: 'example.com');
        $with = $uri->withPath('/foo');

        foreach ([$uri, $with] as $immutable) {
            $before = (string) $immutable;

            try {
                $immutable->__construct(scheme: 'evil', host: 'evil.example');
                $this->fail('Expected UriThrowable');
            } catch (UriThrowable $e) {
                $this->assertSame(
                    'Cannot re-initialize an immutable URI.',
                    $e->getMessage(),
                );
            }

            $this->assertSame($before, (string) $immutable);
        }
    }

    public function testQueryKeptUntilQueryParamsChange() : void
    {
        $uri = $this->uriUtility->newUri(query: 'a.b=1&flag');
        $this->assertSame('a.b=1&flag', $uri->query);
        $this->assertSame('a.b=1&flag', $uri->withPath('/p')->query);
        $this->assertSame('x=1&x=2', $uri->withQuery('x=1&x=2')->query);

        $uri = $uri->withQueryParams(['y' => '3']);
        $this->assertSame('y=3', $uri->query);
    }

    public function testQueryComposedWithAmpersand() : void
    {
        $separator = ini_get('arg_separator.output');
        ini_set('arg_separator.output', '&amp;');

        try {
            $uri = $this->uriUtility
                ->newUri()
                ->withQueryParams(['a' => '1', 'b' => '2']);

            $this->assertSame('a=1&b=2', $uri->query);
        } finally {
            ini_set('arg_separator.output', (string) $separator);
        }
    }

    public function testWithLongQuery() : void
    {
        $uri = $this->uriUtility->parseUri('http://h/?a=1');
        $query = $this->longQuery();
        $with = $this->withThrowingErrors(fn () => $uri->withQuery($query));
        $this->assertSame($query, $with->query);
        $this->assertCount(1000, (array) $with->queryParams);
        $this->assertSame('a=1', $uri->query);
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
                    . ImmutableUri::class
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
                    . ImmutableUri::class
                    . '::$extra.',
                $e->getMessage(),
            );
        }

        $this->assertEquals($same, $uri);
        $this->assertArrayNotHasKey($name, get_object_vars($uri));
    }
}
