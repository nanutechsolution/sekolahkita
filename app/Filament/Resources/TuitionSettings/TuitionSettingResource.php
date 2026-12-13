<?php

namespace App\Filament\Resources\TuitionSettings;

use App\Filament\Resources\TuitionSettings\Pages\ManageTuitionSettings;
use App\Models\TuitionSetting;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TuitionSettingResource extends Resource
{
    protected static ?string $model = TuitionSetting::class;

    protected static ?string $navigationLabel = 'Tarif SPP';

    protected static ?string $modelLabel = 'Tarif SPP';

    protected static ?string $pluralModelLabel = 'Tarif SPP';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('foundation_id')->relationship('foundation', 'name'),
                Select::make('school_id')
                    ->relationship('school', 'name')
                    ->required(),
                Select::make('class_id')->relationship('schoolClass', 'name'),
                Select::make('academic_year_id')
                    ->relationship('academicYear', 'name'),
                TextInput::make('name')
                    ->required()
                    ->default('SPP'),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                TextInput::make('due_day')
                    ->required()
                    ->numeric()
                    ->default(10),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('foundation_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('school.name')
                    ->searchable(),
                TextColumn::make('class_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('academicYear.name')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('amount')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('due_day')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTuitionSettings::route('/'),
        ];
    }
}
