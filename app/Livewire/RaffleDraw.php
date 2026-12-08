<?php

namespace App\Livewire;

use App\Models\Event;
use App\Models\Member;
use App\Models\Prize;
use App\Models\Winner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

class RaffleDraw extends Component
{
    public ?Member $winner = null;
    public ?string $wonPrizeName = null;
    public string $buttonMessage = 'Start Raffle!';
    public $prizeId = null;
    public $eventId = null;
    public string $eventName = '';
    public bool $isRunning = false;

    #[Title('Raffle Draw')]
    public function mount($event_id = null)
    {
        // Only an existing, active event can be drawn.
        $event = Event::where('id', $event_id)->where('is_active', true)->first();
        abort_if(! $event, 404, 'This raffle event is not active.');

        $this->eventId = $event->id;
        $this->eventName = (string) $event->name;
    }

    /**
     * Members who can still win in this event: active, and not drawn before for ANY
     * prize of this event (absent winners included), so one prize per member.
     */
    protected function eligibleMembers(): Builder
    {
        return Member::query()
            ->where('status', true)
            ->whereDoesntHave('winners', fn (Builder $q) => $q->forEvent($this->eventId))
            // Left out of this event by the organizers.
            ->whereDoesntHave('drawExclusions', fn (Builder $q) => $q->where('event_id', $this->eventId));
    }

    public function render()
    {
        $prizes = Prize::where('event_id', $this->eventId)->where('quantity', '>', 0)->orderBy('id')->get();
        $selected = $this->prizeId ? Prize::where('event_id', $this->eventId)->find($this->prizeId) : null;

        return view('livewire.raffle-draw', [
            'prizes' => $prizes,
            'selectedPrize' => $selected,
            'selectedImage' => $selected?->getFirstMediaUrl('image') ?: null,
            'eligibleCount' => $this->eligibleMembers()->count(),
            // Names drifting in the background (display only).
            'floatingNames' => Member::where('status', true)->inRandomOrder()->limit(18)
                ->get(['first_name', 'last_name'])->map(fn ($m) => trim($m->first_name . ' ' . $m->last_name)),
            'recentWinners' => Winner::valid()->forEvent($this->eventId)->with('member', 'prize')
                ->latest('id')->limit(6)->get(),
        ]);
    }

    public function raffle(): void
    {
        $prize = $this->prizeId
            ? Prize::where('event_id', $this->eventId)->find($this->prizeId)
            : null;

        if (! $prize) {
            session()->flash('error', 'Please select a prize before starting the raffle.');
            return;
        }
        if ($prize->quantity <= 0) {
            session()->flash('error', 'The selected prize is out of stock.');
            return;
        }
        if (! $this->eligibleMembers()->exists()) {
            session()->flash('error', 'No eligible members left.');
            return;
        }

        $this->isRunning = true;

        // Spinning names are for show only: a random sample, not the real pick.
        $spinNames = $this->eligibleMembers()->inRandomOrder()->limit(40)
            ->get(['first_name', 'last_name'])
            ->map(fn ($m) => trim($m->first_name . ' ' . $m->last_name))
            ->all();

        // Suspense: fast at first, then slowing down for the last names (about 4.5 s).
        $delays = array_merge(array_fill(0, 22, 80), [110, 140, 180, 230, 290, 360, 440, 540]);
        foreach ($delays as $i => $ms) {
            $this->stream('winner', $spinNames[$i % count($spinNames)], true);
            usleep($ms * 1000);
        }

        // The real pick: one transaction, prize row locked so two screens
        // can never give away more items than there are.
        $winner = DB::transaction(function () use ($prize) {
            $prize = Prize::whereKey($prize->id)->lockForUpdate()->first();
            if (! $prize || $prize->quantity <= 0) {
                return null;
            }

            $pool = $this->eligibleMembers();
            $count = (clone $pool)->count();
            if ($count === 0) {
                return null;
            }

            // Every eligible member has the same chance: a cryptographically
            // secure random position in the list.
            $member = (clone $pool)->orderBy('id')->skip(random_int(0, $count - 1))->first();

            Winner::create(['member_id' => $member->id, 'prize_id' => $prize->id]);
            $prize->decrement('quantity');

            return $member;
        });

        $this->isRunning = false;

        if (! $winner) {
            session()->flash('error', 'Prize just ran out or no members left. Please choose again.');
            return;
        }

        $this->winner = $winner;
        $this->wonPrizeName = $prize->name;
        // Prize used up: clear the choice so the dropdown never shows one prize while another is selected.
        if (Prize::whereKey($prize->id)->value('quantity') <= 0) {
            $this->prizeId = null;
        }
        // Big prizes (only 1 or 2 in total) get a longer celebration.
        $totalOfPrize = $prize->quantity + Winner::valid()->where('prize_id', $prize->id)->count();
        $this->dispatch('raffle-winner-drawn', grand: $totalOfPrize <= 2);
        $this->buttonMessage = 'Draw Again!';
    }
}
