<?php
declare(strict_types=1);

namespace UriInterop\Impl;

use Stringable;
use UriInterop\Interface\UriStruct;
use UriInterop\Interface\UriTypeAliases;

/**
 * @phpstan-import-type composed_string from UriTypeAliases
 * @phpstan-import-type percent_composed_string from UriTypeAliases
 * @phpstan-import-type percent_encoded_string from UriTypeAliases
 */
class UriComponents
{
    /**
     * @var array<string, string>
     */
    protected const array DECODE_UNRESERVED_CHARS = [
        '%2D' => '-',
        '%2E' => '.',
        '%30' => '0',
        '%31' => '1',
        '%32' => '2',
        '%33' => '3',
        '%34' => '4',
        '%35' => '5',
        '%36' => '6',
        '%37' => '7',
        '%38' => '8',
        '%39' => '9',
        '%41' => 'A',
        '%42' => 'B',
        '%43' => 'C',
        '%44' => 'D',
        '%45' => 'E',
        '%46' => 'F',
        '%47' => 'G',
        '%48' => 'H',
        '%49' => 'I',
        '%4A' => 'J',
        '%4B' => 'K',
        '%4C' => 'L',
        '%4D' => 'M',
        '%4E' => 'N',
        '%4F' => 'O',
        '%50' => 'P',
        '%51' => 'Q',
        '%52' => 'R',
        '%53' => 'S',
        '%54' => 'T',
        '%55' => 'U',
        '%56' => 'V',
        '%57' => 'W',
        '%58' => 'X',
        '%59' => 'Y',
        '%5A' => 'Z',
        '%5F' => '_',
        '%61' => 'a',
        '%62' => 'b',
        '%63' => 'c',
        '%64' => 'd',
        '%65' => 'e',
        '%66' => 'f',
        '%67' => 'g',
        '%68' => 'h',
        '%69' => 'i',
        '%6A' => 'j',
        '%6B' => 'k',
        '%6C' => 'l',
        '%6D' => 'm',
        '%6E' => 'n',
        '%6F' => 'o',
        '%70' => 'p',
        '%71' => 'q',
        '%72' => 'r',
        '%73' => 's',
        '%74' => 't',
        '%75' => 'u',
        '%76' => 'v',
        '%77' => 'w',
        '%78' => 'x',
        '%79' => 'y',
        '%7A' => 'z',
        '%7E' => '~',
    ];

    /**
     * The algorithm herein is taken directly from
     * <https://datatracker.ietf.org/doc/html/rfc3986/#appendix-B>.
     */
    public static function newFromParsed(
        string|Stringable $uriString,
    ) : UriComponents
    {
        $components = new UriComponents();

        $matched = preg_match(
            // 12            3  4          5       6  7        8 9
            '~^(([^:/?#]+):)?(//([^/?#]*))?([^?#]*)(\?([^#]*))?(#(.*))?~s',
            //           2 1            43        5         76      98
            (string) $uriString,
            $matches,
            PREG_UNMATCHED_AS_NULL,
        );

        if ($matched === false) {
            throw new UriException(
                'Parsing URI failed: ' . preg_last_error_msg() . '.',
            );
        }

        $matches += array_fill(1, 9, null);
        $components->scheme = $matches[2];
        static::parseAuthority($matches[4], $components);
        $components->path = $matches[5] ?? '';
        $components->query = $matches[7];
        $components->fragment = $matches[9];
        return $components;
    }

    // https://datatracker.ietf.org/doc/html/rfc3986/#section-3.2
    protected static function parseAuthority(
        ?string $authority,
        UriComponents $components,
    ) : void
    {
        if ($authority === null) {
            return;
        }

        // the last @ ends the userinfo, as with parse_url()
        $at = strrpos($authority, '@');

        if ($at !== false) {
            $userinfo = explode(':', substr($authority, 0, $at), 2);
            $components->username = $userinfo[0];
            $components->password = $userinfo[1] ?? null;
            $authority = substr($authority, $at + 1);
        }

        // the port is all digits after the last colon
        $colon = strrpos($authority, ':');
        $port = $colon === false ? null : substr($authority, $colon + 1);

        if ($port === null || ($port !== '' && ! ctype_digit($port))) {
            $components->host = $authority;
            return;
        }

        $components->host = substr($authority, 0, (int) $colon);

        if ($port === '') {
            return;
        }

        // (int) gives PHP_INT_MAX for digits too large for an int
        if ((string) (int) $port !== (ltrim($port, '0') ?: '0')) {
            throw new UriException(
                'Expected port of at most ' . PHP_INT_MAX . ", actually '{$port}'.",
            );
        }

        $components->port = (int) $port;
    }

    /**
     * The algorithm herein is taken directly from
     * <https://datatracker.ietf.org/doc/html/rfc3986/#section-5.2>.
     */
    public static function newFromResolved(
        UriStruct $base,
        UriStruct $relative,
    ) : UriComponents
    {
        // <https://datatracker.ietf.org/doc/html/rfc3986/#section-5.2.1>:
        // Note that only the scheme component is required to be
        // present in a base URI; the other components may be empty or
        // undefined.
        if (trim((string) $base->scheme) === '') {
            throw new UriException(
                'Expected scheme in base UriStruct, actually missing.',
            );
        }

        $target = new UriComponents();

        if ($relative->scheme !== null) {
            $target->scheme = $relative->scheme;
            $target->username = $relative->username;
            $target->password = $relative->password;
            $target->host = $relative->host;
            $target->port = $relative->port;
            $target->path = static::removeDotSegments($relative->path);
            $target->query = $relative->query;
        } else {
            if ($relative->authority !== null) {
                $target->username = $relative->username;
                $target->password = $relative->password;
                $target->host = $relative->host;
                $target->port = $relative->port;
                $target->path = static::removeDotSegments($relative->path);
                $target->query = $relative->query;
            } else {
                if ($relative->path === '') {
                    $target->path = $base->path;
                    if ($relative->query !== null) {
                        $target->query = $relative->query;
                    } else {
                        $target->query = $base->query;
                    }
                } else {
                    if (str_starts_with($relative->path, '/')) {
                        $target->path = static::removeDotSegments($relative->path);
                    } else {
                        $target->path = static::mergePaths($base, $relative);
                        $target->path = static::removeDotSegments($target->path);
                    }

                    $target->query = $relative->query;
                }

                $target->username = $base->username;
                $target->password = $base->password;
                $target->host = $base->host;
                $target->port = $base->port;
            }

            $target->scheme = $base->scheme;
        }

        $target->fragment = $relative->fragment;
        $target->assertRecomposable();
        return $target;
    }

    /**
     * The algorithm herein is taken directly from
     * <https://datatracker.ietf.org/doc/html/rfc3986/#section-5.2.3>.
     */
    protected static function mergePaths(
        UriStruct $base,
        UriStruct $relative,
    ) : string
    {
        // If the base URI has a defined authority component and an empty
        // path, then return a string consisting of "/" concatenated with the
        // reference's path; otherwise,
        if ($base->authority !== null && $base->path === '') {
            return '/' . $relative->path;
        }

        // return a string consisting of the reference's path component
        // appended to all but the last segment of the base URI's path (i.e.,
        // excluding any characters after the right-most "/" in the base URI
        // path, or excluding the entire base URI path if it does not contain
        // any "/" characters).
        $rightMostSlash = strrpos($base->path, '/');

        if ($rightMostSlash === false) {
            return $relative->path;
        }

        return substr($base->path, 0, $rightMostSlash) . '/' . $relative->path;
    }

    /**
     * The algorithm herein is taken directly from
     * <https://datatracker.ietf.org/doc/html/rfc3986/#section-5.2.4>.
     */
    protected static function removeDotSegments(string $input) : string
    {
        // 1.  The input buffer is initialized with the now-appended path
        //     components and the output buffer is initialized to the empty
        //     string.
        $output = '';

        // 2.  While the input buffer is not empty, loop as follows:
        while ($input !== '') {
            // A.  If the input buffer begins with a prefix of "../" or "./",
            //     then remove that prefix from the input buffer; otherwise,
            if (str_starts_with($input, '../')) {
                $input = substr($input, 3);
                continue;
            } elseif (str_starts_with($input, './')) {
                $input = substr($input, 2);
                continue;
            }

            // B.  if the input buffer begins with a prefix of "/./" or "/.",
            //     where "." is a complete path segment, then replace that
            //     prefix with "/" in the input buffer; otherwise,
            if (str_starts_with($input, '/./')) {
                $input = '/' . substr($input, 3);
                continue;
            } elseif ($input === '/.') {
                $input = '/';
                continue;
            }

            // C.  if the input buffer begins with a prefix of "/../" or "/..",
            //     where ".." is a complete path segment, then replace that
            //     prefix with "/" in the input buffer and remove the last
            //     segment and its preceding "/" (if any) from the output
            //     buffer; otherwise,
            if (str_starts_with($input, '/../')) {
                $input = '/' . substr($input, 4);
                static::removeLastSegment($output);
                continue;
            } elseif ($input === '/..') {
                $input = '/' . substr($input, 3);
                static::removeLastSegment($output);
                continue;
            }

            // D.  if the input buffer consists only of "." or "..", then remove
            //     that from the input buffer; otherwise,
            if ($input === '.' || $input === '..') {
                $input = '';
                continue;
            }

            // E.  move the first path segment in the input buffer to the end of
            //     the output buffer, including the initial "/" character (if
            //     any) and any subsequent characters up to, but not including,
            //     the next "/" character or the end of the input buffer.
            $pos = strpos($input, '/', 1);

            if ($pos === false) {
                $output .= $input;
                $input = '';
                continue;
            }

            $output .= substr($input, 0, $pos);
            $input = substr($input, $pos);
        }

        // 3.  Finally, the output buffer is returned as the result.
        return $output;
    }

    protected static function removeLastSegment(string &$output) : void
    {
        $pos = strrpos($output, '/');

        if ($pos === false) {
            $output = '';
            return;
        }

        $output = substr($output, 0, $pos);
    }

    /**
     * https://datatracker.ietf.org/doc/html/rfc3986/#section-6.2.2
     */
    public static function newFromNormalized(UriStruct $uri) : UriComponents
    {
        // a relative-path reference keeps its dot-segments for resolution
        $removeDotSegments = $uri->scheme !== null
            || $uri->authority !== null
            || str_starts_with($uri->path, '/');

        $components = new UriComponents(
            scheme: static::normalizeScheme($uri->scheme),
            username: static::normalizeUsername($uri->username),
            password: static::normalizePassword($uri->password),
            host: static::normalizeHost($uri->host),
            port: $uri->port,
            path: $removeDotSegments
                ? static::normalizePath($uri->path)
                : static::normalizePathKeepingDotSegments($uri->path),
            query: static::normalizeQuery($uri->query),
            fragment: static::normalizeFragment($uri->fragment),
        );

        $components->assertRecomposable();
        return $components;
    }

    // https://datatracker.ietf.org/doc/html/rfc3986/#section-6.2.2.1
    public static function normalizeScheme(?string $scheme) : ?string
    {
        return $scheme === null ? null : strtolower($scheme);
    }

    // https://datatracker.ietf.org/doc/html/rfc3986/#section-6.2.2.1
    public static function normalizeHost(?string $host) : ?string
    {
        if ($host === null) {
            return null;
        }

        // lowercase after decoding, then uppercase what is still percent-encoded
        return static::normalizeEncodedChars(
            strtolower((string) static::normalizeEncodedChars($host)),
        );
    }

    public static function normalizeUsername(?string $username) : ?string
    {
        return $username === null ? null : static::normalizeEncodedChars($username);
    }

    public static function normalizePassword(?string $password) : ?string
    {
        return $password === null ? null : static::normalizeEncodedChars($password);
    }

    // https://datatracker.ietf.org/doc/html/rfc3986/#section-6.2.2.3
    public static function normalizePath(string $path) : string
    {
        // decode first, so that %2E%2E is removed as ..
        return static::removeDotSegments(
            (string) static::normalizeEncodedChars($path),
        );
    }

    // a relative-path reference keeps its dot-segments for resolution
    public static function normalizePathKeepingDotSegments(string $path) : string
    {
        return (string) static::normalizeEncodedChars($path);
    }

    public static function normalizeQuery(?string $query) : ?string
    {
        return $query === null ? null : static::normalizeEncodedChars($query);
    }

    public static function normalizeFragment(?string $fragment) : ?string
    {
        return $fragment === null ? null : static::normalizeEncodedChars($fragment);
    }

    /**
     * https://datatracker.ietf.org/doc/html/rfc3986/#section-6.2.2.1
     * https://datatracker.ietf.org/doc/html/rfc3986/#section-6.2.2.2
     */
    protected static function normalizeEncodedChars(?string $input) : ?string
    {
        if ($input === null) {
            return null;
        }

        $output = preg_replace_callback(
            '/%[0-9a-f][0-9a-f]/i',
            function (array $matches) use ($input) : string {
                [$triplet, $offset] = $matches[0];

                $triplet = strtoupper($triplet);

                $decoded = static::DECODE_UNRESERVED_CHARS[$triplet] ?? $triplet;

                // a hex digit decoded after a stray % would make a new triplet
                if (
                    ctype_xdigit($decoded)
                    && static::followsStrayPercent($input, $offset)
                ) {
                    return $triplet;
                }

                return $decoded;
            },
            $input,
            flags: PREG_OFFSET_CAPTURE,
        );

        assert(is_string($output));
        return $output;
    }

    protected static function followsStrayPercent(
        string $input,
        int $offset,
    ) : bool
    {
        // a negative string offset would read from the end
        return ($offset >= 1 && $input[$offset - 1] === '%')
            || (
                $offset >= 2
                && $input[$offset - 2] === '%'
                && ctype_xdigit($input[$offset - 1])
            );
    }

    /**
     * @param ?percent_encoded_string $username
     * @param ?percent_encoded_string $password
     * @param ?percent_composed_string $host
     * @param percent_composed_string $path
     * @param ?composed_string $query
     * @param ?percent_composed_string $fragment
     */
    public function __construct(
        public ?string $scheme = null,
        public ?string $username = null,
        public ?string $password = null,
        public ?string $host = null,
        public ?int $port = null,
        public string $path = '',
        public ?string $query = null,
        public ?string $fragment = null,
    ) {
    }

    // without an authority, a path starting with // would parse back as one
    protected function assertRecomposable() : void
    {
        if (! $this->hasAuthority() && str_starts_with($this->path, '//')) {
            throw new UriException(
                "Expected authority for path starting with '//', actually missing.",
            );
        }
    }

    protected function hasAuthority() : bool
    {
        return $this->username !== null
            || $this->password !== null
            || $this->host !== null
            || $this->port !== null;
    }

    /**
     * @return array{
     *     scheme: ?string,
     *     username: ?percent_encoded_string,
     *     password: ?percent_encoded_string,
     *     host: ?percent_composed_string,
     *     port: ?int,
     *     path: percent_composed_string,
     *     query: ?composed_string,
     *     fragment: ?percent_composed_string,
     * }
     */
    public function asArray()
    {
        return (array) $this;
    }
}
