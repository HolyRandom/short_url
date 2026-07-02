<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Clicks\RecordClick;
use App\Events\ShortLinkVisited;

/**
 * Записывает клик при каждом переходе по короткой ссылке. Автоматически
 * обнаруживается Laravel по типизированной сигнатуре метода handle().
 */
class RecordShortLinkVisit
{
    public function __construct(private readonly RecordClick $recordClick) {}

    public function handle(ShortLinkVisited $event): void
    {
        $this->recordClick->handle(
            $event->shortLink,
            $event->ipAddress,
            $event->userAgent,
        );
    }
}
