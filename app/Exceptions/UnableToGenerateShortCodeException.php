<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class UnableToGenerateShortCodeException extends RuntimeException
{
    public static function afterAttempts(int $attempts): self
    {
        return new self(
            "Unable to generate a unique short code after {$attempts} attempts. ".
            'Consider increasing the configured code length.'
        );
    }
}
