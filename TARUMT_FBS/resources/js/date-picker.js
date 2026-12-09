import { Dropdown } from 'bootstrap';

const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const dayNames = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const pad = (number) => String(number).padStart(2, '0');
const toIso = (date) => date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());

export function parseIso(text) {
    const [year, month, day] = text.split('-').map(Number);
    return new Date(year, month - 1, day);
}

export function formatDate(text) {
    const date = parseIso(text);
    return dayNames[(date.getDay() + 6) % 7] + ' ' + date.getDate() + ' ' + monthNames[date.getMonth()].slice(0, 3) + ' ' + date.getFullYear();
}

function setupDatePicker(picker) {
    const toggle = picker.querySelector('.form-dropdown-toggle');
    const menu = picker.querySelector('.picker-menu');
    const input = picker.querySelector('.picker-value');
    const min = picker.dataset.min || '';
    const max = picker.dataset.max || '';
    const today = toIso(new Date());
    let shownMonth = new Date();
    let focused = today;

    const inRange = (date) => (!min || date >= min) && (!max || date <= max);

    function clamp(date) {
        if (min && date < min) return min;
        if (max && date > max) return max;
        return date;
    }

    menu.innerHTML =
        '<div class="picker-head">' +
        '<button type="button" class="btn btn-secondary btn-sm" data-step="-1" aria-label="Previous month"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>' +
        '<div class="picker-title" aria-live="polite"></div>' +
        '<button type="button" class="btn btn-secondary btn-sm" data-step="1" aria-label="Next month"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>' +
        '</div><div class="picker-grid" role="grid"></div>';

    const title = menu.querySelector('.picker-title');
    const grid = menu.querySelector('.picker-grid');
    const previous = menu.querySelector('[data-step="-1"]');
    const next = menu.querySelector('[data-step="1"]');

    function render() {
        const year = shownMonth.getFullYear();
        const month = shownMonth.getMonth();
        const dayCount = new Date(year, month + 1, 0).getDate();
        const blanks = (new Date(year, month, 1).getDay() + 6) % 7;

        title.textContent = monthNames[month] + ' ' + year;
        grid.setAttribute('aria-label', monthNames[month] + ' ' + year);
        previous.disabled = !!min && toIso(new Date(year, month, 0)) < min;
        next.disabled = !!max && toIso(new Date(year, month + 1, 1)) > max;

        const cells = dayNames.map((name) => '<span role="columnheader" class="picker-weekday" aria-label="' + name + '">' + name.slice(0, 2) + '</span>');
        for (let i = 0; i < blanks; i++) {
            cells.push('<span role="gridcell"></span>');
        }
        for (let day = 1; day <= dayCount; day++) {
            const date = year + '-' + pad(month + 1) + '-' + pad(day);
            cells.push(
                '<button type="button" role="gridcell" class="picker-day' + (date === today ? ' picker-today' : '') + '" data-date="' + date + '"' +
                ' tabindex="' + (date === focused ? 0 : -1) + '" aria-selected="' + (date === input.value) + '"' +
                (date === today ? ' aria-current="date"' : '') + (inRange(date) ? '' : ' disabled') + '>' + day + '</button>'
            );
        }

        let rows = '';
        for (let i = 0; i < cells.length; i += 7) {
            rows += '<div role="row" class="picker-row">' + cells.slice(i, i + 7).join('') + '</div>';
        }
        grid.innerHTML = rows;
    }

    function focusDay(date) {
        const target = parseIso(date);
        focused = date;
        if (target.getFullYear() !== shownMonth.getFullYear() || target.getMonth() !== shownMonth.getMonth()) {
            shownMonth = new Date(target.getFullYear(), target.getMonth(), 1);
        }
        render();
        grid.querySelector('[data-date="' + date + '"]').focus();
    }

    function addDays(date, days) {
        const result = parseIso(date);
        result.setDate(result.getDate() + days);
        return toIso(result);
    }

    function addMonths(date, months) {
        const result = parseIso(date);
        const day = result.getDate();
        result.setDate(1);
        result.setMonth(result.getMonth() + months);
        result.setDate(Math.min(day, new Date(result.getFullYear(), result.getMonth() + 1, 0).getDate()));
        return toIso(result);
    }

    function choose(date) {
        input.value = date;
        toggle.querySelector('.form-dropdown-text').textContent = formatDate(date);
        toggle.querySelector('.form-dropdown-text').classList.remove('text-body-secondary');
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        Dropdown.getOrCreateInstance(toggle).hide();
        toggle.focus();
    }

    toggle.addEventListener('show.bs.dropdown', () => {
        const start = /^\d{4}-\d{2}-\d{2}$/.test(input.value) ? input.value : today;
        focused = clamp(start);
        shownMonth = parseIso(focused);
        shownMonth.setDate(1);
        render();
    });

    toggle.addEventListener('shown.bs.dropdown', () => {
        grid.querySelector('[data-date="' + focused + '"]').focus();
    });

    menu.addEventListener('click', (event) => {
        const day = event.target.closest('.picker-day');
        const step = event.target.closest('[data-step]');
        if (day) {
            choose(day.dataset.date);
        } else if (step) {
            shownMonth = new Date(shownMonth.getFullYear(), shownMonth.getMonth() + Number(step.dataset.step), 1);
            focused = clamp(toIso(shownMonth));
            render();
            if (step.disabled) {
                grid.querySelector('[tabindex="0"]').focus();
            }
        }
    });

    menu.addEventListener('keydown', (event) => {
        const day = event.target.closest('.picker-day');
        const moves = { ArrowLeft: [addDays, -1], ArrowRight: [addDays, 1], ArrowUp: [addDays, -7], ArrowDown: [addDays, 7], PageUp: [addMonths, -1], PageDown: [addMonths, 1] };
        if (!day || !moves[event.key]) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        const [move, amount] = moves[event.key];
        focusDay(clamp(move(day.dataset.date, amount)));
    });
}

export function initDatePickers(root = document) {
    root.querySelectorAll('[data-date-picker]:not([data-ready])').forEach((picker) => {
        picker.dataset.ready = '';
        setupDatePicker(picker);
    });
}
