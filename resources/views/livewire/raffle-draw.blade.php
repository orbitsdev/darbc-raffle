<div id="raffle-stage" class="raffle-stage h-screen w-full relative overflow-hidden select-none"
     style="background: url('{{ asset('images/bg.png') }}') center/cover no-repeat;">
    <!-- Layers: dark overlay, rotating light rays, floating sparkles, spotlight -->
    <div class="absolute inset-0 bg-gradient-to-b from-black/30 via-black/10 to-black/70 z-0"></div>
    <div class="raffle-rays absolute z-0 pointer-events-none"></div>
    <div class="raffle-sparkles absolute inset-0 z-0 pointer-events-none">
        @for ($i = 0; $i < 28; $i++)
            <span style="left: {{ ($i * 37) % 100 }}%; animation-delay: -{{ ($i * 7) % 12 }}s; animation-duration: {{ 8 + ($i % 6) }}s; --s: {{ 0.5 + ($i % 4) * 0.35 }};"></span>
        @endfor
    </div>
    <div class="floating-names absolute inset-0 z-0 pointer-events-none overflow-hidden" wire:ignore>
        @foreach ($floatingNames as $i => $name)
            <span style="top: {{ 8 + ($i * 53) % 84 }}%; font-size: {{ 0.9 + ($i % 3) * 0.3 }}rem; animation-duration: {{ 28 + ($i * 7) % 25 }}s; animation-delay: -{{ ($i * 11) % 40 }}s;">{{ $name }}</span>
        @endforeach
    </div>
    <div class="raffle-spotlight absolute inset-0 z-0 pointer-events-none"></div>

    <!-- Header -->
    <header class="absolute top-0 inset-x-0 z-20 flex flex-col items-center pt-5">
        <div class="gold-text text-3xl md:text-5xl font-black tracking-wide uppercase text-center px-6">{{ $eventName }}</div>
        <div class="text-white/85 text-sm md:text-lg font-semibold tracking-[0.5em] uppercase mt-1">✦ Grand Raffle Draw ✦</div>
    </header>
    <div class="absolute top-4 right-4 z-30 flex gap-2" wire:ignore>
        <button type="button" onclick="window.raffleToggleRecent()" title="Show/hide latest winners (W)"
                class="op-icon rounded-full bg-black/40 text-white w-10 h-10 flex items-center justify-center">
            <i id="recent-toggle" class="fa-solid fa-eye"></i>
        </button>
        <button type="button" onclick="window.raffleToggleSound()" title="Sound on/off"
                class="op-icon rounded-full bg-black/40 text-white w-10 h-10 flex items-center justify-center">
            <i id="sound-toggle" class="fa-solid fa-volume-high"></i>
        </button>
        <button type="button" onclick="window.raffleFullscreen()" title="Fullscreen (F)"
                class="op-icon rounded-full bg-black/40 text-white w-10 h-10 flex items-center justify-center">
            <i class="fa-solid fa-expand"></i>
        </button>
    </div>

    <!-- Recent winners -->
    @if ($recentWinners->isNotEmpty())
        <aside class="recent-winners absolute right-4 top-28 z-20 w-72 hidden xl:block">
            <div class="text-yellow-300 font-bold uppercase tracking-widest text-xs mb-2"><i class="fa-solid fa-trophy mr-1"></i> Latest winners</div>
            <ul class="space-y-2">
                @foreach ($recentWinners as $w)
                    <li wire:key="rw-{{ $w->id }}" class="glass rounded-lg px-3 py-2 {{ $loop->first ? 'recent-new' : '' }}">
                        <div class="text-white font-bold text-sm leading-tight truncate">{{ $w->member?->full_name }}</div>
                        <div class="text-white/70 text-xs truncate">#{{ $w->member?->darbc_id }} · {{ $w->prize?->name }}</div>
                    </li>
                @endforeach
            </ul>
        </aside>
    @endif

    <!-- Center column -->
    <main class="relative z-10 h-full w-full flex flex-col items-center justify-center gap-6 px-6 pt-24 pb-44">

        <!-- Prize card -->
        <div class="prize-card glass rounded-2xl px-8 py-4 flex items-center gap-5 min-h-[5.5rem] {{ $selectedPrize ? '' : 'opacity-0' }}">
            @if ($selectedImage)
                <img src="{{ $selectedImage }}" alt="" class="h-20 w-20 object-contain rounded-xl bg-white/90 p-1">
            @else
                <div class="gift-icon h-16 w-16 rounded-xl flex items-center justify-center text-3xl"><i class="fa-solid fa-gift"></i></div>
            @endif
            <div class="text-left">
                <div class="text-yellow-300 uppercase tracking-[0.3em] text-xs md:text-sm font-bold">Now drawing</div>
                <div class="text-white text-2xl md:text-4xl font-extrabold leading-tight">{{ $selectedPrize?->name ?? '-' }}</div>
                @if ($selectedPrize)
                    <div class="prize-left mt-1 inline-block rounded-full bg-yellow-400 text-black text-xs md:text-sm font-bold px-3 py-0.5">{{ $selectedPrize->quantity }} left</div>
                @endif
            </div>
        </div>

        <!-- Winner marquee -->
        <div class="marquee-frame rounded-3xl p-[5px] max-w-[95vw]">
            <div class="marquee-bulbs rounded-3xl">
                <div id="winner-box" wire:stream="winner"
                     class="winner-box rounded-[1.3rem] min-h-36 flex items-center justify-center text-center text-5xl md:text-7xl font-black text-white px-12 py-8">
                    @if ($winner)
                        {{ $winner->fullname }}
                    @else
                        <span class="idle-text">Who's the lucky winner?</span>
                    @endif
                </div>
            </div>
        </div>

        @if ($winner)
            <div wire:loading.remove wire:target="raffle" class="winner-details glass rounded-2xl text-white px-10 py-4 text-center">
                <div class="text-3xl md:text-4xl font-black">DARBC ID: <span class="text-yellow-300">{{ $winner->darbc_id }}</span></div>
                @if ($wonPrizeName)
                    <div class="text-xl md:text-2xl mt-1 font-semibold"><i class="fa-solid fa-gift text-yellow-300 mr-1"></i> Wins {{ $wonPrizeName }}!</div>
                @endif
            </div>
        @endif
    </main>

    <!-- Controls -->
    <footer class="raffle-controls absolute bottom-0 inset-x-0 z-20 flex flex-col items-center gap-3 pb-6">
        <div class="flex items-center gap-3">
            <select id="prize" wire:model.live="prizeId" wire:loading.attr="disabled"
                    class="prize-select w-80 md:w-96 py-3 px-4 rounded-full text-center font-semibold">
                <option value="">Select a prize to draw…</option>
                @foreach ($prizes as $prize)
                    <option value="{{ $prize->id }}">{{ $prize->name }} ({{ $prize->quantity }} left)</option>
                @endforeach
            </select>

            <button id="raffle-button" wire:click="raffle" wire:loading.attr="disabled"
                    class="raffle-button rounded-full text-2xl md:text-3xl font-black uppercase tracking-wider px-12 py-3 disabled:cursor-not-allowed">
                <span wire:loading wire:target="raffle"><i class="fa-solid fa-dice fa-spin mr-2"></i>Drawing…</span>
                <span wire:loading.remove wire:target="raffle"><i class="fa-solid fa-star mr-2"></i>{{ $buttonMessage }}</span>
            </button>
        </div>

        <div class="text-white/85 text-base font-semibold">
            <i class="fa-solid fa-users mr-1 text-yellow-300"></i>{{ number_format($eligibleCount) }} members still in the draw · one prize per member
        </div>

        @if (session('error'))
            <div class="bg-red-600 text-white font-semibold px-4 py-2 rounded-full text-center shadow-lg">{{ session('error') }}</div>
        @endif
    </footer>
</div>
