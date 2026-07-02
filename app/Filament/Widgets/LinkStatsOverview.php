<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * Сводка на дашборде: ссылки текущего авторизованного пользователя и общее число переходов.
 *
 * Фильтрация по пользователю делегирована связям модели User ({@see User::shortLinks()} и
 * {@see User::clicks()}), поэтому здесь нет продублированных условий запроса.
 */
class LinkStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        /** @var User $user */
        $user = Auth::user();

        return [
            Stat::make('Ваши ссылки', (string) $user->shortLinks()->count())
                ->description('Созданные вами короткие ссылки')
                ->icon('heroicon-o-link')
                ->color('primary'),

            Stat::make('Всего переходов', (string) $user->clicks()->count())
                ->description('По всем вашим ссылкам')
                ->icon('heroicon-o-cursor-arrow-rays')
                ->color('success'),
        ];
    }
}
