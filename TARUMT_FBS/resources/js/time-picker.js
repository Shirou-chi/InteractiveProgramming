// Author: TAR UMT FBS team (M1-M4)
import { Dropdown } from 'bootstrap';

const pad = (number) => String(number).padStart(2, '0');

function clock(time) {
    const hour = Number(time.slice(0, 2));
    return (hour % 12 || 12) + ':' + time.slice(3, 5) + (hour < 12 ? ' AM' : ' PM');
}

function setupTimePicker(picker) {
    const toggle = picker.querySelector('.form-dropdown-toggle');
    const menu = picker.querySelector('.picker-menu');
    const input = picker.querySelector('.picker-value');
    const text = toggle.querySelector('.form-dropdown-text');
    const isVenue = picker.dataset.mode === 'venue';

    function show(value) {
        input.value = value;
        text.textContent = value === '' ? 'Pick a time' : isVenue ? clock(value) : value;
        text.classList.toggle('text-body-secondary', value === '');
        menu.querySelectorAll('.dropdown-item').forEach((item) => {
            const picked = isVenue ? item.dataset.value === value : item.dataset.hour === value.slice(0, 2) || item.dataset.minute === value.slice(3, 5);
            item.classList.toggle('active', picked);
            item.setAttribute('aria-current', String(picked));
        });
    }

    function save(value) {
        show(value);
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function fillHours() {
        const { opens, closes } = picker.dataset;
        const isEnd = 'end' in picker.dataset;
        const hours = [];
        for (let hour = 0; hour < 24; hour++) {
            const time = pad(hour) + ':00';
            if (isEnd ? time > opens && time <= closes : time >= opens && time < closes) {
                hours.push(time);
            }
        }
        menu.querySelector('.picker-column').innerHTML = hours
            .map((time) => '<li><button type="button" class="dropdown-item" data-value="' + time + '" aria-current="false">' + clock(time) + ' <i class="bi bi-check-lg" aria-hidden="true"></i></button></li>')
            .join('');
        if (hours.includes(input.value)) {
            show(input.value);
        } else {
            save((isEnd ? hours[hours.length - 1] : hours[0]) || '');
        }
    }

    menu.addEventListener('click', (event) => {
        const item = event.target.closest('.dropdown-item');
        if (!item) {
            return;
        }
        if (isVenue) {
            save(item.dataset.value);
            toggle.focus();
            return;
        }
        const current = /^\d{2}:\d{2}$/.test(input.value) ? input.value : '00:00';
        save((item.dataset.hour || current.slice(0, 2)) + ':' + (item.dataset.minute || current.slice(3)));
        if (item.dataset.minute) {
            Dropdown.getOrCreateInstance(toggle).hide();
            toggle.focus();
        }
    });

    toggle.addEventListener('shown.bs.dropdown', () => {
        menu.querySelectorAll('.dropdown-item.active').forEach((item) => item.scrollIntoView({ block: 'nearest' }));
    });

    if (isVenue) {
        picker.addEventListener('hours-change', (event) => {
            picker.dataset.opens = event.detail.opens;
            picker.dataset.closes = event.detail.closes;
            fillHours();
        });
    }
}

export function initTimePickers(root = document) {
    root.querySelectorAll('[data-time-picker]:not([data-ready])').forEach((picker) => {
        picker.dataset.ready = '';
        setupTimePicker(picker);
    });

    root.querySelectorAll('[data-hour-range]:not([data-ready])').forEach((picker) => {
        picker.dataset.ready = '';
        const text = picker.querySelector('.form-dropdown-text');
        const fromInput = picker.querySelector('[data-hour-input="from"]');
        const toInput = picker.querySelector('[data-hour-input="to"]');

        picker.querySelector('.picker-menu').addEventListener('click', (event) => {
            const item = event.target.closest('[data-hour]');
            if (!item) {
                return;
            }
            const column = item.closest('[data-hour-column]');
            column.querySelectorAll('[data-hour]').forEach((other) => {
                other.classList.toggle('active', other === item);
                other.setAttribute('aria-current', other === item ? 'true' : 'false');
            });
            picker.querySelector('[data-hour-input="' + column.dataset.hourColumn + '"]').value = item.dataset.hour;

            if (fromInput.value === '' && toInput.value === '') {
                text.textContent = 'Any time';
            } else {
                text.textContent = (fromInput.value === '' ? '00' : pad(fromInput.value)) + ':00 – ' + (toInput.value === '' ? '24' : pad(toInput.value)) + ':00';
            }
        });
    });
}
