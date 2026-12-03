<?php
declare(strict_types=1);

namespace UriInterop\Impl;

/**
 * @property MutableUriUtility $uriUtility
 */
class MutableUriTest extends UriTestCase
{
    protected function setUp() : void
    {
        $this->uriUtility = new MutableUriUtility();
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

        $uri->scheme = 'http';
        $uri->password = null;
        $uri->host = 'example.net';
        $uri->port = null;
        $uri->path .= '.ext';
        $uri->queryParams = ['zim' => 'gir'];
        $uri->queryParams['irk'] = 'doom';

        $expect = 'http://boshag@example.net/path/to/file.ext?zim=gir&irk=doom#results';
        $this->assertSame($expect, (string) $uri);

        $expect = '/path/to/file.ext';
        $this->assertSame($expect, $uri->path);

        $expect = ['zim' => 'gir', 'irk' => 'doom'];
        $this->assertSame($expect, $uri->queryParams);

        $expect = 'boshag';
        $this->assertSame($expect, $uri->userinfo);

        $expect = 'boshag@example.net';
        $this->assertSame($expect, $uri->authority);

        $uri->username = null;
        $uri->password = null;
        $uri->path = '/';
        $uri->query = null;
        $uri->fragment = null;
        $expect = 'http://example.net/';
        $this->assertSame($expect, (string) $uri);
    }

    public function testUtilityTypes() : void
    {
        $uri = $this->uriUtility->parseUri($this->stringable('HTTP://h/a/../b'));
        $normalized = $this->uriUtility->normalizeUri($uri);
        $normalized->query = 'x=1';
        $this->assertSame('http://h/b?x=1', (string) $normalized);
    }

    public function testQueryKeptUntilQueryParamsChange() : void
    {
        $uri = $this->uriUtility->newUri();
        $uri->query = 'a.b=1&flag';
        $this->assertSame('a.b=1&flag', $uri->query);
        $this->assertSame(['a_b' => '1', 'flag' => ''], $uri->queryParams);

        $uri->queryParams['c'] = '2';
        $this->assertSame('a_b=1&flag=&c=2', $uri->query);

        $uri->queryParams = null;
        $this->assertNull($uri->query);

        $uri->query = 'x=1&x=2';
        $this->assertSame(['x' => '2'], $uri->queryParams);
        $this->assertSame('x=1&x=2', $uri->query);

        $uri->queryParams = ['y' => '3'];
        $this->assertSame('y=3', $uri->query);
    }

    public function testQueryComposedWithAmpersand() : void
    {
        $separator = ini_get('arg_separator.output');
        ini_set('arg_separator.output', '&amp;');

        try {
            $uri = $this->uriUtility->newUri();
            $uri->queryParams = ['a' => '1', 'b' => '2'];
            $this->assertSame('a=1&b=2', $uri->query);
        } finally {
            ini_set('arg_separator.output', (string) $separator);
        }
    }

    public function testSetLongQuery() : void
    {
        $uri = $this->uriUtility->parseUri('http://h/?a=1');
        $query = $this->longQuery();
        $this->withThrowingErrors(fn () => $uri->query = $query);
        $this->assertSame($query, $uri->query);
        $this->assertCount(1000, (array) $uri->queryParams);
    }
}
