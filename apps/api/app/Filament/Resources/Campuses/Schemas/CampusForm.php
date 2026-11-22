<?php

namespace App\Filament\Resources\Campuses\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CampusForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Campus')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(255)->columnSpanFull(),
                TextInput::make('short_name')->required()->maxLength(30),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(40)
                    ->alphaDash()
                    ->unique(ignoreRecord: true)
                    ->helperText('Used in URLs. Avoid changing it after launch.'),
                TextInput::make('city')->required()->maxLength(80),
                TextInput::make('country')->required()->length(2)->default('GH'),
                TextInput::make('timezone')->required()->default('Africa/Accra'),
                Toggle::make('is_active')
                    ->label('Open for sign-ups')
                    ->helperText('Inactive campuses are hidden from the campus picker.'),
            ]),
            Section::make('Student email domains')
                ->description('A verified address on one of these domains marks a student as verified for this campus.')
                ->schema([
                    Repeater::make('emailDomains')
                        ->relationship()
                        ->hiddenLabel()
                        ->simple(
                            TextInput::make('domain')
                                ->required()
                                ->regex('/^[a-z0-9.-]+\.[a-z]{2,}$/i')
                                ->distinct()
                                ->unique(table: 'campus_email_domains', column: 'domain', ignoreRecord: true)
                                ->placeholder('st.example.edu.gh'),
                        )
                        ->addActionLabel('Add domain')
                        ->defaultItems(0),
                ]),
        ]);
    }
}
