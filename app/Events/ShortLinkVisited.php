<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ShortLink;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Возникает при разрешении короткой ссылки для редиректа. Отделяет учёт
 * переходов от ответа с редиректом, чтобы эти две задачи развивались независимо
 * (например, учёт можно будет позже вынести в очередь, не трогая контроллер).
 */
class ShortLinkVisited
{
    use Dispatchable;

    public function __construct(
        public readonly ShortLink $shortLink,
        public readonly ?string $ipAddress,
        public readonly ?string $userAgent,
    ) {}
}
