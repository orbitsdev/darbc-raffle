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

// Rising "whoosh" when the draw starts.
function whoosh() {
    if (!soundOn) return;
    const c = ctx(), t = c.currentTime;
    const buffer = c.createBuffer(1, c.sampleRate * 0.8, c.sampleRate);
    const d = buffer.getChannelData(0);
    for (let i = 0; i < d.length; i++) d[i] = Math.random() * 2 - 1;
    const src = c.createBufferSource(), f = c.createBiquadFilter(), g = c.createGain();
    src.buffer = buffer;
    f.type = 'bandpass'; f.Q.value = 2;
    f.frequency.setValueAtTime(300, t); f.frequency.exponentialRampToValueAtTime(3000, t + 0.7);
    g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.4, t + 0.3); g.gain.exponentialRampToValueAtTime(0.0001, t + 0.8);
    src.connect(f).connect(g).connect(c.destination);
    src.start(t);
}

// Brass-like "ta-da!" chord for the reveal.
function taDa(grand) {
    if (!soundOn) return;
    const c = ctx(), t = c.currentTime;
    const notes = [[523.25, 0], [659.25, 0], [783.99, 0], [1046.5, 0.16]];
    const master = c.createGain(); master.gain.value = grand ? 0.22 : 0.16;
    const lp = c.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 2600;
    master.connect(lp).connect(c.destination);
    // short pickup note, then the chord
    const hits = [[392, 0, 0.12], ...notes.map(([f, d]) => [f, 0.14 + d, grand ? 1.6 : 1.1])];
    hits.forEach(([freq, delay, len]) => {
        ['sawtooth', 'square'].forEach((type, k) => {
            const o = c.createOscillator(), g = c.createGain();
            o.type = type; o.frequency.value = freq * (k ? 1.003 : 1);
            g.gain.setValueAtTime(0.0001, t + delay);
            g.gain.exponentialRampToValueAtTime(k ? 0.3 : 0.5, t + delay + 0.03);
            g.gain.exponentialRampToValueAtTime(0.0001, t + delay + len);
            o.connect(g).connect(master);
            o.start(t + delay); o.stop(t + delay + len + 0.05);
        });
    });
    // cymbal
    const buf = c.createBuffer(1, c.sampleRate * 1.5, c.sampleRate), d = buf.getChannelData(0);
    for (let i = 0; i < d.length; i++) d[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / d.length, 3);
    const n = c.createBufferSource(), hp = c.createBiquadFilter(), ng = c.createGain();
    n.buffer = buf; hp.type = 'highpass'; hp.frequency.value = 5000; ng.gain.value = 0.25;
    n.connect(hp).connect(ng).connect(c.destination); n.start(t + 0.14);
}

window.raffleToggleSound = () => {
    soundOn = !soundOn;
    localStorage.setItem('raffleSound', soundOn ? 'on' : 'off');
    updateSoundLabel();
};
function updateSoundLabel() {
    const el = document.getElementById('sound-toggle');
    if (el) el.className = 'fa-solid ' + (soundOn ? 'fa-volume-high' : 'fa-volume-xmark');
}

/* ---------- Latest winners panel: show / hide ---------- */
function applyRecent() {
    const hidden = localStorage.getItem('raffleHideRecent') === '1';
    document.body.classList.toggle('hide-recent', hidden);
    const el = document.getElementById('recent-toggle');
    if (el) el.className = 'fa-solid ' + (hidden ? 'fa-eye-slash' : 'fa-eye');
}
window.raffleToggleRecent = () => {
    localStorage.setItem('raffleHideRecent', localStorage.getItem('raffleHideRecent') === '1' ? '0' : '1');
    applyRecent();
};

/* ---------- Fullscreen ---------- */
window.raffleFullscreen = () => {
    if (document.fullscreenElement) document.exitFullscreen();
    else document.documentElement.requestFullscreen?.();
};
document.addEventListener('keydown', (e) => {
    if (['INPUT', 'SELECT', 'TEXTAREA'].includes(e.target.tagName)) return;
    if (e.key === 'f' || e.key === 'F') window.raffleFullscreen();
    if (e.key === 'w' || e.key === 'W') window.raffleToggleRecent();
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
    whoosh();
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

function celebrate(grand = false) {
    setStage('winner');
    taDa(grand);
    if (soundOn) {
        fanfare.currentTime = 0;
        setTimeout(() => fanfare.play().catch(() => {}), 450);
    }
    const colors = ['#ffd700', '#ff3b3b', '#ffffff', '#29b6f6', '#66bb6a', '#ff80ab'];
    const duration = grand ? 9000 : 4500;
    const end = Date.now() + duration;

    // Big center burst + star shower
    confetti({ particleCount: grand ? 300 : 180, spread: 110, startVelocity: 60, origin: { y: 0.55 }, colors });
    setTimeout(() => confetti({ particleCount: 120, spread: 160, startVelocity: 35, origin: { y: 0.3 }, colors, shapes: ['star'], scalar: 1.4 }), 700);

    // Side cannons
    (function frame() {
        confetti({ particleCount: grand ? 9 : 5, angle: 60, spread: 60, origin: { x: 0, y: 0.8 }, colors });
        confetti({ particleCount: grand ? 9 : 5, angle: 120, spread: 60, origin: { x: 1, y: 0.8 }, colors });
        if (Date.now() < end - 1500) requestAnimationFrame(frame);
    })();

    // Fireworks bursting around the screen
    const fw = setInterval(() => {
        if (Date.now() > end) return clearInterval(fw);
        confetti({
            particleCount: 70, spread: 360, startVelocity: 28, ticks: 70, gravity: 0.9,
            origin: { x: 0.1 + Math.random() * 0.8, y: 0.1 + Math.random() * 0.4 },
            colors: [colors[Math.floor(Math.random() * colors.length)], '#ffffff'],
        });
    }, grand ? 280 : 450);
}

function setupRaffleHooks() {
    Livewire.hook('commit', ({ commit, succeed, fail }) => {
        if (!commit.calls?.some((c) => c.method === 'raffle')) return;
        ctx(); // unlock audio on the button click
        startSpin();
        succeed(() => { endSpin(); requestAnimationFrame(() => { updateSoundLabel(); applyRecent(); }); });
        fail(() => endSpin());
    });

    Livewire.on('raffle-winner-drawn', (event) => {
        endSpin();
        const grand = !!(event && (event.grand ?? event[0]?.grand));
        // Wait one frame so the final name is on screen before the celebration.
        requestAnimationFrame(() => celebrate(grand));
    });
}

if (window.Livewire) setupRaffleHooks();
else document.addEventListener('livewire:init', setupRaffleHooks);

document.addEventListener('DOMContentLoaded', () => { updateSoundLabel(); applyRecent(); });
document.addEventListener('livewire:navigated', updateSoundLabel);
