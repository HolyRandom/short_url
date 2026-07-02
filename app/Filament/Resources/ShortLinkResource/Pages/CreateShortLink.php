<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShortLinkResource\Pages;

use App\Actions\ShortLinks\CreateShortLink as CreateShortLinkAction;
use App\Filament\Resources\ShortLinkResource;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class CreateShortLink extends CreateRecord
{
    protected static string $resource = ShortLinkResource::class;

    /**
     * Делегируем создание доменному действию, чтобы генерация уникального кода
     * и назначение владельца находились в одном месте и переиспользовались
     * любым будущим API.
     *
     * Ограничение частоты запросов для каждого пользователя не даёт использовать
     * аккаунт для массового создания редирект-ссылок под спам/фишинг.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = Auth::user();

        $key = 'create-short-link:'.$user->getKey();
        $maxPerMinute = (int) config('shortener.create_rate_limit');

        if (RateLimiter::tooManyAttempts($key, $maxPerMinute)) {
            Notification::make()
                ->title('Слишком много ссылок за короткое время')
                ->body('Подождите немного и попробуйте снова.')
                ->danger()
                ->send();

            $this->halt();
        }

        RateLimiter::hit($key, decaySeconds: 60);

        return app(CreateShortLinkAction::class)->handle(
            $user,
            (string) $data['original_url'],
        );
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
