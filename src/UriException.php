<?php
declare(strict_types=1);

namespace UriInterop\Impl;

use RuntimeException;
use UriInterop\Interface\UriThrowable;

class UriException extends RuntimeException implements UriThrowable
{
}
