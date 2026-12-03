<?php
declare(strict_types=1);

namespace UriInterop\Impl;

class ReadonlyUri extends Uri
{
    /**
     * @inheritdoc
     */
    public readonly ?array $queryParams;

    public function __construct(
        public readonly ?string $scheme = null,
        public readonly ?string $username = null,
        public readonly ?string $password = null,
        public readonly ?string $host = null,
        public readonly ?int $port = null,
        public readonly string $path = '',
        public readonly ?string $query = null,
        public readonly ?string $fragment = null,
    ) {
        $this->queryParams = $this->parseQuery($this->query);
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
}
