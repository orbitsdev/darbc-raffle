<div id="raffle-stage" class="raffle-stage flex flex-col items-center justify-center h-screen relative overflow-hidden"
     style="background: url('{{ asset('images/bg.png') }}') center/cover no-repeat;">
    <!-- Gradient Overlay -->
    <div class="absolute inset-0 bg-gradient-to-b from-black/20 to-black/60 z-0"></div>
    <div class="raffle-spotlight absolute inset-0 z-0 pointer-events-none"></div>

    <!-- Top bar: event name + fullscreen -->
    <div class="absolute top-0 inset-x-0 z-20 flex items-center justify-between px-8 py-5">
        <div class="text-white/90 text-2xl md:text-3xl font-extrabold tracking-wide drop-shadow">{{ $eventName }}</div>
        <button type="button" onclick="window.raffleFullscreen()" title="Fullscreen (F)"
                class="rounded-lg bg-black/40 hover:bg-black/60 text-white px-4 py-2 text-sm font-semibold">
            <i class="fa-solid fa-expand mr-1"></i> Fullscreen
        </button>
    </div>

    <!-- Main Content -->
    <div class="relative z-10 flex flex-col items-center h-full w-full">

        <!-- Prize being drawn -->
        <div class="absolute top-20 md:top-24 flex flex-col items-center text-center px-6">
            @if ($selectedPrize)
                <div class="text-yellow-300 uppercase tracking-[0.3em] text-sm md:text-base font-bold">Now drawing</div>
                <div class="text-white text-3xl md:text-5xl font-extrabold drop-shadow-lg mt-1">{{ $selectedPrize->name }}</div>
                @if ($selectedImage)
                    <img src="{{ $selectedImage }}" alt="" class="mt-3 h-28 md:h-36 object-contain rounded-xl bg-white/10 p-2 shadow-2xl">
                @endif
            @endif
        </div>

        <!-- Winner Display Centered -->
        <div class="absolute top-1/2 transform -translate-y-1/3 flex flex-col items-center justify-center text-center gap-4 w-full px-6">
            <div id="winner-box" wire:stream="winner"
                 class="winner-box rounded-2xl min-h-32 flex items-center justify-center text-5xl md:text-7xl font-extrabold text-white bg-black/55 shadow-2xl px-10 py-6 max-w-[95vw]">
                {{ $winner?->fullname ?? '🎉 Click the Raffle Button to Begin! 🎉' }}
            </div>
            @if ($winner)
                <div wire:loading.remove wire:target="raffle" class="winner-details rounded-xl bg-black/65 text-white px-8 py-4 shadow-2xl">
                    <div class="text-3xl md:text-4xl font-bold">DARBC ID: {{ $winner->darbc_id }}</div>
                    @if ($wonPrizeName)
                        <div class="text-xl md:text-2xl mt-1 text-yellow-300 font-semibold">
                            <i class="fa-solid fa-gift mr-1"></i> {{ $wonPrizeName }}
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <!-- Prize Selection and Button -->
        <div class="absolute bottom-10 flex flex-col items-center space-y-3">
            <label for="prize" class="text-white text-lg font-semibold">Select a Prize:</label>
            <select id="prize" wire:model.live="prizeId" wire:loading.attr="disabled"
                    class="w-80 p-3 bg-gray-800 text-white border-2 border-blue-500 rounded-lg focus:outline-none focus:ring focus:ring-blue-400 text-center">
                <option value="">Select a Prize</option>
                @foreach ($prizes as $prize)
                    <option value="{{ $prize->id }}">{{ $prize->name }} ({{ $prize->quantity }} left)</option>
                @endforeach
            </select>

            <button id="raffle-button" wire:click="raffle" wire:loading.attr="disabled"
                    class="raffle-button rounded-xl bg-blue-500 text-white text-2xl font-bold px-12 py-4 hover:bg-blue-600 disabled:opacity-60 disabled:cursor-not-allowed shadow-xl transition-all flex items-center justify-center space-x-2">
                <span wire:loading wire:target="raffle">
                    <span class="animate-spin border-4 border-white border-t-transparent rounded-full w-6 h-6 inline-block align-middle"></span>
                    <span class="align-middle">Drawing...</span>
                </span>
                <span wire:loading.remove wire:target="raffle">{{ $buttonMessage }}</span>
            </button>

            <div class="text-white/80 text-sm">
                {{ number_format($eligibleCount) }} members still in the draw (one prize per member)
                · <button type="button" onclick="window.raffleToggleSound()" class="underline" id="sound-toggle">Sound: on</button>
            </div>

            @if (session('error'))
                <div class="bg-red-500 text-white px-3 py-1 rounded text-center">{{ session('error') }}</div>
            @endif
        </div>
    </div>
</div>
