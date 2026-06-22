<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use UnitEnum;
use Webkernel\Component\AccessControl\Facades\AccessControl;

class DiscoveredSurfaces extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string | UnitEnum | null $navigationGroup = 'Access Control';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Discovered Filament Surfaces';

    protected string $view = 'access-control::pages.discovered-surfaces';

    public function mount(): void
    {
        AccessControl::sync();
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): Collection => $this->surfaceRecords())
            ->columns([
                TextColumn::make('panel_id')->label('Panel')->badge(),
                TextColumn::make('type')->badge(),
                TextColumn::make('label')->searchable(),
                TextColumn::make('class')->wrap()->searchable(),
                TextColumn::make('permissions')->wrap(),
            ])
            ->paginated([10, 25, 50]);
    }

    private function surfaceRecords(): Collection
    {
        $manifest = AccessControl::getManifest();
        $surfaces = is_array($manifest) ? ($manifest['surfaces'] ?? []) : [];

        return collect($surfaces)->map(function (array $surface, int $index): array {
            return [
                'id' => $index + 1,
                'panel_id' => $surface['panel_id'] ?? '',
                'type' => $surface['type'] ?? '',
                'label' => $surface['label'] ?? '',
                'class' => $surface['class'] ?? '',
                'permissions' => implode(', ', $surface['permissions'] ?? []),
            ];
        });
    }
}
