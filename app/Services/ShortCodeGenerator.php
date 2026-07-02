<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\UnableToGenerateShortCodeException;
use App\Models\ShortLink;

/**
 * Генерирует короткие коды для ссылок без коллизий.
 *
 * Единственная ответственность: создание случайного кода, которого ещё нет в
 * хранилище. Конфигурация (алфавит, длина, бюджет повторных попыток) внедряется,
 * чтобы класс оставался независимым от framework/config и легко покрывался
 * модульными тестами.
 */
class ShortCodeGenerator
{
    public function __construct(
        private readonly string $alphabet,
        private readonly int $length,
        private readonly int $maxAttempts,
    ) {}

    /**
     * @throws UnableToGenerateShortCodeException когда свободный код не найден
     *                                            в рамках бюджета повторных попыток.
     */
    public function generate(): string
    {
        for ($attempt = 1; $attempt <= $this->maxAttempts; $attempt++) {
            $code = $this->randomCode();

            if (! ShortLink::query()->where('code', $code)->exists()) {
                return $code;
            }
        }

        throw UnableToGenerateShortCodeException::afterAttempts($this->maxAttempts);
    }

    private function randomCode(): string
    {
        $maxIndex = strlen($this->alphabet) - 1;
        $code = '';

        for ($i = 0; $i < $this->length; $i++) {
            // random_int() криптографически стойкая, что исключает предсказуемые
            // (а значит, перебираемые) короткие коды.
            $code .= $this->alphabet[random_int(0, $maxIndex)];
        }

        return $code;
    }
}
