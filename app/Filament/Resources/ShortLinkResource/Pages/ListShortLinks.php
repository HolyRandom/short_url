<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShortLinkResource\Pages;

use App\Filament\Resources\ShortLinkResource;
use App\Filament\Widgets\LinkStatsOverview;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListShortLinks extends ListRecords
{
    protected static string $resource = ShortLinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Новая ссылка'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            LinkStatsOverview::class,
        ];
    }
}
