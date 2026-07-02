<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShortLinkResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Список переходов для одной короткой ссылки, доступный только для чтения.
 * Переходы фиксируются автоматически при перенаправлении, поэтому действия
 * создания, редактирования и удаления не предоставляются.
 */
class ClicksRelationManager extends RelationManager
{
    protected static string $relationship = 'clicks';

    protected static ?string $title = 'Переходы';

    protected static ?string $recordTitleAttribute = 'ip_address';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP-адрес')
                    ->searchable(),
                Tables\Columns\TextColumn::make('user_agent')
                    ->label('User-agent')
                    ->limit(60)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->toggleable()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Время перехода')
                    ->dateTime('d.m.Y H:i:s')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->emptyStateHeading('Переходов пока нет')
            ->emptyStateDescription('Переходы появятся здесь, как только кто-то перейдёт по короткой ссылке.')
            ->emptyStateIcon('heroicon-o-cursor-arrow-rays');
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
