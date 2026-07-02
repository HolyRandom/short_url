<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\ShortLinkVisited;
use App\Models\ShortLink;
use App\ValueObjects\DestinationUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Разрешает короткий код в исходный URL, фиксирует визит и выполняет перенаправление.
 * Invokable-контроллер: у него ровно одна зона ответственности.
 */
class RedirectController extends Controller
{
    public function __invoke(Request $request, string $code): RedirectResponse
    {
        $shortLink = ShortLink::query()->where('code', $code)->firstOrFail();

        // Эшелонированная защита: никогда не отдаём схему, отличную от http(s), в заголовке Location,
        // даже если некорректные данные каким-то образом попали в хранилище.
        abort_unless(DestinationUrl::isValid($shortLink->original_url), 404);

        ShortLinkVisited::dispatch(
            $shortLink,
            $request->ip(),
            $request->userAgent(),
        );

        // away() выполняет внешнее перенаправление без проверки хоста, что
        // и является ожидаемым поведением для сокращателя ссылок.
        return redirect()->away($shortLink->original_url);
    }
}
