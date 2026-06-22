<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Filament\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;
use Webkernel\Component\AccessControl\Filament\Resources\PermissionResource\Pages\ListPermissions;
use Webkernel\Component\AccessControl\Models\Permission;

class PermissionResource extends Resource
{
    protected static ?string $model = Permission::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedKey;

    protected static string | UnitEnum | null $navigationGroup = 'Access Control';

    protected static ?int $navigationSort = 2;

    #[\Override]
    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    #[\Override]
    public static function canCreate(): bool
    {
        return false;
    }

    #[\Override]
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->wrap(),
                TextColumn::make('guard_name')->badge(),
                TextColumn::make('roles_count')
                    ->counts('roles')
                    ->label('Roles'),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('scope')
                    ->options([
                        'filament' => 'Filament surfaces',
                        'module' => 'Module permissions',
                    ])
                    ->query(function ($query, array $data) {
                        $value = $data['value'] ?? null;

                        if ($value === 'filament') {
                            return $query->where('name', 'like', 'filament.%');
                        }

                        if ($value === 'module') {
                            return $query->where('name', 'like', '%::%');
                        }

                        return $query;
                    }),
            ]);
    }

    #[\Override]
    public static function getPages(): array
    {
        return [
            'index' => ListPermissions::route('/'),
        ];
    }
}
