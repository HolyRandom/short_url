<?php

declare(strict_types=1);

namespace App\Actions\Clicks;

use App\Models\Click;
use App\Models\ShortLink;

/**
 * Сохраняет один клик (переход) по короткой ссылке.
 */
class RecordClick
{
    public function handle(ShortLink $shortLink, ?string $ipAddress, ?string $userAgent): Click
    {
        return $shortLink->clicks()->create([
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }
}
