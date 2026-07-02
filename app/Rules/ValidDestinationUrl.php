<?php

declare(strict_types=1);

namespace App\Rules;

use App\ValueObjects\DestinationUrl;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Адаптер на границе фреймворка вокруг {@see DestinationUrl}, чтобы форма Filament
 * показывала понятную ошибку валидации, используя ровно то же правило, которое
 * применяет доменный слой.
 */
class ValidDestinationUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! DestinationUrl::isValid((string) $value)) {
            $fail('Введите корректную ссылку в формате http или https.');
        }
    }
}
