<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Dashboard;
use App\Models\Member;
use App\Models\Prize;
use App\Models\Winner;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RaffleStats extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = '5s';

    protected function getStats(): array
    {
        $event = Dashboard::activeEvent();
        if (! $event) {
            return [Stat::make('No active event', '-')->description('Turn on an event under Events')];
        }

        $left = (int) Prize::where('event_id', $event->id)->sum('quantity');
        $won = Winner::valid()->forEvent($event->id)->count();
        $absent = Winner::whereNotNull('forfeited_at')->forEvent($event->id)->count();
        $total = $left + $won;
        $members = Member::where('status', true)->count();
        $excluded = \App\Models\DrawExclusion::where('event_id', $event->id)->count();
        $stillIn = Member::where('status', true)
            ->whereDoesntHave('winners', fn ($q) => $q->forEvent($event->id))
            ->whereDoesntHave('drawExclusions', fn ($q) => $q->where('event_id', $event->id))->count();

        return [
            Stat::make('Members still in the draw', number_format($stillIn))
                ->description(number_format($members) . ' active members' . ($excluded ? ' · ' . number_format($excluded) . ' excluded from this event' : ''))
                ->icon('heroicon-o-users')
                ->color('primary'),
            Stat::make('Winners drawn', number_format($won))
                ->description($absent ? $absent . ' absent, prize returned' : 'One prize per member')
                ->icon('heroicon-o-trophy')
                ->color('success'),
            Stat::make('Items left', number_format($left))
                ->description($total ? round($won / $total * 100) . '% of ' . number_format($total) . ' items given' : '')
                ->icon('heroicon-o-gift')
                ->color('warning'),
        ];
    }
}
