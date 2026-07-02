<?php

declare(strict_types=1);

namespace App\Actions\ShortLinks;

use App\Exceptions\InvalidDestinationUrlException;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\ShortCodeGenerator;
use App\ValueObjects\DestinationUrl;

/**
 * Создаёт короткую ссылку для пользователя со свежесгенерированным уникальным кодом.
 *
 * Это единственная точка входа для создания ссылок, поэтому и панель Filament,
 * и любой будущий API имеют одинаковое поведение — включая проверку целевого
 * URL на границе домена, а не доверие к вызывающей стороне.
 */
class CreateShortLink
{
    public function __construct(private readonly ShortCodeGenerator $codeGenerator) {}

    /**
     * @throws InvalidDestinationUrlException когда $originalUrl не
     *                                        является корректным http/https URL.
     */
    public function handle(User $user, string $originalUrl): ShortLink
    {
        $destination = DestinationUrl::fromString($originalUrl);

        return $user->shortLinks()->create([
            'code' => $this->codeGenerator->generate(),
            'original_url' => (string) $destination,
        ]);
    }
}
