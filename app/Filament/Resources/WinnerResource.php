<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WinnerResource\Pages;
use App\Models\Prize;
use App\Models\Winner;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class WinnerResource extends Resource
{
    protected static ?string $model = Winner::class;

    protected static ?string $navigationIcon = 'heroicon-o-list-bullet';

    // Winners only come from the draw screen, so the draw stays fair and prize counts stay right.
    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('10s')
            ->columns([
                TextColumn::make('member.darbc_id')->label('DARBC ID')
                    ->searchable(),
                TextColumn::make('member.last_name')->label('Member')
                    ->formatStateUsing(fn (Winner $record) => $record->member?->full_name)
                    ->searchable(['first_name', 'last_name', 'middle_name']),
                TextColumn::make('prize.name')->label('Prize')
                    ->searchable(),
                TextColumn::make('created_at')->label('Drawn at')
                    ->dateTime('M j, Y g:i A', 'Asia/Manila')
                    ->sortable(),
                TextColumn::make('status')->label('Status')
                    ->state(fn (Winner $record) => $record->forfeited_at ? 'Absent - prize returned' : 'Won')
                    ->badge()
                    ->color(fn (string $state) => $state === 'Won' ? 'success' : 'danger'),
                TextColumn::make('prize.event.name')->label('Event')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('prize_id')->label('Prize')
                    ->options(fn () => Prize::orderBy('id')->pluck('name', 'id')),
                TernaryFilter::make('forfeited_at')->label('Status')
                    ->nullable()
                    ->trueLabel('Absent only')
                    ->falseLabel('Won only'),
            ])
            ->actions([
                Action::make('absent')
                    ->label('Absent - return prize')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('danger')
                    ->visible(fn (Winner $record) => $record->forfeited_at === null)
                    ->requiresConfirmation()
                    ->modalHeading('Winner is absent?')
                    ->modalDescription(fn (Winner $record) => 'The prize "' . $record->prize?->name . '" goes back to the draw. '
                        . $record->member?->full_name . ' stays recorded as absent and will not be drawn again.')
                    ->modalSubmitActionLabel('Yes, return the prize')
                    ->action(function (Winner $record) {
                        DB::transaction(function () use ($record) {
                            $winner = Winner::whereKey($record->id)->lockForUpdate()->first();
                            if ($winner && $winner->forfeited_at === null) {
                                $winner->update(['forfeited_at' => now()]);
                                Prize::whereKey($winner->prize_id)->increment('quantity');
                            }
                        });

                        Notification::make()->title('Prize returned to the draw')->success()->send();
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWinners::route('/'),
        ];
    }
}
