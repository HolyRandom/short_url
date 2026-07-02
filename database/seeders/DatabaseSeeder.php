<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\ShortLinks\CreateShortLink;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Наполняет приложение демо-аккаунтом и несколькими примерами ссылок,
     * чтобы панель управления можно было изучить сразу после установки.
     */
    public function run(): void
    {
        // Идемпотентно: безопасно запускать при каждом старте контейнера без дублирования данных.
        if (User::where('email', 'demo@example.com')->exists()) {
            return;
        }

        $demo = User::factory()->create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
            // пароль хешируется кастом модели User; вход по "password".
            'password' => 'password',
        ]);

        $createShortLink = app(CreateShortLink::class);

        $samples = [
            'https://laravel.com/docs/11.x',
            'https://filamentphp.com/docs/3.x',
            'https://github.com/laravel/laravel',
        ];

        foreach ($samples as $url) {
            $link = $createShortLink->handle($demo, $url);

            // Добавляем несколько кликов, чтобы статистика была видна сразу из коробки.
            $link->clicks()->createMany(
                collect(range(1, random_int(2, 8)))->map(fn (): array => [
                    'ip_address' => fake()->ipv4(),
                    'user_agent' => fake()->userAgent(),
                ])->all()
            );
        }
    }
}
