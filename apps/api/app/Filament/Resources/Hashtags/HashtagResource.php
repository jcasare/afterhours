<?php

namespace App\Filament\Resources\Hashtags;

use App\Domains\Social\Models\Hashtag;
use App\Filament\Resources\Hashtags\Pages\ListHashtags;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** Staff hide abusive or spammy tags from trending, search and tag pages. Posts keep their text. */
class HashtagResource extends Resource
{
    protected static ?string $model = Hashtag::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHashtag;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display')->label('Tag')->prefix('#')->searchable(['tag']),
                TextColumn::make('posts_count')->label('Posts')->numeric()->sortable(),
                TextColumn::make('last_used_at')->label('Last used')->since()->sortable(),
                IconColumn::make('is_hidden')->label('Hidden')->boolean(),
            ])
            ->defaultSort('last_used_at', 'desc')
            ->filters([TernaryFilter::make('is_hidden')->label('Hidden')])
            ->recordActions([
                Action::make('toggle')
                    ->label(fn (Hashtag $h) => $h->is_hidden ? 'Show' : 'Hide')
                    ->color(fn (Hashtag $h) => $h->is_hidden ? 'gray' : 'danger')
                    ->requiresConfirmation()
                    ->action(fn (Hashtag $h) => $h->forceFill(['is_hidden' => ! $h->is_hidden])->save()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListHashtags::route('/')];
    }
}
