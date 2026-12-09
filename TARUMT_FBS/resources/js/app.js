import 'bootstrap-icons/font/bootstrap-icons.css';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

document.querySelectorAll('[data-facility-photo-scope]').forEach((scope) => {
    const viewer = scope.querySelector('[data-facility-photo-viewer]');
    const enlargedPhoto = viewer.querySelector('img');
    const label = viewer.querySelector('[data-facility-photo-label]');

    scope.addEventListener('click', (event) => {
        const thumbnail = event.target.closest('[data-facility-photo]');
        if (!thumbnail) return;

        const photo = thumbnail.querySelector('img');
        enlargedPhoto.src = photo.src;
        enlargedPhoto.alt = photo.alt;
        label.textContent = photo.alt;
        viewer.showModal();
    });

    viewer.querySelector('[data-facility-photo-close]').addEventListener('click', () => viewer.close());
    viewer.addEventListener('close', () => enlargedPhoto.removeAttribute('src'));
    viewer.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') event.stopPropagation();
    });

    const input = scope.querySelector('[data-facility-photo-input]');
    if (!input) return;

    const previews = scope.querySelector('[data-facility-photo-previews]');
    const template = scope.querySelector('[data-facility-photo-template]');
    const error = scope.querySelector('[data-facility-photo-error]');
    const coverInput = scope.querySelector('[data-facility-cover-input]');
    const firstPhotoCover = input.hasAttribute('data-first-photo-cover');
    const maxPhotos = Number(input.dataset.facilityPhotoInput);
    const maxBytes = Number(input.dataset.maxBytes);
    let selectedPhotos = [];
    let previewUrls = [];

    function syncFiles() {
        const transfer = new DataTransfer();
        for (const photo of selectedPhotos) transfer.items.add(photo);
        input.files = transfer.files;
    }

    function renderPreviews() {
        for (const url of previewUrls) URL.revokeObjectURL(url);
        previewUrls = [];
        previews.replaceChildren();

        selectedPhotos.forEach((file, index) => {
            const isCover = index === 0 && firstPhotoCover && !coverInput?.files.length;
            const preview = template.content.firstElementChild.cloneNode(true);
            const thumbnail = preview.querySelector('[data-facility-photo]');
            const photo = thumbnail.querySelector('img');
            const url = URL.createObjectURL(file);
            previewUrls.push(url);
            photo.src = url;
            photo.alt = isCover ? `${file.name} (cover)` : file.name;
            thumbnail.setAttribute('aria-label', `Enlarge ${photo.alt}`);
            preview.querySelector('[data-facility-cover-label]').hidden = !isCover;

            const remove = preview.querySelector('[data-remove-facility-photo]');
            remove.setAttribute('aria-label', `Remove ${file.name}`);
            remove.addEventListener('click', () => {
                selectedPhotos.splice(index, 1);
                syncFiles();
                renderPreviews();
                error.textContent = '';
                const nextRemove = previews.children[Math.min(index, selectedPhotos.length - 1)]?.querySelector('[data-remove-facility-photo]');
                (nextRemove ?? input).focus();
            });
            previews.append(preview);
        });
    }

    coverInput?.addEventListener('change', renderPreviews);

    input.addEventListener('change', () => {
        const files = [...selectedPhotos];
        for (const candidate of input.files) {
            const alreadySelected = files.some((file) => file.name === candidate.name
                && file.size === candidate.size && file.lastModified === candidate.lastModified);
            if (!alreadySelected) files.push(candidate);
        }

        let message = '';
        if (files.length > maxPhotos) {
            message = `Select up to ${maxPhotos} photos.`;
        } else if (files.some((file) => file.size > maxBytes)) {
            message = 'Each photo must be 2 MB or smaller.';
        } else if (files.some((file) => !/\.(jpe?g|png|webp)$/i.test(file.name))) {
            message = 'Select JPG, PNG or WebP photos.';
        }

        error.textContent = message;
        input.classList.remove('is-invalid');
        input.removeAttribute('aria-invalid');
        if (!message) {
            selectedPhotos = files;
            renderPreviews();
        }
        syncFiles();
    });
});

document.querySelectorAll('[data-password-requirements]').forEach((list) => {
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

document.querySelectorAll('[data-slot-grid]').forEach((grid) => {
    grid.addEventListener('click', (event) => {
        const slot = event.target.closest('.slot');
        if (!slot || slot.disabled || slot.classList.contains('slot-selected')) {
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

document.querySelectorAll('input[name="session"]').forEach((radio) => {
    radio.addEventListener('change', () => {
        const spotCard = document.querySelector('[data-spot-card]');
        const left = Number(radio.dataset.left);
        const leftLine = spotCard.querySelector('[data-spot-left]');

        spotCard.querySelector('[data-spot-text]').textContent = radio.dataset.name + ' · ' + radio.dataset.date + ' · ' + radio.dataset.time;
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
