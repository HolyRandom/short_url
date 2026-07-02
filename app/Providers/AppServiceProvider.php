<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\ShortCodeGenerator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Регистрация сервисов приложения.
     */
    public function register(): void
    {
        // Собираем генератор кодов из конфигурации, чтобы сам класс оставался
        // независимым от слоя конфигурации Laravel и легко покрывался unit-тестами.
        $this->app->singleton(ShortCodeGenerator::class, function (): ShortCodeGenerator {
            return new ShortCodeGenerator(
                alphabet: (string) config('shortener.alphabet'),
                length: (int) config('shortener.code_length'),
                maxAttempts: (int) config('shortener.max_generation_attempts'),
            );
        });
    }

    /**
     * Инициализация сервисов приложения.
     */
    public function boot(): void
    {
        // В production генерируем https:// ссылки (короткие URL, ассеты, редиректы),
        // хотя само приложение общается по обычному HTTP с проксирующим TLS-терминатором.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
