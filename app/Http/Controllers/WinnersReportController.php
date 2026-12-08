<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Prize;
use App\Models\Winner;
use App\Exports\WinnersExport;
use Maatwebsite\Excel\Facades\Excel;

class WinnersReportController extends Controller
{
    public function __invoke(Event $event)
    {
        $prizes = Prize::where('event_id', $event->id)->orderBy('id')->get();

        $winners = Winner::forEvent($event->id)
            ->with('member', 'prize')
            ->orderBy('created_at')
            ->get();

        $valid = $winners->whereNull('forfeited_at')->groupBy('prize_id');
        $absent = $winners->whereNotNull('forfeited_at');

        $summary = $prizes->map(fn (Prize $p) => [
            'name' => $p->name,
            'drawn' => $valid->get($p->id, collect())->count(),
            'left' => $p->quantity,
        ]);

        return view('reports.winners', [
            'event' => $event,
            'prizes' => $prizes,
            'valid' => $valid,
            'absent' => $absent,
            'summary' => $summary,
            'generatedAt' => now()->timezone('Asia/Manila'),
        ]);
    }

    public function excel(Event $event)
    {
        $name = preg_replace('/[^A-Za-z0-9 _-]/', '', (string) $event->name) ?: 'Raffle';

        return Excel::download(new WinnersExport($event), $name . ' - Winners - ' . now()->timezone('Asia/Manila')->format('Y-m-d Hi') . '.xlsx');
    }
}
