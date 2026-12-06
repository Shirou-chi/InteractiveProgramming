// Module: Shared | Owner: whole team | Main JS entry: Bootstrap + icons + status strip countdown
import 'bootstrap-icons/font/bootstrap-icons.css';
import * as bootstrap from 'bootstrap';

// Make Bootstrap available to small page scripts, e.g. new bootstrap.Modal(...)
// (wrap those scripts in document.addEventListener('DOMContentLoaded', ...)).
window.bootstrap = bootstrap;

// Countdown chip in the status strip: counts down to the next 21:30 slot release.
// Any element with data-countdown="21:30" is updated every second as HH:MM:SS.
document.querySelectorAll('[data-countdown]').forEach((chip) => {
    const [hour, minute] = chip.dataset.countdown.split(':').map(Number);
    const pad = (n) => String(n).padStart(2, '0');

    function tick() {
        const now = new Date();
        const target = new Date(now);
        target.setHours(hour, minute, 0, 0);
        if (target <= now) {
            target.setDate(target.getDate() + 1); // already past today, so count to tomorrow
        }
        const seconds = Math.floor((target - now) / 1000);
        chip.textContent = pad(Math.floor(seconds / 3600)) + ':' + pad(Math.floor(seconds / 60) % 60) + ':' + pad(seconds % 60);
    }

    tick();
    setInterval(tick, 1000);
});
