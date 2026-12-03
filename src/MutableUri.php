<?php
declare(strict_types=1);

namespace UriInterop\Impl;

use UriInterop\Interface\MutableUriStruct;
use UriInterop\Interface\UriTypeAliases;

/**
 * @phpstan-import-type query_params_array from UriTypeAliases
 */
class MutableUri extends Uri implements MutableUriStruct
{
    /**
     * @inheritdoc
     */
    public ?string $query {
        get {
            // $queryParams can be modified indirectly, so compare it to its last parse
            if ($this->queryParams === $this->parsedQueryParams) {
                return $this->parsedQuery;
            }

            return $this->composeQuery($this->queryParams);
        }

        set(?string $query) {
            $this->parsedQuery = $query;
            $this->parsedQueryParams = $this->parseQuery($query);
            $this->queryParams = $this->parsedQueryParams;
        }
    }

    /**
     * @inheritdoc
     */
    public ?array $queryParams = [];

    protected ?string $parsedQuery = null;

    /**
     * @var ?query_params_array
     */
    protected ?array $parsedQueryParams = [];

    public function __construct(
        public ?string $scheme = null,
        public ?string $username = null,
        public ?string $password = null,
        public ?string $host = null,
        public ?int $port = null,
        public string $path = '',
        ?string $query = null,
        public ?string $fragment = null,
    ) {
        $this->query = $query;
    }
}
