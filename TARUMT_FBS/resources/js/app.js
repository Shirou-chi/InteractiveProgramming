// Module: Shared | Owner: whole team | Main JS entry: Bootstrap + icons + status strip countdown + <x-dropdown> picker + slot picker
import 'bootstrap-icons/font/bootstrap-icons.css';
import * as bootstrap from 'bootstrap';

// Make Bootstrap available to small page scripts, e.g. new bootstrap.Modal(...)
// (wrap those scripts in document.addEventListener('DOMContentLoaded', ...)).
window.bootstrap = bootstrap;

// Countdown chip in the status strip: counts down to the next 21:30 slot release.
// Any element with data-countdown="21:30" is updated every second as HH:MM:SS.
// It uses the browser's own clock, so it assumes the browser is on Malaysia time (UTC+8), like the campus.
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

// Dropdown picker (<x-dropdown>): Bootstrap opens and closes the menu and handles the arrow keys.
// When an item is picked we: show its text on the button, put its value in the hidden input,
// move the selected mark (lime text + check) to it, and put focus back on the button.
document.querySelectorAll('.form-dropdown').forEach((dropdown) => {
    const button = dropdown.querySelector('.form-dropdown-toggle');
    const input = dropdown.querySelector('input[type="hidden"]');
    const items = dropdown.querySelectorAll('.dropdown-item');

    items.forEach((item) => {
        item.addEventListener('click', () => {
            items.forEach((other) => {
                other.classList.remove('active');
                other.setAttribute('aria-current', 'false');
            });
            item.classList.add('active');
            item.setAttribute('aria-current', 'true');
            button.querySelector('.form-dropdown-text').textContent = item.textContent.trim();
            input.value = item.dataset.value;
            button.focus();
        });
    });
});

// Slot picker: put data-slot-grid on the box around a grid of <x-slot-cell> buttons.
// Clicking a free (or shared) cell picks it: lime + check mark + aria-pressed. The old pick goes back to how it looked.
// Optional: data-slot-grid="#summary" also copies the picked time and the cell's data-text into that summary card
// (elements marked data-summary-time and data-summary-text).
document.querySelectorAll('[data-slot-grid]').forEach((grid) => {
    grid.addEventListener('click', (event) => {
        const slot = event.target.closest('.slot');
        if (!slot || slot.disabled || slot.classList.contains('slot-selected')) {
            return;
        }

        const old = grid.querySelector('.slot-selected');
        if (old) {
            old.className = old.dataset.before || 'slot slot-free'; // a cell picked when the page loaded was free
            old.querySelector('.bi-check-lg').remove();
            old.removeAttribute('aria-pressed');
        }

        slot.dataset.before = slot.className; // remember its look for when another cell is picked
        slot.className = 'slot slot-selected';
        slot.querySelector('.slot-time').insertAdjacentHTML('beforeend', ' <i class="bi bi-check-lg" aria-hidden="true"></i>');
        slot.setAttribute('aria-pressed', 'true');

        if (grid.dataset.slotGrid) {
            const summary = document.querySelector(grid.dataset.slotGrid);
            summary.querySelector('[data-summary-time]').textContent = slot.querySelector('.slot-time').textContent.trim();
            summary.querySelector('[data-summary-text]').textContent = slot.dataset.text;
        }
    });
});
