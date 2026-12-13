// Author: TAR UMT FBS team (M1-M4)
import 'bootstrap-icons/font/bootstrap-icons.css';
import * as bootstrap from 'bootstrap';
import './live-validate';
import './live-list';
import './header-search';
import { initDatePickers, initDateRanges } from './date-picker';
import { initTimePickers } from './time-picker';
import { live } from './live';

window.bootstrap = bootstrap;

document.querySelectorAll('[data-bs-toggle="popover"]').forEach((trigger) => new bootstrap.Popover(trigger));
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((trigger) => new bootstrap.Tooltip(trigger));

initDatePickers();
initDateRanges();
initTimePickers();

function initPasswordFields(root = document) {
root.querySelectorAll('input[type="password"]:not([data-password-initialized])').forEach((input) => {
    input.dataset.passwordInitialized = 'true';
    const field = document.createElement('div');
    field.className = 'password-field';
    input.before(field);
    field.append(input);

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'password-field-toggle';
    button.setAttribute('aria-controls', input.id);
    button.setAttribute('aria-pressed', 'false');

    const icon = document.createElement('i');
    icon.className = 'bi bi-eye';
    icon.setAttribute('aria-hidden', 'true');
    button.append(icon);
    field.append(button);

    const label = input.labels?.[0]?.textContent.trim().toLowerCase() || 'password';
    const updateLabel = (visible) => {
        const action = visible ? 'Hide' : 'Show';
        button.setAttribute('aria-label', `${action} ${label}`);
        button.title = `${action} ${label}`;
        button.setAttribute('aria-pressed', String(visible));
    };

    updateLabel(false);
    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        icon.classList.toggle('bi-eye', !visible);
        icon.classList.toggle('bi-eye-slash', visible);
        updateLabel(visible);
    });

    if (input.classList.contains('is-invalid')) {
        const feedback = field.nextElementSibling;
        if (feedback?.classList.contains('invalid-feedback')) feedback.classList.add('d-block');
    }
});
}

function initPasswordRequirements(root = document) {
root.querySelectorAll('[data-password-requirements]:not([data-password-initialized])').forEach((list) => {
    list.dataset.passwordInitialized = 'true';
    const input = document.getElementById(list.dataset.passwordInput);
    if (!input) return;

    const checks = {
        min: (value) => value.length >= 8,
        max: (value) => value.length <= 64,
        uppercase: (value) => /[A-Z]/.test(value),
    };

    function updateRequirements() {
        const value = input.value;
        const typed = value.length > 0;
        let allMet = true;
        list.querySelectorAll('[data-password-rule]').forEach((item) => {
            const met = checks[item.dataset.passwordRule](value);
            const icon = item.querySelector('.bi');

            allMet &&= met;

            item.dataset.met = typed ? String(met) : 'none';
            icon.classList.toggle('bi-dot', !typed);
            icon.classList.toggle('bi-check', typed && met);
            icon.classList.toggle('bi-x', typed && !met);
            item.querySelector('[data-password-rule-status]').textContent = typed ? (met ? 'Met: ' : 'Not met: ') : '';
        });

        const title = list.querySelector('[data-password-title]');
        title.dataset.met = typed ? String(allMet) : 'none';
        const message = typed && allMet
            ? 'Password meets all requirements.'
            : 'Please create a password that meets all requirements below.';
        if (title.textContent !== message) title.textContent = message;
    }

    input.addEventListener('input', updateRequirements);
    input.addEventListener('change', updateRequirements);
    updateRequirements();
});
}

initPasswordFields();
initPasswordRequirements();
document.addEventListener('fbs:content-updated', (event) => {
    initPasswordFields(event.target);
    initPasswordRequirements(event.target);
    initTimePickers(event.target);
});

document.querySelector('.admin-nav [aria-current="page"]')?.scrollIntoView({ block: 'nearest' });

document.querySelectorAll('[data-countdown]').forEach((chip) => {
    const [hour, minute] = chip.dataset.countdown.split(':').map(Number);
    const pad = (n) => String(n).padStart(2, '0');

    function tick() {
        const now = new Date();
        const target = new Date(now);
        target.setHours(hour, minute, 0, 0);
        if (target <= now) {
            target.setDate(target.getDate() + 1);
        }
        const seconds = Math.floor((target - now) / 1000);
        chip.textContent = pad(Math.floor(seconds / 3600)) + ':' + pad(Math.floor(seconds / 60) % 60) + ':' + pad(seconds % 60);
    }

    tick();
    setInterval(tick, 1000);
});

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
            button.querySelector('.form-dropdown-text').classList.remove('text-body-secondary');
            input.value = item.dataset.value;
            button.focus();
        });
    });
});

document.querySelectorAll('form[data-auto-filter]').forEach((form) => {
    const search = form.querySelector('input[name="search"]');
    let timer;

    search?.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => form.requestSubmit(), 300);
    });

    form.querySelectorAll('.form-dropdown .dropdown-menu').forEach((menu) => {
        menu.addEventListener('click', (event) => {
            if (event.target.closest('.dropdown-item')) {
                setTimeout(() => form.requestSubmit(), 0);
            }
        });
    });
});

document.querySelectorAll('[data-facility-photo-input]').forEach((input) => {
    const scope = input.closest('[data-facility-photo-scope]');
    const previews = scope?.querySelector('[data-facility-photo-previews]');
    const template = scope?.querySelector('template[data-facility-photo-template]');
    const message = scope?.querySelector('[data-facility-photo-error]');
    if (!scope || !previews || !template || !message) return;

    const maxPhotos = Number(input.dataset.facilityPhotoInput);
    const maxBytes = Number(input.dataset.maxBytes);
    const selectedFiles = [];
    const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const validExtensions = /\.(jpe?g|png|webp)$/i;

    function syncInput() {
        const transfer = new DataTransfer();
        selectedFiles.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
    }

    function renderPreviews() {
        previews.querySelectorAll('img').forEach((image) => {
            if (image.src.startsWith('blob:')) URL.revokeObjectURL(image.src);
        });
        previews.replaceChildren();

        selectedFiles.forEach((file, index) => {
            const card = template.content.firstElementChild.cloneNode(true);
            const button = card.querySelector('[data-facility-photo]');
            const image = card.querySelector('img');
            const coverLabel = card.querySelector('[data-facility-cover-label]');
            const removeButton = card.querySelector('[data-remove-facility-photo]');
            const alt = `Selected photo ${index + 1}: ${file.name}`;

            image.src = URL.createObjectURL(file);
            image.alt = alt;
            button.setAttribute('aria-label', `Enlarge ${alt}`);
            coverLabel.hidden = !(input.hasAttribute('data-first-photo-cover') && index === 0);
            coverLabel.textContent = 'Cover photo';
            removeButton.setAttribute('aria-label', `Remove selected photo ${index + 1}`);
            removeButton.addEventListener('click', () => {
                selectedFiles.splice(index, 1);
                syncInput();
                renderPreviews();
                message.textContent = '';
            });

            previews.append(card);
        });
    }

    input.addEventListener('change', () => {
        const issues = [];

        Array.from(input.files).forEach((file) => {
            if (file.size > maxBytes) {
                issues.push(`${file.name} is larger than 2 MB.`);
                return;
            }
            if ((file.type && !validTypes.includes(file.type)) || !validExtensions.test(file.name)) {
                issues.push(`${file.name} is not a JPG, PNG or WebP image.`);
                return;
            }
            if (selectedFiles.length >= maxPhotos) {
                issues.push(`You can add up to ${maxPhotos} photos in this upload.`);
                return;
            }

            const duplicate = selectedFiles.some((selected) => selected.name === file.name && selected.size === file.size && selected.lastModified === file.lastModified);
            if (!duplicate) selectedFiles.push(file);
        });

        syncInput();
        renderPreviews();
        message.textContent = issues.join(' ');
        input.classList.toggle('is-invalid', issues.length > 0);
        if (issues.length === 0) input.removeAttribute('aria-invalid');
    });
});

document.querySelectorAll('[data-facility-cover-input]').forEach((input) => {
    const scope = input.closest('[data-facility-photo-scope]');
    const preview = scope?.querySelector('[data-facility-cover-preview]');
    const thumbnail = preview?.querySelector('[data-facility-photo]');
    const image = preview?.querySelector('img');
    const remove = preview?.querySelector('[data-remove-facility-cover]');
    if (!preview || !thumbnail || !image || !remove) return;

    let previewUrl = null;
    input.addEventListener('change', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        const file = input.files?.[0];
        if (!file) {
            preview.classList.add('d-none');
            image.removeAttribute('src');
            previewUrl = null;
            return;
        }

        previewUrl = URL.createObjectURL(file);
        image.src = previewUrl;
        image.alt = `Selected replacement cover photo: ${file.name}`;
        thumbnail.setAttribute('aria-label', `Enlarge selected replacement cover photo: ${file.name}`);
        preview.classList.remove('d-none');
    });

    remove.addEventListener('click', () => {
        input.value = '';
        preview.classList.add('d-none');
        image.removeAttribute('src');
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        input.focus();
    });
});

document.querySelectorAll('.form-dropdown[data-filter-by]').forEach((dropdown) => {
    const source = document.getElementById(dropdown.dataset.filterBy).closest('.form-dropdown');
    const sourceInput = source.querySelector('input[type="hidden"]');
    const input = dropdown.querySelector('input[type="hidden"]');
    const text = dropdown.querySelector('.form-dropdown-text');

    function applyFilter() {
        let lostPick = false;
        dropdown.querySelectorAll('.dropdown-item[data-filter]').forEach((item) => {
            const hide = sourceInput.value !== '' && item.dataset.filter !== sourceInput.value;
            item.parentElement.hidden = hide;
            if (hide && item.classList.contains('active')) {
                item.classList.remove('active');
                item.setAttribute('aria-current', 'false');
                lostPick = true;
            }
        });
        if (!lostPick) {
            return;
        }
        const fallback = dropdown.querySelector('.dropdown-item:not([data-filter])');
        if (fallback) {
            fallback.classList.add('active');
            fallback.setAttribute('aria-current', 'true');
            input.value = fallback.dataset.value;
            text.textContent = fallback.textContent.trim();
        } else {
            input.value = '';
            text.textContent = dropdown.dataset.placeholder || '';
            text.classList.add('text-body-secondary');
        }
    }

    source.querySelector('.dropdown-menu').addEventListener('click', applyFilter);
    applyFilter();
});

const eventVenue = document.querySelector('.form-dropdown[data-event-venue]');

if (eventVenue) {
    const venueInput = eventVenue.querySelector('input[type="hidden"]');
    const venueMenu = eventVenue.querySelector('.dropdown-menu');
    const facilityMenu = document.getElementById('event-facility').closest('.form-dropdown').querySelector('.dropdown-menu');

    function showHours() {
        const picked = venueMenu.querySelector('.dropdown-item[data-value="' + venueInput.value + '"]');

        if (!picked || !picked.dataset.opens) {
            return;
        }

        document.querySelectorAll('[data-time-picker]').forEach((picker) => {
            picker.dispatchEvent(new CustomEvent('hours-change', { detail: { opens: picked.dataset.opens, closes: picked.dataset.closes } }));
        });
        document.querySelector('[data-hours-text]').textContent = picked.dataset.hoursText;
    }

    facilityMenu.addEventListener('click', () => {
        const first = venueMenu.querySelector('li:not([hidden]) .dropdown-item');

        if (!venueInput.value && first) {
            first.click();
        }
    });
    venueMenu.addEventListener('click', showHours);

    const form = eventVenue.closest('form');
    const estimate = form.querySelector('[data-event-estimate]');

    function showEstimate() {
        const picked = venueMenu.querySelector('.dropdown-item[data-value="' + venueInput.value + '"]');
        const date = form.elements.date.value;
        const endDate = form.elements.end_date.value || date;
        const hours = Number(form.elements.to.value.slice(0, 2)) - Number(form.elements.from.value.slice(0, 2));
        const first = new Date(date + 'T00:00:00');
        const days = Math.round((new Date(endDate + 'T00:00:00') - first) / 86400000) + 1;

        if (!picked || !/^\d{4}-\d{2}-\d{2}$/.test(date) || !/^\d{4}-\d{2}-\d{2}$/.test(endDate) || !(hours > 0) || !(days >= 1 && days <= 7)) {
            estimate.hidden = true;
            return;
        }

        let total = 0;
        for (let i = 0; i < days; i++) {
            const day = new Date(first.getFullYear(), first.getMonth(), first.getDate() + i).getDay();
            total += Number(day === 0 || day === 6 ? picked.dataset.rateWeekend : picked.dataset.rateWeekday) * hours;
        }
        const rate = total / (hours * days);

        estimate.querySelector('[data-estimate-total]').textContent = 'RM' + total.toFixed(2);
        estimate.querySelector('[data-estimate-hours]').textContent = days === 1 ? hours + ' h' : hours + ' h × ' + days + ' days = ' + hours * days + ' h';
        estimate.querySelector('[data-estimate-rate]').textContent = rate.toFixed(2);
        estimate.querySelector('[data-estimate-deposit]').textContent = 'RM' + (total / 2).toFixed(2);
        estimate.hidden = false;
    }

    form.addEventListener('input', showEstimate);
    form.addEventListener('change', showEstimate);
    venueMenu.addEventListener('click', showEstimate);
    showEstimate();
}

const firstInvalid = document.querySelector('[data-focus-error] .is-invalid');
if (firstInvalid) {
    const modal = firstInvalid.closest('.modal');
    if (modal) {
        modal.addEventListener('shown.bs.modal', () => firstInvalid.focus(), { once: true });
    } else {
        firstInvalid.focus();
    }
}

function unpickSlot(grid) {
    const old = grid.querySelector('.slot-selected');
    if (old) {
        old.className = old.dataset.before || 'slot slot-free';
        old.querySelector('.bi-check-lg').remove();
        old.removeAttribute('aria-pressed');
    }
}

function clearPick(grid) {
    unpickSlot(grid);
    const summary = document.querySelector(grid.dataset.slotGrid);
    summary.querySelector('[data-summary-time]').textContent = '--:--';
    summary.querySelector('[data-summary-text]').textContent = 'Pick a time';

    const link = summary.querySelector('[data-summary-link]');
    link.classList.add('disabled');
    link.setAttribute('aria-disabled', 'true');
    link.setAttribute('tabindex', '-1');
    link.removeAttribute('href');
}

document.querySelectorAll('[data-slot-grid]').forEach((grid) => {
    grid.addEventListener('click', (event) => {
        const slot = event.target.closest('.slot');
        if (!slot || slot.disabled || slot.tagName === 'A' || slot.classList.contains('slot-selected')) {
            return;
        }

        unpickSlot(grid);

        slot.dataset.before = slot.className;
        slot.className = 'slot slot-selected';
        slot.querySelector('.slot-time').insertAdjacentHTML('beforeend', ' <i class="bi bi-check-lg" aria-hidden="true"></i>');
        slot.setAttribute('aria-pressed', 'true');

        if (grid.dataset.slotGrid) {
            const summary = document.querySelector(grid.dataset.slotGrid);
            const time = slot.querySelector('.slot-time').textContent.trim();
            summary.querySelector('[data-summary-time]').textContent = time;
            summary.querySelector('[data-summary-text]').textContent = slot.dataset.label || slot.dataset.text;

            const link = summary.querySelector('[data-summary-link]');
            if (link) {
                link.href = link.dataset.summaryLink + '?date=' + encodeURIComponent(slot.dataset.text) + '&time=' + time;
                link.classList.remove('disabled');
                link.removeAttribute('aria-disabled');
                link.removeAttribute('tabindex');
            }
        }
    });
});

document.querySelectorAll('[data-day-target]').forEach((button) => {
    button.addEventListener('click', () => {
        if (button.getAttribute('aria-pressed') === 'true') {
            return;
        }
        const day = button.dataset.dayTarget;

        document.querySelectorAll('[data-day-target][aria-pressed]').forEach((dayButton) => {
            const isPicked = dayButton.dataset.dayTarget === day;
            dayButton.setAttribute('aria-pressed', isPicked ? 'true' : 'false');
            if (isPicked && dayButton !== button) {
                dayButton.focus();
            }
        });

        document.querySelectorAll('[data-day-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.dayPanel !== day;
        });

        const grid = document.querySelector('[data-slot-grid]');
        if (grid && grid.dataset.slotGrid) {
            clearPick(grid);
        }

        if (button.dataset.pickTime) {
            document.querySelector('[data-day-panel="' + day + '"] [data-time="' + button.dataset.pickTime + '"]').click();
        }

        const spotCard = document.querySelector('[data-spot-card]');
        if (spotCard) {
            document.querySelectorAll('input[name="session"]').forEach((radio) => {
                radio.checked = false;
            });
            spotCard.querySelector('[data-spot-text]').textContent = 'Pick a session';
            spotCard.querySelector('[data-spot-left]').hidden = true;
            spotCard.querySelector('[data-spot-book]').disabled = true;
        }
    });
});

function slotElement(old, cell) {
    const isLink = cell.href && cell.state !== 'free';
    const slot = document.createElement(isLink ? 'a' : 'button');
    ['text', 'label', 'time'].forEach((key) => {
        if (old.dataset[key] !== undefined) {
            slot.dataset[key] = old.dataset[key];
        }
    });
    slot.dataset.state = cell.state;
    slot.className = 'slot slot-' + cell.state + (isLink ? ' text-decoration-none' : '');
    if (isLink) {
        slot.href = cell.href;
        slot.setAttribute('aria-label', cell.time + ', ' + cell.label + '. See other times');
    } else {
        slot.type = 'button';
        slot.disabled = cell.state !== 'free';
    }

    const time = document.createElement('span');
    time.className = 'slot-time';
    time.textContent = cell.time + ' ';
    if (isLink) {
        time.insertAdjacentHTML('beforeend', '<i class="bi bi-arrow-right" aria-hidden="true"></i>');
    } else if (cell.state === 'unreleased') {
        time.insertAdjacentHTML('beforeend', '<i class="bi bi-lock" aria-hidden="true"></i>');
    }
    const label = document.createElement('span');
    label.className = 'slot-label';
    label.textContent = cell.label;
    slot.append(time, label);

    return slot;
}

function showSlots(grid, panel, data) {
    (data.cells || []).forEach((cell) => {
        const old = panel.querySelector('[data-time="' + cell.time + '"]');
        if (!old) {
            return;
        }
        if (old.dataset.state === cell.state) {
            const oldLabel = old.querySelector('.slot-label');
            if (oldLabel) {
                oldLabel.textContent = cell.label;
            }
            return;
        }
        if (old.classList.contains('slot-selected')) {
            clearPick(grid);
        }
        old.replaceWith(slotElement(old, cell));
    });

    const day = document.querySelector('[data-day-target="' + panel.dataset.dayPanel + '"] [data-day-status]');
    if (day) {
        day.textContent = data.status;
    }
}

const liveGrid = document.querySelector('[data-live-slots]');
if (liveGrid) {
    let stopSlots = null;

    function watchDay() {
        if (stopSlots) {
            stopSlots();
        }
        const panel = liveGrid.querySelector('[data-day-panel]:not([hidden])');
        if (panel) {
            stopSlots = live(liveGrid.dataset.liveSlots + '?date=' + panel.dataset.date, 30000, (data) => showSlots(liveGrid, panel, data));
        }
    }

    document.querySelectorAll('[data-day-target]').forEach((button) => button.addEventListener('click', watchDay));
    watchDay();
}

const liveSchedule = document.querySelector('[data-live-schedule]');
if (liveSchedule) {
    live(liveSchedule.dataset.liveSchedule, 30000, (data) => {
        (data.rows || []).forEach((row) => {
            row.cells.forEach((cell) => {
                const td = liveSchedule.querySelector('[data-unit="' + row.unitID + '"][data-hour="' + cell.hour + '"]');
                if (!td) {
                    return;
                }

                let text = 'Taken';
                let hidden = ' at ' + cell.hour + ': ' + cell.reason;
                const past = cell.reason === 'Past';
                if (past) {
                    text = 'Past';
                    hidden = ' at ' + cell.hour;
                } else if (cell.free) {
                    text = data.shared ? cell.spotsLeft + ' left' : 'Free';
                    hidden = ' at ' + cell.hour;
                } else if (cell.reason === 'Full') {
                    text = 'Full';
                    hidden = ' at ' + cell.hour;
                }

                td.className = 'm2-cell ' + (past ? 'm2-cell-past' : cell.free ? 'm2-cell-free' : 'm2-cell-taken');
                if (past) {
                    td.setAttribute('aria-disabled', 'true');
                } else {
                    td.removeAttribute('aria-disabled');
                }
                if (cell.free) {
                    td.removeAttribute('title');
                } else {
                    td.title = cell.reason;
                }

                const span = document.createElement('span');
                span.className = 'visually-hidden';
                span.textContent = hidden;
                td.replaceChildren(text, span);
            });
        });
    });
}

const liveBookings = document.querySelector('[data-live-bookings]');
if (liveBookings) {
    const tones = { confirmed: 'success', pending: 'warning', 'checked-in': 'primary', 'no-show': 'danger', cancelled: 'neutral' };

    live(liveBookings.dataset.liveBookings, 30000, (data) => {
        data.bookings.forEach((booking) => {
            document.querySelectorAll('[data-booking-status="' + booking.id + '"]').forEach((badge) => {
                badge.className = 'pill pill-' + (tones[booking.status] || 'neutral') + ' pill-dot';
                badge.textContent = booking.label;
            });
        });
    });
}

const liveToday = document.querySelector('[data-live-today]');
if (liveToday) {
    const scanPanel = document.getElementById('scan-panel');
    const codeInput = document.getElementById('booking-code');

    live(liveToday.dataset.liveToday + location.search, 30000, (data) => {
        const typing = document.activeElement === codeInput && codeInput.value !== '';
        if (!scanPanel.hidden || typing || document.querySelector('.modal.show')) {
            return;
        }
        liveToday.innerHTML = data.html;
    });
}

const livePending = document.querySelector('[data-live-pending]');
if (livePending) {
    live(livePending.dataset.livePending, 30000, (data) => {
        livePending.innerHTML = data.html;
        document.querySelectorAll('[data-pending-count]').forEach((count) => {
            count.textContent = data.count;
        });
    });
}

document.querySelectorAll('input[name="session"]').forEach((radio) => {
    radio.addEventListener('change', () => {
        const spotCard = document.querySelector('[data-spot-card]');
        const left = Number(radio.dataset.left);
        const leftLine = spotCard.querySelector('[data-spot-left]');

        spotCard.querySelector('[data-spot-text]').textContent = radio.dataset.name + ' · ' + radio.dataset.date + ' · ' + radio.dataset.time;
        spotCard.dataset.confirmTitle = 'Book ' + radio.dataset.date + ' · ' + radio.dataset.time + '?';
        leftLine.textContent = left + ' of ' + radio.dataset.max + ' spots left';
        leftLine.classList.toggle('text-warning', left <= 3);
        leftLine.hidden = false;
        spotCard.querySelector('[data-spot-book]').disabled = false;
    });
});

function photoKey(initials) {
    return 'profilePhoto:' + initials;
}

function showUserPhoto(initials, photo) {
    document.querySelectorAll('[data-user-avatar="' + initials + '"]').forEach((avatar) => {
        if (photo) {
            const img = document.createElement('img');
            img.src = photo;
            img.alt = '';
            avatar.replaceChildren(img);
        } else {
            avatar.textContent = initials;
        }
    });
}

document.querySelectorAll('[data-user-avatar]').forEach((avatar) => {
    try {
        const savedPhoto = localStorage.getItem(photoKey(avatar.dataset.userAvatar));
        if (savedPhoto) {
            showUserPhoto(avatar.dataset.userAvatar, savedPhoto);
        }
    } catch (error) {
    }
});

const photoInput = document.querySelector('[data-photo-input]');
if (photoInput) {
    const photoError = document.querySelector('[data-photo-error]');
    const user = photoInput.dataset.photoInput;

    photoInput.addEventListener('change', () => {
        const file = photoInput.files[0];
        photoInput.value = '';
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

        const reader = new FileReader();
        reader.addEventListener('load', () => {
            const test = new Image();
            test.addEventListener('load', () => {
                showUserPhoto(user, reader.result);
                try {
                    localStorage.setItem(photoKey(user), reader.result);
                } catch (error) {
                    photoError.textContent = 'This browser could not keep the photo, so it only shows on this page.';
                }
            });
            test.addEventListener('error', () => {
                photoError.textContent = 'That file is not a real JPG or PNG photo. Pick another one.';
            });
            test.src = reader.result;
        });
        reader.addEventListener('error', () => {
            photoError.textContent = 'Could not read that file. Try again or pick another one.';
        });
        reader.readAsDataURL(file);
    });

    document.querySelector('[data-photo-remove]').addEventListener('click', () => {
        try {
            localStorage.removeItem(photoKey(user));
        } catch (error) {
        }
        photoError.textContent = '';
        showUserPhoto(user, null);
    });
}

const lightQuery = window.matchMedia('(prefers-color-scheme: light)');
let themeChoice = 'system';
try {
    const savedChoice = localStorage.getItem('theme');
    if (savedChoice === 'light' || savedChoice === 'dark') {
        themeChoice = savedChoice;
    }
} catch (error) {
}

function showTheme() {
    let theme = themeChoice;
    if (theme === 'system') {
        theme = lightQuery.matches ? 'light' : 'dark';
    }
    if (document.documentElement.getAttribute('data-bs-theme') !== theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);
    }

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const nextTheme = theme === 'dark' ? 'light' : 'dark';
        button.setAttribute('aria-label', 'Switch to ' + nextTheme + ' mode');
    });

    document.querySelectorAll('[data-theme-choice]').forEach((radio) => {
        radio.checked = radio.value === themeChoice;
    });
}

function setThemeChoice(choice) {
    themeChoice = choice;
    try {
        if (choice === 'system') {
            localStorage.removeItem('theme');
        } else {
            localStorage.setItem('theme', choice);
        }
    } catch (error) {
    }
    showTheme();
}

document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const currentTheme = document.documentElement.getAttribute('data-bs-theme');
        setThemeChoice(currentTheme === 'dark' ? 'light' : 'dark');
    });
});

document.querySelectorAll('[data-theme-choice]').forEach((radio) => {
    radio.addEventListener('change', () => setThemeChoice(radio.value));
});

lightQuery.addEventListener('change', showTheme);
showTheme();

const confirmBox = document.querySelector('[data-confirm-modal]');
if (confirmBox) {
    const confirmModal = bootstrap.Modal.getOrCreateInstance(confirmBox);
    const okButton = confirmBox.querySelector('[data-confirm-ok]');
    let goAhead = null;

    function askFirst(trigger, go) {
        confirmBox.querySelector('[data-confirm-title]').textContent = trigger.dataset.confirmTitle || 'Are you sure?';
        confirmBox.querySelector('[data-confirm-text]').textContent = trigger.dataset.confirm;
        okButton.textContent = trigger.dataset.confirmOk || 'Continue';
        okButton.className = 'btn ' + (trigger.dataset.confirmOkClass || 'btn-primary');
        confirmBox.querySelector('[data-confirm-cancel]').textContent = trigger.dataset.confirmCancel || 'Go back';

        const meta = confirmBox.querySelector('[data-confirm-meta]');
        meta.textContent = trigger.dataset.confirmMeta || '';
        meta.hidden = !trigger.dataset.confirmMeta;

        const rows = confirmBox.querySelector('[data-confirm-rows]');
        const rowList = trigger.dataset.confirmRows ? JSON.parse(trigger.dataset.confirmRows) : [];
        rows.replaceChildren();
        rowList.forEach(([label, value]) => {
            const row = document.createElement('div');
            const term = document.createElement('dt');
            const detail = document.createElement('dd');
            term.textContent = label;
            detail.textContent = value;
            row.append(term, detail);
            rows.append(row);
        });
        rows.hidden = rowList.length === 0;
        goAhead = go;
        confirmModal.show();
    }

    okButton.addEventListener('click', () => {
        const go = goAhead;
        goAhead = null;
        confirmModal.hide();
        if (go) {
            go();
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.dataset.confirm || form.dataset.submitting) {
            return;
        }
        if (form.dataset.confirmed) {
            delete form.dataset.confirmed;
            return;
        }
        if (!form.checkValidity()) {
            return;
        }
        event.preventDefault();
        const submitter = event.submitter;
        askFirst(form, () => {
            form.dataset.confirmed = 'true';
            form.requestSubmit(submitter);
        });
    }, true);

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-confirm]');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }
        event.preventDefault();
        askFirst(link, () => {
            window.location.href = link.href;
        });
    });
}

function submitButtons(form) {
    return Array.from(form.elements).filter((element) => element.type === 'submit' || element.type === 'image');
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.hasAttribute('data-no-guard') || (form.getAttribute('method') || 'get').toLowerCase() !== 'post') {
        return;
    }
    if (form.dataset.submitting) {
        event.preventDefault();
        return;
    }
    if (event.defaultPrevented || !form.checkValidity()) {
        return;
    }

    const buttons = submitButtons(form);
    const submitter = event.submitter || buttons[0];
    if (submitter && submitter.name) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = submitter.name;
        input.value = submitter.value;
        input.dataset.guardInput = '';
        form.append(input);
    }

    buttons.forEach((button) => {
        if (!button.disabled) {
            button.disabled = true;
            button.dataset.guardDisabled = '';
        }
    });
    if (submitter) {
        const busyLabel = submitter.dataset.busyLabel || 'Please wait…';
        if (submitter.tagName === 'INPUT') {
            submitter.dataset.guardLabel = submitter.value;
            submitter.value = busyLabel;
        } else {
            submitter.dataset.guardLabel = submitter.innerHTML;
            submitter.textContent = busyLabel;
        }
    }
    form.dataset.submitting = 'true';
    form.setAttribute('aria-busy', 'true');
});

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }
    document.querySelectorAll('form[data-submitting]').forEach((form) => {
        form.querySelectorAll('[data-guard-input]').forEach((input) => input.remove());
        submitButtons(form).forEach((button) => {
            if (button.dataset.guardLabel !== undefined) {
                if (button.tagName === 'INPUT') {
                    button.value = button.dataset.guardLabel;
                } else {
                    button.innerHTML = button.dataset.guardLabel;
                }
                delete button.dataset.guardLabel;
            }
            if (button.dataset.guardDisabled !== undefined) {
                button.disabled = false;
                delete button.dataset.guardDisabled;
            }
        });
        delete form.dataset.submitting;
        form.removeAttribute('aria-busy');
    });
});

const tour = document.querySelector('[data-member-tour]');
if (tour) {
    const tourModal = bootstrap.Modal.getOrCreateInstance(tour);
    const steps = tour.querySelectorAll('[data-tour-step]');
    const dots = tour.querySelectorAll('[data-tour-dot]');
    const backButton = tour.querySelector('[data-tour-back]');
    const nextButton = tour.querySelector('[data-tour-next]');
    const lastStep = steps.length - 1;
    let currentStep = 0;

    function showStep(index) {
        currentStep = index;
        steps.forEach((step, i) => {
            step.hidden = i !== index;
        });
        dots.forEach((dot, i) => {
            dot.classList.toggle('text-primary', i === index);
            dot.classList.toggle('text-body-tertiary', i !== index);
        });
        tour.querySelector('[data-tour-count]').textContent = 'Step ' + (index + 1) + ' of ' + steps.length;
        tour.setAttribute('aria-labelledby', 'member-tour-title-' + (index + 1));
        if (index === 0 && document.activeElement === backButton) {
            nextButton.focus();
        }
        backButton.hidden = index === 0;
        nextButton.textContent = index === lastStep ? 'Done' : 'Next';
    }

    function rememberTourDone() {
        try {
            localStorage.setItem('fbs-tour-done', '1');
        } catch (error) {
        }
    }

    backButton.addEventListener('click', () => showStep(currentStep - 1));
    nextButton.addEventListener('click', () => {
        if (currentStep === lastStep) {
            tourModal.hide();
        } else {
            showStep(currentStep + 1);
        }
    });
    tour.querySelectorAll('[data-tour-link]').forEach((link) => link.addEventListener('click', rememberTourDone));
    tour.addEventListener('show.bs.modal', () => showStep(0));
    tour.addEventListener('hide.bs.modal', rememberTourDone);

    let tourDone = true;
    try {
        tourDone = localStorage.getItem('fbs-tour-done') !== null;
    } catch (error) {
    }
    if (tour.hasAttribute('data-tour-auto') && !tourDone) {
        tourModal.show();
    }
}

const bells = document.querySelectorAll('[data-live-bell]');
if (bells.length > 0) {
    live(bells[0].dataset.liveBell, 30000, (data) => {
        const unread = Number(data.unread) || 0;
        bells.forEach((bell) => {
            bell.setAttribute('aria-label', unread > 0 ? 'Notifications, ' + unread + ' unread' : 'Notifications');
            const dot = bell.querySelector('[data-bell-dot]');
            if (dot) {
                dot.hidden = unread === 0;
            }
        });
    });
}
