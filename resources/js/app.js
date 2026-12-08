import './bootstrap';

import confetti from 'canvas-confetti';

/* ---------- Sound ---------- */
let soundOn = localStorage.getItem('raffleSound') !== 'off';
let audioCtx = null;
const fanfare = new Audio('/sounds/winner.mp3');
fanfare.preload = 'auto';

function ctx() {
    if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    if (audioCtx.state === 'suspended') audioCtx.resume();
    return audioCtx;
}

// Short "tick" for each name that flashes by, a little higher each time.
let tickCount = 0;
function tick() {
    if (!soundOn) return;
    const c = ctx(), t = c.currentTime;
    const osc = c.createOscillator(), gain = c.createGain();
    osc.type = 'triangle';
    osc.frequency.value = 520 + Math.min(tickCount++, 30) * 18;
    gain.gain.setValueAtTime(0.18, t);
    gain.gain.exponentialRampToValueAtTime(0.001, t + 0.06);
    osc.connect(gain).connect(c.destination);
    osc.start(t);
    osc.stop(t + 0.07);
}

// Low drum roll under the spin.
let roll = null;
function startRoll() {
    if (!soundOn) return;
    const c = ctx();
    const buffer = c.createBuffer(1, c.sampleRate * 0.5, c.sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < data.length; i++) data[i] = (Math.random() * 2 - 1) * (0.5 + 0.5 * Math.sin(i / 180));
    const src = c.createBufferSource(), filter = c.createBiquadFilter(), gain = c.createGain();
    src.buffer = buffer; src.loop = true;
    filter.type = 'lowpass'; filter.frequency.value = 380;
    gain.gain.setValueAtTime(0.0001, c.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.35, c.currentTime + 2.8);
    src.connect(filter).connect(gain).connect(c.destination);
    src.start();
    roll = { src, gain };
}
function stopRoll() {
    if (!roll) return;
    const c = ctx();
    roll.gain.gain.cancelScheduledValues(c.currentTime);
    roll.gain.gain.setValueAtTime(roll.gain.gain.value, c.currentTime);
    roll.gain.gain.exponentialRampToValueAtTime(0.0001, c.currentTime + 0.15);
    roll.src.stop(c.currentTime + 0.2);
    roll = null;
}

window.raffleToggleSound = () => {
    soundOn = !soundOn;
    localStorage.setItem('raffleSound', soundOn ? 'on' : 'off');
    updateSoundLabel();
};
function updateSoundLabel() {
    const el = document.getElementById('sound-toggle');
    if (el) el.textContent = 'Sound: ' + (soundOn ? 'on' : 'off');
}

/* ---------- Fullscreen ---------- */
window.raffleFullscreen = () => {
    if (document.fullscreenElement) document.exitFullscreen();
    else document.documentElement.requestFullscreen?.();
};
document.addEventListener('keydown', (e) => {
    if ((e.key === 'f' || e.key === 'F') && !['INPUT', 'SELECT', 'TEXTAREA'].includes(e.target.tagName)) {
        window.raffleFullscreen();
    }
});

/* ---------- Spin / reveal ---------- */
let spinning = false;
let observer = null;

function setStage(state) {
    const stage = document.getElementById('raffle-stage');
    if (!stage) return;
    stage.classList.toggle('is-spinning', state === 'spin');
    stage.classList.toggle('is-winner', state === 'winner');
}

function startSpin() {
    if (spinning) return;
    spinning = true;
    tickCount = 0;
    setStage('spin');
    startRoll();
    const box = document.getElementById('winner-box');
    if (box) {
        observer = new MutationObserver(() => {
            tick();
            box.classList.remove('name-pop');
            void box.offsetWidth; // restart the pop animation
            box.classList.add('name-pop');
        });
        observer.observe(box, { childList: true, characterData: true, subtree: true });
    }
}

function endSpin() {
    if (!spinning) return;
    spinning = false;
    observer?.disconnect();
    observer = null;
    stopRoll();
    setStage(null);
}

function celebrate() {
    setStage('winner');
    if (soundOn) {
        fanfare.currentTime = 0;
        fanfare.play().catch(() => {});
    }
    const end = Date.now() + 3500;
    const colors = ['#ffd700', '#ff3b3b', '#ffffff', '#29b6f6', '#66bb6a'];
    confetti({ particleCount: 180, spread: 100, startVelocity: 55, origin: { y: 0.55 }, colors });
    (function frame() {
        confetti({ particleCount: 6, angle: 60, spread: 60, origin: { x: 0, y: 0.75 }, colors });
        confetti({ particleCount: 6, angle: 120, spread: 60, origin: { x: 1, y: 0.75 }, colors });
        if (Date.now() < end) requestAnimationFrame(frame);
    })();
    setTimeout(() => confetti({ particleCount: 120, spread: 160, startVelocity: 35, origin: { y: 0.35 }, colors, shapes: ['star'] }), 900);
}

function setupRaffleHooks() {
    Livewire.hook('commit', ({ commit, succeed, fail }) => {
        if (!commit.calls?.some((c) => c.method === 'raffle')) return;
        ctx(); // unlock audio on the button click
        startSpin();
        succeed(() => endSpin());
        fail(() => endSpin());
    });

    Livewire.on('raffle-winner-drawn', () => {
        endSpin();
        // Wait one frame so the final name is on screen before the celebration.
        requestAnimationFrame(celebrate);
    });
}

if (window.Livewire) setupRaffleHooks();
else document.addEventListener('livewire:init', setupRaffleHooks);

document.addEventListener('DOMContentLoaded', updateSoundLabel);
document.addEventListener('livewire:navigated', updateSoundLabel);
