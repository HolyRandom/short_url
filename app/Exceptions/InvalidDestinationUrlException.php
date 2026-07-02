<?php

declare(strict_types=1);

namespace App\Exceptions;

use InvalidArgumentException;

class InvalidDestinationUrlException extends InvalidArgumentException
{
    public static function forUrl(string $url): self
    {
        return new self(sprintf('"%s" is not a valid http or https URL.', $url));
    }
}
