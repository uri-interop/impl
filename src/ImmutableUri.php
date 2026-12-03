<?php
declare(strict_types=1);

namespace UriInterop\Impl;

use UriInterop\Interface\ImmutableUriStruct;

class ImmutableUri extends Uri implements ImmutableUriStruct
{
    public protected(set) ?string $scheme;

    public protected(set) ?string $username;

    public protected(set) ?string $password;

    public protected(set) ?string $host;

    public protected(set) ?int $port;

    public protected(set) string $path;

    public protected(set) ?string $query;

    public protected(set) ?string $fragment;

    /**
     * @inheritdoc
     */
    public protected(set) ?array $queryParams;

    public function __construct(
        ?string $scheme = null,
        ?string $username = null,
        ?string $password = null,
        ?string $host = null,
        ?int $port = null,
        string $path = '',
        ?string $query = null,
        ?string $fragment = null,
    ) {
        // not promoted, since promoted properties are assigned before this check
        if (isset($this->path)) {
            throw new UriException("Cannot re-initialize an immutable URI.");
        }

        $this->scheme = $scheme;
        $this->username = $username;
        $this->password = $password;
        $this->host = $host;
        $this->port = $port;
        $this->path = $path;
        $this->query = $query;
        $this->fragment = $fragment;
        $this->queryParams = $this->parseQuery($query);
    }

    public function __get(string $name) : never
    {
        throw new UriException(
            'Cannot read undefined property ' . static::class . "::\${$name}.",
        );
    }

    public function __set(string $name, mixed $value) : never
    {
        throw new UriException(
            'Cannot create dynamic property ' . static::class . "::\${$name}.",
        );
    }

    // without this, ?? and a nested isset() call __get()
    public function __isset(string $name) : bool
    {
        return false;
    }

    /**
     * @inheritdoc
     */
    public function withScheme(?string $scheme) : ImmutableUri
    {
        $clone = clone $this;
        $clone->scheme = $scheme;
        return $clone;
    }

    /**
     * @inheritdoc
     */
    public function withUsername(?string $username) : ImmutableUri
    {
        $clone = clone $this;
        $clone->username = $username;
        return $clone;
    }

    /**
     * @inheritdoc
     */
    public function withPassword(?string $password) : ImmutableUri
    {
        $clone = clone $this;
        $clone->password = $password;
        return $clone;
    }

    /**
     * @inheritdoc
     */
    public function withHost(?string $host) : ImmutableUri
    {
        $clone = clone $this;
        $clone->host = $host;
        return $clone;
    }

    /**
     * @inheritdoc
     */
    public function withPort(?int $port) : ImmutableUri
    {
        $clone = clone $this;
        $clone->port = $port;
        return $clone;
    }

    /**
     * @inheritdoc
     */
    public function withPath(string $path) : ImmutableUri
    {
        $clone = clone $this;
        $clone->path = $path;
        return $clone;
    }

    /**
     * @inheritdoc
     */
    public function withQuery(?string $query) : ImmutableUri
    {
        $clone = clone $this;
        $clone->query = $query;
        $clone->queryParams = $clone->parseQuery($query);
        return $clone;
    }

    /**
     * @inheritdoc
     */
    public function withFragment(?string $fragment) : ImmutableUri
    {
        $clone = clone $this;
        $clone->fragment = $fragment;
        return $clone;
    }

    /**
     * @inheritdoc
     */
    public function withQueryParams(?array $queryParams) : ImmutableUri
    {
        if (is_array($queryParams)) {
            $queryParams = $this->immutable($queryParams);
        }

        $clone = clone $this;
        $clone->queryParams = $queryParams;
        $clone->query = $clone->composeQuery($queryParams);
        return $clone;
    }

    /**
     * @template T of array
     * @param T $orig
     * @return T
     */
    protected function immutable(array $orig) : mixed
    {
        $copy = [];

        foreach ($orig as $key => $value) {
            if (is_null($value) || is_scalar($value)) {
                $copy[$key] = $value;
                continue;
            }

            if (is_array($value)) {
                $copy[$key] = $this->immutable($value);
                continue;
            }

            throw new UriException(
                "Immutable values must be null, scalar, or array.",
            );
        }

        /** @var T */
        return $copy;
    }
}
