// Plays a short double beep when a screen asks for it.
// Browsers allow sound only after a tap, so the first tap anywhere switches it on.
// The hint keeps its space when hidden, so buttons do not move under your finger.
let audio;
document.addEventListener('pointerdown', () => {
  audio ??= new (window.AudioContext || window.webkitAudioContext)();
  audio.resume();
  document.querySelectorAll('[data-sound-hint]').forEach((el) => { el.style.visibility = 'hidden'; });
});

window.addEventListener('pos-sound', () => {
  if (!audio) return;
  [0, 0.25].forEach((delay) => {
    const tone = audio.createOscillator();
    const volume = audio.createGain();
    tone.frequency.value = 880;
    volume.gain.setValueAtTime(0.35, audio.currentTime + delay);
    volume.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + delay + 0.2);
    tone.connect(volume).connect(audio.destination);
    tone.start(audio.currentTime + delay);
    tone.stop(audio.currentTime + delay + 0.2);
  });
});

// Clock in the top bar.
const showTime = () => document.querySelectorAll('[data-clock]').forEach((el) => {
  el.textContent = new Date().toLocaleString('en-IN', { weekday: 'short', day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });
});
document.addEventListener('DOMContentLoaded', showTime);
setInterval(showTime, 10000);

// Number keys on the payment screen. Typing on a keyboard works too.
document.addEventListener('alpine:init', () => {
  window.Alpine.data('keypad', () => ({
    set(value) {
      this.$wire.cashGiven = value;
      clearTimeout(this.timer);
      this.timer = setTimeout(() => this.$wire.$refresh(), 350);
    },
    press(key) {
      const now = String(this.$wire.cashGiven ?? '');
      const next = now + key;
      if (/^\d{0,7}(\.\d{0,2})?$/.test(next)) this.set(next === '.' ? '0.' : next);
    },
    add(note) { this.set(String((parseFloat(this.$wire.cashGiven) || 0) + note)); },
    erase() { this.set(String(this.$wire.cashGiven ?? '').slice(0, -1)); },
  }));
});
