// Module: Shared | Owner: whole team | Main JS entry: Bootstrap + icons + status strip countdown + <x-dropdown> picker + slot picker + profile photo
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

// Profile photo (M1 1.01). Every avatar marked data-user-avatar="DW" (rail avatar + the big one on /profile)
// shows the member's own photo if they picked one, else the initials in that attribute.
// Prototype: the photo is kept in this browser only (localStorage). Backend: replace localStorage with a real
// upload (save the file in storage/app/public, keep its path in user.photo_path) and print the <img> from Blade.
const photoKey = 'fbs-user-photo';

function showUserPhoto(photo) {
    document.querySelectorAll('[data-user-avatar]').forEach((avatar) => {
        if (photo) {
            const img = document.createElement('img');
            img.src = photo;
            img.alt = '';
            avatar.replaceChildren(img);
        } else {
            avatar.textContent = avatar.dataset.userAvatar; // back to the initials
        }
    });
}

try {
    const savedPhoto = localStorage.getItem(photoKey);
    if (savedPhoto) {
        showUserPhoto(savedPhoto);
    }
} catch (error) {
    // localStorage is blocked (e.g. some private windows): keep the initials
}

// Upload / Remove on /profile: <input type="file" data-photo-input>, <button data-photo-remove>, <p data-photo-error>
const photoInput = document.querySelector('[data-photo-input]');
if (photoInput) {
    const photoError = document.querySelector('[data-photo-error]');

    photoInput.addEventListener('change', () => {
        const file = photoInput.files[0];
        photoInput.value = ''; // so picking the same file again still counts as a change
        if (!file) {
            return;
        }
        if (file.type !== 'image/jpeg' && file.type !== 'image/png') {
            photoError.textContent = 'Pick a JPG or PNG photo.';
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            photoError.textContent = 'That photo is over 2 MB. Pick a smaller one.';
            return;
        }
        photoError.textContent = '';

        // Read the file as a data URL (text), show it straight away, then keep it for the other pages
        const reader = new FileReader();
        reader.addEventListener('load', () => {
            showUserPhoto(reader.result);
            try {
                localStorage.setItem(photoKey, reader.result);
            } catch (error) {
                photoError.textContent = 'This browser could not keep the photo, so it only shows on this page.';
            }
        });
        reader.readAsDataURL(file);
    });

    document.querySelector('[data-photo-remove]').addEventListener('click', () => {
        try {
            localStorage.removeItem(photoKey);
        } catch (error) {
            // nothing was saved
        }
        photoError.textContent = '';
        showUserPhoto(null);
    });
}
