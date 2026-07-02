<?php

declare(strict_types=1);

namespace App\ValueObjects;

use App\Exceptions\InvalidDestinationUrlException;
use Stringable;

/**
 * Проверенная цель перенаправления. Это единственный источник истины для того,
 * что считается допустимым «исходным URL»: корректно сформированный адрес
 * http/https в пределах ограничения длины. Каждый путь записи (форма Filament,
 * доменное действие, сидер, будущий API) и граница перенаправления используют
 * это определение повторно, поэтому небезопасная схема вроде javascript: или
 * data: никогда не может быть сохранена или выдана.
 */
final class DestinationUrl implements Stringable
{
    /** @var list<string> */
    public const ALLOWED_SCHEMES = ['http', 'https'];

    public const MAX_LENGTH = 2048;

    private function __construct(public readonly string $value) {}

    /**
     * @throws InvalidDestinationUrlException когда URL не является допустимым
     *                                        адресом http/https.
     */
    public static function fromString(string $url): self
    {
        $url = trim($url);

        if (! self::isValid($url)) {
            throw InvalidDestinationUrlException::forUrl($url);
        }

        return new self($url);
    }

    public static function isValid(string $url): bool
    {
        $url = trim($url);

        if ($url === '' || mb_strlen($url) > self::MAX_LENGTH) {
            return false;
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, self::ALLOWED_SCHEMES, true);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
