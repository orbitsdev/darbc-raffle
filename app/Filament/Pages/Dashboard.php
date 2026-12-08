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

    public static function exportActions(?\App\Models\Event $event): array
    {
        return [
            \Filament\Actions\Action::make('exportExcel')
                ->label('Export Excel')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->visible((bool) $event)
                ->url($event ? route('reports.winners.excel', ['event' => $event->id]) : null),
            \Filament\Actions\Action::make('exportPdf')
                ->label('Export PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->visible((bool) $event)
                ->url($event ? route('reports.winners', ['event' => $event->id, 'print' => 1]) : null)
                ->openUrlInNewTab(),
        ];
    }

    public function getSubheading(): ?string
    {
        $active = Event::where('is_active', true)->count();
        $event = static::activeEvent();

        if (! $event) {
            return 'No active event. Turn one on under Events.';
        }

        $text = 'Active event: ' . $event->name;
        if ($active > 1) {
            $text .= '  |  Warning: ' . $active . ' events are active. The dashboard shows the newest one; turn off the others under Events.';
        }

        return $text;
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
            Action::make('report')
                ->label('Winners Report')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->size('lg')
                ->visible((bool) $event)
                ->url($event ? route('reports.winners', ['event' => $event->id]) : null)
                ->openUrlInNewTab(),
            ...static::exportActions($event),
        ];
    }
}
