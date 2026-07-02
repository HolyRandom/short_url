<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\ShortLinkResource\Pages;
use App\Filament\Resources\ShortLinkResource\RelationManagers\ClicksRelationManager;
use App\Models\ShortLink;
use App\Models\User;
use App\Rules\ValidDestinationUrl;
use App\ValueObjects\DestinationUrl;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ShortLinkResource extends Resource
{
    protected static ?string $model = ShortLink::class;

    protected static ?string $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationLabel = 'Мои ссылки';

    protected static ?string $modelLabel = 'ссылка';

    protected static ?string $pluralModelLabel = 'ссылки';

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('original_url')
                ->label('Ссылка на оригинал')
                ->helperText('Вставьте http/https адрес, который нужно сократить. Короткий код создаётся автоматически.')
                ->url()
                ->required()
                ->maxLength(DestinationUrl::MAX_LENGTH)
                ->rule(new ValidDestinationUrl)
                ->placeholder('https://example.com/очень/длинный/адрес')
                ->columnSpanFull(),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Информация о ссылке')
                ->schema([
                    Infolists\Components\TextEntry::make('code')
                        ->label('Короткая ссылка')
                        ->formatStateUsing(fn (ShortLink $record): string => $record->shortUrl())
                        ->copyable()
                        ->copyableState(fn (ShortLink $record): string => $record->shortUrl())
                        ->weight('bold'),
                    Infolists\Components\TextEntry::make('original_url')
                        ->label('Оригинальный URL')
                        ->url(fn (ShortLink $record): string => $record->original_url, shouldOpenInNewTab: true),
                    Infolists\Components\TextEntry::make('clicks_count')
                        ->label('Всего переходов')
                        ->state(fn (ShortLink $record): int => $record->clicks()->count())
                        ->badge()
                        ->color('success'),
                    Infolists\Components\TextEntry::make('created_at')
                        ->label('Создана')
                        ->dateTime('d.m.Y H:i'),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Короткая ссылка')
                    ->formatStateUsing(fn (ShortLink $record): string => $record->shortUrl())
                    ->copyable()
                    ->copyableState(fn (ShortLink $record): string => $record->shortUrl())
                    ->copyMessage('Короткая ссылка скопирована')
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('original_url')
                    ->label('Оригинальный URL')
                    ->limit(50)
                    ->tooltip(fn (ShortLink $record): string => $record->original_url)
                    ->url(fn (ShortLink $record): string => $record->original_url, shouldOpenInNewTab: true)
                    ->color('gray')
                    ->searchable(),
                Tables\Columns\TextColumn::make('clicks_count')
                    ->label('Переходы')
                    ->counts('clicks')
                    ->badge()
                    ->color('success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создана')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Пока нет ссылок')
            ->emptyStateDescription('Создайте первую короткую ссылку, чтобы начать отслеживать переходы.')
            ->emptyStateIcon('heroicon-o-link');
    }

    public static function getRelations(): array
    {
        return [
            ClicksRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShortLinks::route('/'),
            'create' => Pages\CreateShortLink::route('/create'),
            'view' => Pages\ViewShortLink::route('/{record}'),
        ];
    }

    /**
     * Ограничивает каждый запрос ссылками аутентифицированного пользователя,
     * чтобы пользователь никогда не смог показать в списке, просмотреть или
     * удалить ссылку, которая ему не принадлежит. Использует единый предикат
     * владения, заданный в {@see ShortLink::scopeOwnedBy()}.
     *
     * @return Builder<ShortLink>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var User $user */
        $user = Auth::user();

        return parent::getEloquentQuery()->ownedBy($user);
    }
}
