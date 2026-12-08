<?php

namespace App\Filament\Pages;

use App\Models\Event;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public static function activeEvent(): ?Event
    {
        return Event::where('is_active', true)->latest('id')->first();
    }

    public function getSubheading(): ?string
    {
        return static::activeEvent()?->name;
    }

    protected function getHeaderActions(): array
    {
        $event = static::activeEvent();

        return [
            Action::make('openDraw')
                ->label('Open Draw Screen')
                ->icon('heroicon-o-ticket')
                ->size('lg')
                ->visible((bool) $event)
                ->url($event ? route('raffle.draw', ['event_id' => $event->id]) : null)
                ->openUrlInNewTab(),
        ];
    }
}
