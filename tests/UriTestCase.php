<?php
declare(strict_types=1);

namespace UriInterop\Impl;

use ErrorException;
use PHPUnit\Framework\Attributes\DataProvider;
use Stringable;
use UriInterop\Interface\UriThrowable;

abstract class UriTestCase extends \PHPUnit\Framework\TestCase
{
    /**
     * @return array<int, array{string}>
     */
    public static function provideParseUri() : array
    {
        $userinfos = ['', 'boshag@', 'boshag:bopass@'];

        $hosts = ['example.com', 'example.com:8080'];

        $paths = ['', '/', '/foo', '/foo/'];

        $queries = ['', '?', '?bar=baz'];

        $fragments = ['', '#', '#dib'];

        $expects = [];

        foreach ($userinfos as $userinfo) {
            foreach ($hosts as $host) {
                foreach ($paths as $path) {
                    foreach ($queries as $query) {
                        foreach ($fragments as $fragment) {
                            $expects[] = [
                                "http://{$userinfo}{$host}{$path}{$query}{$fragment}",
                            ];
                        }
                    }
                }
            }
        }

        $expects[] = ['foo@example.com'];
        $expects[] = ['mailto:foo@example.com'];
        $expects[] = ['file://path/to/file.ext'];
        $expects[] = ['file:///path/to/file.ext'];
        $expects[] = ['ftp://ftp.is.co.za/rfc/rfc1808.txt'];
        $expects[] = ['ldap://[2001:db8::7]/c=GB?objectClass=foo'];
        $expects[] = ['news:comp.infosystems.www.servers.unix'];
        $expects[] = ['tel:+1-816-555-1212'];
        $expects[] = ['telnet://192.0.2.16:80/'];
        $expects[] = ['urn:oasis:names:specification:docbook:dtd:xml:4.1.2'];

        return $expects;
    }

    /**
     * @return array<array{string, string}>
     */
    public static function provideResolveUri() : array
    {
        return [
            // normal examples
            ['g:h', 'g:h'],
            ['g', 'http://a/b/c/g'],
            ['./g', 'http://a/b/c/g'],
            ['g/', 'http://a/b/c/g/'],
            ['/g', 'http://a/g'],
            ['//g', 'http://g'],
            ['?y', 'http://a/b/c/d;p?y'],
            ['g?y', 'http://a/b/c/g?y'],
            ['#s', 'http://a/b/c/d;p?q#s'],
            ['g#s', 'http://a/b/c/g#s'],
            ['g?y#s', 'http://a/b/c/g?y#s'],
            [';x', 'http://a/b/c/;x'],
            ['g;x', 'http://a/b/c/g;x'],
            ['g;x?y#s', 'http://a/b/c/g;x?y#s'],
            ['', 'http://a/b/c/d;p?q'],
            ['.', 'http://a/b/c/'],
            ['./', 'http://a/b/c/'],
            ['..', 'http://a/b/'],
            ['../', 'http://a/b/'],
            ['../g', 'http://a/b/g'],
            ['../..', 'http://a/'],
            ['../../', 'http://a/'],
            ['../../g', 'http://a/g'],

            // abnormal examples
            ['../../../g', 'http://a/g'],
            ['../../../../g', 'http://a/g'],
            ['/./g', 'http://a/g'],
            ['/../g', 'http://a/g'],
            ['g.', 'http://a/b/c/g.'],
            ['.g', 'http://a/b/c/.g'],
            ['g..', 'http://a/b/c/g..'],
            ['..g', 'http://a/b/c/..g'],
            ['./../g', 'http://a/b/g'],
            ['./g/.', 'http://a/b/c/g/'],
            ['g/./h', 'http://a/b/c/g/h'],
            ['g/../h', 'http://a/b/c/h'],
            ['g;x=1/./y', 'http://a/b/c/g;x=1/y'],
            ['g;x=1/../y', 'http://a/b/c/y'],
            ['g?y/./x', 'http://a/b/c/g?y/./x'],
            ['g?y/../x', 'http://a/b/c/g?y/../x'],
            ['g#s/./x', 'http://a/b/c/g#s/./x'],
            ['g#s/../x', 'http://a/b/c/g#s/../x'],
        ];
    }

    /**
     * @return array<array{string, string}>
     */
    public static function provideNormalizeUri() : array
    {
        return [
            ['hTtp://example.com', 'http://example.com'],
            ['hTtp://example.com/', 'http://example.com/'],
            ['https://EXAMPLE.COM/FOO/BAR', 'https://example.com/FOO/BAR'],
            ['/path/%68%65%6c%6c%6f/world', '/path/hello/world'],
            [
                '/urlencoded/params?chars=' . urlencode('+&=;%20#'),
                '/urlencoded/params?chars=%2B%26%3D%3B%2520%23',
            ],
            [
                'File:///SitePages/fi%6ce%20has%20spaces',
                'file:///SitePages/file%20has%20spaces',
            ],
            [
                '/foo/bar/../baz?do=action#showFragment',
                '/foo/baz?do=action#showFragment',
            ],
            ['http://www.example.com/a%c2%b1b', 'http://www.example.com/a%C2%B1b'],
            [
                'http://example.com:80/file?query=bar',
                'http://example.com:80/file?query=bar',
            ],
            [
                'HtTpS://MaStEr.B%c3%A9b%c3%a9.eXaMpLe.CoM:/%7ejohndoe/%a1/in+dex.php?f%C3%A0o.%bar=v%61lue#fragment',
                'https://master.b%C3%A9b%C3%A9.example.com/~johndoe/%A1/in+dex.php?f%C3%A0o.%BAr=value#fragment',
            ],

            // percent-encoding in the host
            ['http://%65xample.com/', 'http://example.com/'],
            ['http://%41BC.com/', 'http://abc.com/'],
            ['http://EX%C3%A9MPLE.com/', 'http://ex%C3%A9mple.com/'],
            ['http://ex%c3%a9mple.com/', 'http://ex%C3%A9mple.com/'],
            ['http://[2001:DB8::A]/', 'http://[2001:db8::a]/'],

            // encoded dot-segments
            ['http://h/a/%2E%2E/b', 'http://h/b'],
            ['http://h/a/%2e/b', 'http://h/a/b'],
            ['http://h/a/.%2E/b', 'http://h/b'],

            // a relative-path reference keeps its dot-segments
            ['../g', '../g'],
            ['../../g', '../../g'],
            ['g/../../h', 'g/../../h'],
            ['g/../h', 'g/../h'],
            ['./g', './g'],
            ['..', '..'],
            ['./this:that', './this:that'],
            ['%7Ea/../b', '~a/../b'],
            ['/a/../b', '/b'],
            ['/../g', '/g'],
            ['//h/a/../b', '//h/b'],
            ['urn:a/../b', 'urn:/b'],

            // unusual
            ['http:../', 'http:'],
            ['http:./', 'http:'],
            ['http:..', 'http:'],
            ['http:.', 'http:'],

            // a leading // is fine with an authority
            ['http://h/x/..//a', 'http://h//a'],

            // decoding after a stray % must not make a new triplet
            ['http://h/a/%2%45%2%45/b', 'http://h/a/%2%45%2%45/b'],
            ['http://h/%%34%31', 'http://h/%%341'],
            ['http://h/%4%41', 'http://h/%4%41'],
            ['http://h/%%41', 'http://h/%%41'],
            ['http://h/%x%41', 'http://h/%xA'],
            ['http://h/%%7E', 'http://h/%~'],
            ['http://h/#%41%', 'http://h/#A%'],
            ['http://h/#1%41%', 'http://h/#1A%'],
        ];
    }

    /**
     * @return array<array{string}>
     */
    public static function provideNormalizeUriToDoubleSlashPath() : array
    {
        return [
            ['foo:/a/..//b'],
            ['/x/..//evil.example/p'],
            ['http:/.//a'],
            ['http:/..//a/b'],
        ];
    }

    /**
     * @return array<array{string, string}>
     */
    public static function provideResolveUriToDoubleSlashPath() : array
    {
        return [['foo:/a', './/b'], ['foo:/a', '..//x'], ['http:/b', './/g']];
    }

    /**
     * @return array<array{string, ?string, ?int}>
     */
    public static function provideHostAndPort() : array
    {
        return [
            // authority, host, port
            ['h:80', 'h', 80],
            ['h:', 'h', null],
            ['h', 'h', null],
            [':80', '', 80],
            ['[::1]', '[::1]', null],
            ['[::1]:80', '[::1]', 80],
            ['[::1]:', '[::1]', null],
            ['u@h:80', 'h', 80],
            ['u:p@h:80', 'h', 80],
            ['u@', '', null],
            ['h:80x', 'h:80x', null],
            ['h:a:80', 'h:a', 80],
            ['h:080', 'h', 80],
            ["h:80\n", "h:80\n", null],
        ];
    }

    /**
     * @return array<array{string, ?string, ?string, ?string, ?int, ?string, ?string}>
     */
    public static function provideAuthority() : array
    {
        return [
            // uri, username, password, host, port, userinfo, authority
            ['http://0/', null, null, '0', null, null, '0'],
            ['http://0:80/', null, null, '0', 80, null, '0:80'],
            ['http://0@host/', '0', null, 'host', null, '0', '0@host'],
            [
                'http://user:0@host/',
                'user',
                '0',
                'host',
                null,
                'user:0',
                'user:0@host',
            ],
            ['http://user:@host/', 'user', '', 'host', null, 'user:', 'user:@host'],
            ['http://@host/', '', null, 'host', null, '', '@host'],
            ['http://[::1]:8080/', null, null, '[::1]', 8080, null, '[::1]:8080'],
            [
                'http://user:pass@[2001:db8::7]:80/',
                'user',
                'pass',
                '[2001:db8::7]',
                80,
                'user:pass',
                'user:pass@[2001:db8::7]:80',
            ],

            // empty host, port zero, colons in the password
            ['http://user@/p', 'user', null, '', null, 'user', 'user@'],
            ['http://:8080/', null, null, '', 8080, null, ':8080'],
            ['http://user@:80/p', 'user', null, '', 80, 'user', 'user@:80'],
            [
                'http://example.com:0/',
                null,
                null,
                'example.com',
                0,
                null,
                'example.com:0',
            ],
            [
                'http://user:pa:ss@host/',
                'user',
                'pa:ss',
                'host',
                null,
                'user:pa:ss',
                'user:pa:ss@host',
            ],
            [
                'http://user:pass:@host/',
                'user',
                'pass:',
                'host',
                null,
                'user:pass:',
                'user:pass:@host',
            ],
            ['http://u:p@[::1]:0/', 'u', 'p', '[::1]', 0, 'u:p', 'u:p@[::1]:0'],

            // the last @ ends the userinfo
            [
                'http://user@other@example.com/',
                'user@other',
                null,
                'example.com',
                null,
                'user@other',
                'user@other@example.com',
            ],
            [
                'http://u:p@evil.example@good.example/x',
                'u',
                'p@evil.example',
                'good.example',
                null,
                'u:p@evil.example',
                'u:p@evil.example@good.example',
            ],
        ];
    }

    /**
     * @return array<array{string}>
     */
    public static function provideQuery() : array
    {
        return [
            ['q'],
            [''],
            ['a=1&a=2&b.c=3'],
            ['a.b=1&flag'],
            ['y/./x'],
            ['a=b+c&d=%7e%2F'],
            ['a[]=1&a[]=2'],
            ["a\nb"],
        ];
    }

    protected UriUtility $uriUtility;

    /**
     * Calls $call under an error handler that throws, as many frameworks
     * install.
     *
     * @template T
     * @param callable() : T $call
     * @return T
     */
    protected function withThrowingErrors(callable $call) : mixed
    {
        set_error_handler(
            function (int $errno, string $errstr) : never {
                throw new ErrorException($errstr, 0, $errno);
            },
        );

        try {
            return $call();
        } finally {
            restore_error_handler();
        }
    }

    protected function longQuery() : string
    {
        return implode(
            '&',
            array_map(fn (int $i) => "k{$i}=v{$i}", range(1, 1500)),
        );
    }

    protected function stringable(string $string) : Stringable
    {
        return new class ($string) implements Stringable {
            public function __construct(private string $string)
            {
            }

            public function __toString() : string
            {
                return $this->string;
            }
        };
    }

    #[DataProvider('provideParseUri')]
    public function testParseUri(string $expect) : void
    {
        $actual = (string) $this->uriUtility->parseUri($expect);
        $this->assertSame($expect, $actual);
    }

    public function testParseUriWithoutAuthority() : void
    {
        $expect = '/path/to/file.txt';
        $actual = (string) $this->uriUtility->parseUri($expect);
        $this->assertSame($expect, $actual);
    }

    public function testParseUriWithoutCredentials() : void
    {
        $expect = 'http://example.com/path/to/file.txt';
        $actual = (string) $this->uriUtility->parseUri($expect);
        $this->assertSame($expect, $actual);
    }

    #[DataProvider('provideResolveUri')]
    public function testResolveUri(string $relative, string $expect) : void
    {
        $base = $this->uriUtility->parseUri('http://a/b/c/d;p?q');
        $relative = $this->uriUtility->parseUri($relative);
        $actual = $this->uriUtility->resolveUri($base, $relative);
        $this->assertSame($expect, (string) $actual);
    }

    public function testResolveUriWithoutScheme() : void
    {
        $base = $this->uriUtility->parseUri('//example.com');
        $relative = $this->uriUtility->parseUri('foo/bar');
        $this->expectException(UriThrowable::class);

        $this->expectExceptionMessage(
            'Expected scheme in base UriStruct, actually missing.',
        );

        $this->uriUtility->resolveUri($base, $relative);
    }

    public function testResolveUriWithEmptyScheme() : void
    {
        $base = $this->uriUtility->newUri(scheme: '', host: 'example.com');
        $relative = $this->uriUtility->parseUri('foo/bar');
        $this->expectException(UriThrowable::class);

        $this->expectExceptionMessage(
            'Expected scheme in base UriStruct, actually missing.',
        );

        $this->uriUtility->resolveUri($base, $relative);
    }

    public function testResolveUriWithAuthorityButNoBasePath() : void
    {
        $base = $this->uriUtility->parseUri('http://example.com');
        $relative = $this->uriUtility->parseUri('foo/bar');
        $expect = $this->uriUtility->parseUri('http://example.com/foo/bar');
        $actual = $this->uriUtility->resolveUri($base, $relative);
        $this->assertSame((string) $expect, (string) $actual);
    }

    public function testResolveUriWithoutAuthorityAndNoRightmostSlash() : void
    {
        $base = $this->uriUtility->parseUri('http:foo');
        $relative = $this->uriUtility->parseUri('bar/baz');
        $expect = $this->uriUtility->parseUri('http:bar/baz');
        $actual = $this->uriUtility->resolveUri($base, $relative);
        $this->assertSame((string) $expect, (string) $actual);
    }

    #[DataProvider('provideNormalizeUri')]
    public function testNormalizeUri(string $uri, string $expect) : void
    {
        $uri = $this->uriUtility->parseUri($uri);
        $actual = $this->uriUtility->normalizeUri($uri);
        $this->assertSame($expect, (string) $actual);
        $again = $this->uriUtility->normalizeUri($actual);
        $this->assertSame($expect, (string) $again);
    }

    public function testNormalizeUriWithAuthorityAndRootlessPath() : void
    {
        // resolution removes the dot-segments of a reference with an authority
        $uri = $this->uriUtility->newUri(host: 'h', path: 'a/../b');
        $base = $this->uriUtility->parseUri('http://a/b/c/d;p?q');
        $resolved = $this->uriUtility->resolveUri($base, $uri);
        $normalized = $this->uriUtility->normalizeUri($uri);
        $this->assertSame('/b', $resolved->path);
        $this->assertSame('/b', $normalized->path);
    }

    #[DataProvider('provideResolveUri')]
    public function testResolveNormalizedUri(
        string $relative,
        string $expect,
    ) : void
    {
        $base = $this->uriUtility->parseUri('http://a/b/c/d;p?q');
        $relative = $this->uriUtility->parseUri($relative);
        $relative = $this->uriUtility->normalizeUri($relative);
        $actual = $this->uriUtility->resolveUri($base, $relative);
        $this->assertSame($expect, (string) $actual);
    }

    #[DataProvider('provideAuthority')]
    public function testAuthority(
        string $uri,
        ?string $username,
        ?string $password,
        ?string $host,
        ?int $port,
        ?string $userinfo,
        ?string $authority,
    ) : void
    {
        $actual = $this->uriUtility->parseUri($uri);
        $this->assertSame($username, $actual->username);
        $this->assertSame($password, $actual->password);
        $this->assertSame($host, $actual->host);
        $this->assertSame($port, $actual->port);
        $this->assertSame($userinfo, $actual->userinfo);
        $this->assertSame($authority, $actual->authority);
        $this->assertSame($uri, (string) $actual);
    }

    #[DataProvider('provideQuery')]
    public function testQueryKeptAsGiven(string $query) : void
    {
        $uri = $this->uriUtility->newUri(query: $query);
        $this->assertSame($query, $uri->query);

        $uri = $this->uriUtility->parseUri("http://h/?{$query}");
        $this->assertSame($query, $uri->query);
        $this->assertSame("http://h/?{$query}", (string) $uri);
    }

    public function testQueryParamsDerivedFromQuery() : void
    {
        $uri = $this->uriUtility->parseUri('http://h/?a=1&a=2&b.c=3');
        $this->assertSame(['a' => '2', 'b_c' => '3'], $uri->queryParams);
        $this->assertSame('a=1&a=2&b.c=3', $uri->query);
    }

    public function testLongQueryKeptAsGiven() : void
    {
        $query = $this->longQuery();

        // parse_str() warns past max_input_vars
        $parsed = $this->withThrowingErrors(
            fn () => $this->uriUtility->parseUri("http://h/?{$query}"),
        );

        $new = $this->withThrowingErrors(
            fn () => $this->uriUtility->newUri(query: $query),
        );

        foreach ([$parsed, $new] as $uri) {
            $this->assertCount(1000, (array) $uri->queryParams);
            $this->assertSame($query, $uri->query);
        }
    }

    public function testParseUriWithNewlines() : void
    {
        $uri = $this->uriUtility->parseUri("http://h/#c\nd");
        $this->assertSame("c\nd", $uri->fragment);
        $this->assertSame("http://h/#c\nd", (string) $uri);

        $uri = $this->uriUtility->parseUri("http://ho\nst:80/");
        $this->assertSame("ho\nst", $uri->host);
        $this->assertSame(80, $uri->port);

        $uri = $this->uriUtility->parseUri("http://host\n");
        $this->assertSame("host\n", $uri->host);
        $this->assertSame("http://host\n", (string) $uri);
    }

    public function testAuthorityWithoutHost() : void
    {
        $uri = $this->uriUtility
            ->newUri(scheme: 'http', username: 'user', path: '/p');

        $this->assertSame('user@', $uri->authority);
        $this->assertSame('http://user@/p', (string) $uri);
        $reparsed = $this->uriUtility->parseUri((string) $uri);
        $this->assertSame('user', $reparsed->username);
        $this->assertSame('', $reparsed->host);

        $uri = $this->uriUtility->newUri(scheme: 'http', port: 8080);
        $this->assertSame(':8080', $uri->authority);
        $this->assertSame('http://:8080', (string) $uri);

        $uri = $this->uriUtility->newUri(scheme: 'http', host: '', port: 8080);
        $this->assertSame(':8080', $uri->authority);
        $this->assertSame('http://:8080', (string) $uri);
    }

    #[DataProvider('provideNormalizeUriToDoubleSlashPath')]
    public function testNormalizeUriToDoubleSlashPath(string $uri) : void
    {
        $uri = $this->uriUtility->parseUri($uri);
        $this->expectException(UriThrowable::class);

        $this->expectExceptionMessage(
            "Expected authority for path starting with '//', actually missing.",
        );

        $this->uriUtility->normalizeUri($uri);
    }

    #[DataProvider('provideResolveUriToDoubleSlashPath')]
    public function testResolveUriToDoubleSlashPath(
        string $base,
        string $relative,
    ) : void
    {
        $base = $this->uriUtility->parseUri($base);
        $relative = $this->uriUtility->parseUri($relative);
        $this->expectException(UriThrowable::class);

        $this->expectExceptionMessage(
            "Expected authority for path starting with '//', actually missing.",
        );

        $this->uriUtility->resolveUri($base, $relative);
    }

    public function testResolveUriToDoubleSlashPathWithAuthority() : void
    {
        $relative = $this->uriUtility->parseUri('.//g');

        $bases = [
            'http://a//g' => $this->uriUtility->parseUri('http://a/b'),
            'foo://u@//g' => $this->uriUtility
                ->newUri(scheme: 'foo', username: 'u', path: '/a'),
            'foo://:p@//g' => $this->uriUtility
                ->newUri(scheme: 'foo', password: 'p', path: '/a'),
            'foo://:80//g' => $this->uriUtility
                ->newUri(scheme: 'foo', port: 80, path: '/a'),
        ];

        foreach ($bases as $expect => $base) {
            $actual = $this->uriUtility->resolveUri($base, $relative);
            $this->assertSame($expect, (string) $actual);
        }
    }

    #[DataProvider('provideHostAndPort')]
    public function testHostAndPort(
        string $authority,
        ?string $host,
        ?int $port,
    ) : void
    {
        $uri = $this->uriUtility->parseUri("http://{$authority}/");
        $this->assertSame($host, $uri->host);
        $this->assertSame($port, $uri->port);
    }

    public function testLongAuthority() : void
    {
        $host = str_repeat('a', 600000);
        $uri = $this->uriUtility->parseUri("http://{$host}/p");
        $this->assertSame($host, $uri->host);
        $this->assertNull($uri->port);
        $this->assertSame("http://{$host}/p", (string) $uri);

        $uri = $this->uriUtility->parseUri("http://u:p@{$host}:8080/p");
        $this->assertSame('u', $uri->username);
        $this->assertSame('p', $uri->password);
        $this->assertSame($host, $uri->host);
        $this->assertSame(8080, $uri->port);
    }

    public function testPortTooLargeForInt() : void
    {
        foreach (['99999999999999999999', '9223372036854775808'] as $port) {
            try {
                $this->uriUtility->parseUri("http://h:{$port}/");
                $this->fail("Expected UriThrowable for port {$port}");
            } catch (UriThrowable $e) {
                $this->assertSame(
                    'Expected port of at most '
                        . PHP_INT_MAX
                        . ", actually '{$port}'.",
                    $e->getMessage(),
                );
            }
        }

        $uri = $this->uriUtility->parseUri('http://h:9223372036854775807/');
        $this->assertSame(PHP_INT_MAX, $uri->port);

        $uri = $this->uriUtility->parseUri('http://h:000000000000000000080/');
        $this->assertSame(80, $uri->port);

        $uri = $this->uriUtility->parseUri('http://h:0000/');
        $this->assertSame(0, $uri->port);
    }

    public function testParseUriPcreFailure() : void
    {
        $limit = ini_get('pcre.backtrack_limit');
        ini_set('pcre.backtrack_limit', '1');

        try {
            $this->uriUtility->parseUri('http://h/p?q#f');
            $this->fail('Expected UriThrowable');
        } catch (UriThrowable $e) {
            $this->assertSame(
                'Parsing URI failed: Backtrack limit exhausted.',
                $e->getMessage(),
            );
        } finally {
            ini_set('pcre.backtrack_limit', (string) $limit);
        }
    }

    public function testUndefinedPropertyNotSet() : void
    {
        $uri = $this->uriUtility->parseUri('http://h/p');
        $name = 'extra';
        $this->assertFalse(isset($uri->{$name}));

        /** @phpstan-ignore offsetAccess.nonOffsetAccessible */
        $this->assertFalse(isset($uri->{$name}['k']));
        $this->assertSame('d', $uri->{$name} ?? 'd');
        $this->assertTrue(empty($uri->{$name}));
    }
}
