<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Dashboard;
use App\Models\Prize;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PrizeProgress extends BaseWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Prizes';

    protected int | string | array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $eventId = Dashboard::activeEvent()?->id ?? 0;

        return $table
            ->query(Prize::where('event_id', $eventId)
                ->withCount(['winners as won_count' => fn ($q) => $q->whereNull('forfeited_at')]))
            ->defaultSort('id')
            ->poll('5s')
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label('Prize')->wrap(),
                TextColumn::make('won_count')->label('Drawn')
                    ->formatStateUsing(fn ($state, Prize $record) => $state . ' / ' . ($state + $record->quantity))
                    ->alignCenter(),
                TextColumn::make('quantity')->label('Left')
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'warning' : 'success')
                    ->formatStateUsing(fn ($state) => $state > 0 ? $state : 'Done')
                    ->alignCenter(),
            ]);
    }
}
