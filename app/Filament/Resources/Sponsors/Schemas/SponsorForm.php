<?php

namespace App\Filament\Resources\Sponsors\Schemas;

use App\Enums\SponsorPackage;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SponsorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Select::make('package')
                    ->options(SponsorPackage::class)
                    ->required(),
                TextInput::make('website')
                    ->url()
                    ->maxLength(255),
                Toggle::make('is_published')
                    ->label('Published')
                    ->helperText('Show this sponsor on the website.')
                    ->inline(false),
                Textarea::make('description')
                    ->helperText('Shown for Elite and Partner sponsors.')
                    ->rows(5)
                    ->columnSpanFull(),
                FileUpload::make('logo')
                    ->disk('public')
                    ->directory('sponsors')
                    ->image()
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])
                    ->maxSize(2048)
                    ->columnSpanFull(),
            ]);
    }
}
