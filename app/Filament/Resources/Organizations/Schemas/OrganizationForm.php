<?php

namespace App\Filament\Resources\Organizations\Schemas;

use App\Enums\OrganizationType;
use App\Filament\Support\LimitedFileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class OrganizationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                LimitedFileUpload::configure(
                    SpatieMediaLibraryFileUpload::make('logo')->collection('logo')->image(),
                    5,
                ),
                Tabs::make('Translations')
                    ->tabs([
                        Tab::make('Română')->schema([
                            Textarea::make('description_ro'),
                        ]),
                        Tab::make('English')->schema([
                            Textarea::make('description_en'),
                        ]),
                    ])
                    ->columnSpanFull(),
                TextInput::make('city')
                    ->required(),
                Select::make('county_id')
                    ->relationship('county', 'name_ro')
                    ->searchable()
                    ->preload(),
                Select::make('organization_type')
                    ->options(OrganizationType::options())
                    ->required(),
                TagsInput::make('services'),
                TextInput::make('website')
                    ->url(),
                TextInput::make('hours'),
                Repeater::make('locations')
                    ->label(__('admin.fields.locations'))
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->schema([
                        TextInput::make('name')
                            ->label(__('admin.fields.location_name'))
                            ->helperText(__('admin.help.location_name')),
                        TextInput::make('address')
                            ->label(__('admin.fields.address')),
                        TagsInput::make('phones')
                            ->label(__('admin.fields.phones'))
                            ->placeholder(__('admin.help.add_with_enter')),
                        TagsInput::make('emails')
                            ->label(__('admin.fields.email_addresses'))
                            ->placeholder(__('admin.help.add_with_enter'))
                            ->nestedRecursiveRules(['email']),
                    ])
                    ->columns(2)
                    ->itemLabel(fn (array $state): ?string => $state['name'] ?: $state['address'] ?? null)
                    ->addActionLabel(__('admin.actions.add_location'))
                    ->collapsible()
                    ->defaultItems(1)
                    ->columnSpanFull(),
                Toggle::make('is_published')
                    ->required(),
            ]);
    }
}
