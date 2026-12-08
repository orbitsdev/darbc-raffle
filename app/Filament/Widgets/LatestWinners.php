<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Dashboard;
use App\Models\Winner;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestWinners extends BaseWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Latest winners';

    protected int | string | array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $eventId = Dashboard::activeEvent()?->id ?? 0;

        return $table
            ->query(Winner::forEvent($eventId)->with('member', 'prize'))
            ->defaultSort('created_at', 'desc')
            ->poll('5s')
            ->paginated([10])
            ->columns([
                TextColumn::make('member.darbc_id')->label('DARBC ID'),
                TextColumn::make('member.last_name')->label('Name')
                    ->formatStateUsing(fn (Winner $record) => $record->member?->full_name)->wrap(),
                TextColumn::make('prize.name')->label('Prize')->wrap(),
                TextColumn::make('created_at')->label('Time')->since(),
                TextColumn::make('forfeited_at')->label('')
                    ->formatStateUsing(fn ($state) => $state ? 'Absent' : null)
                    ->badge()->color('danger'),
            ]);
    }
}
