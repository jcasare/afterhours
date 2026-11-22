<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/** Staff profile: display name instead of Filament's default "name" column. MFA setup appears here. */
class EditProfile extends BaseEditProfile
{
    protected function getNameFormComponent(): Component
    {
        return TextInput::make('display_name')->label('Name')->required()->maxLength(60)->autofocus();
    }
}
