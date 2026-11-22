<?php

namespace App\Filament\Resources\Campuses\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CampusesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('memberships'))
            ->columns([
                TextColumn::make('short_name')->label('Campus')->description(fn ($record) => $record->name)->searchable(['short_name', 'name']),
                TextColumn::make('city')->searchable(),
                TextColumn::make('emailDomains.domain')->label('Email domains')->badge(),
                TextColumn::make('memberships_count')->label('Students')->numeric()->sortable(),
                IconColumn::make('is_active')->label('Open')->boolean(),
            ])
            ->defaultSort('short_name')
            ->recordActions([EditAction::make()]);
    }
}
