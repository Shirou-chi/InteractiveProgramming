// Author: TAR UMT FBS team (M1-M4)
import { formatDate } from './date-picker';

function pickerError(field) {
    const picker = field.closest('[data-date-picker], [data-time-picker]');
    if (!picker || field.value === '') {
        return '';
    }

    if (picker.matches('[data-date-picker]')) {
        const { min, max } = picker.dataset;
        if (!/^\d{4}-\d{2}-\d{2}$/.test(field.value) || Number.isNaN(Date.parse(field.value))) {
            return 'Pick a valid date.';
        }
        if ((min && field.value < min) || (max && field.value > max)) {
            const range = min && max ? 'from ' + formatDate(min) + ' to ' + formatDate(max) : min ? 'on or after ' + formatDate(min) : 'on or before ' + formatDate(max);
            return 'Pick a date ' + range + '.';
        }
        return '';
    }

    if (picker.dataset.mode === 'venue') {
        const options = Array.from(picker.querySelectorAll('.dropdown-item[data-value]')).map((item) => item.dataset.value);
        return options.includes(field.value) ? '' : 'Pick a time from the list.';
    }

    return /^([01]\d|2[0-3]):[0-5]\d$/.test(field.value) ? '' : 'Enter a time like 08:30.';
}

function message(field) {
    const state = field.validity;
    if (state.customError) return field.validationMessage;
    if (state.valueMissing) return field.dataset.error || 'This field is required.';
    if (state.rangeOverflow) return field.dataset.errorMax || 'Up to ' + field.max + '.';
    if (state.rangeUnderflow) return field.dataset.errorMin || 'At least ' + field.min + '.';
    return field.dataset.error || field.validationMessage;
}

function markedElement(field) {
    return field.closest('.picker')?.querySelector('.form-dropdown-toggle') || field;
}

function feedbackBox(field, create) {
    const picker = field.closest('.picker');
    const anchor = field.closest('.input-group, .form-check, .password-field') || field;
    let box = picker ? picker.querySelector('.invalid-feedback') : anchor.nextElementSibling;

    if (box && box.classList.contains('invalid-feedback')) {
        return box;
    }
    if (!create) {
        return null;
    }
    box = document.createElement('div');
    box.className = 'invalid-feedback';
    box.id = (field.id || field.name) + '-error';
    if (picker) {
        picker.append(box);
    } else {
        anchor.after(box);
    }
    return box;
}

function showError(field, text) {
    if (field.matches('[data-player-id]')) {
        return;
    }

    const marked = markedElement(field);
    const box = feedbackBox(field, true);
    const describedBy = (marked.getAttribute('aria-describedby') || '').split(' ').filter(Boolean);

    box.textContent = text;
    box.classList.add('d-block');
    marked.classList.add('is-invalid');
    marked.setAttribute('aria-invalid', 'true');
    if (!describedBy.includes(box.id)) {
        marked.setAttribute('aria-describedby', describedBy.concat(box.id).join(' '));
    }
}

function clearError(field) {
    if (field.matches('[data-player-id]')) {
        return;
    }

    const marked = markedElement(field);
    marked.classList.remove('is-invalid');
    marked.removeAttribute('aria-invalid');
    feedbackBox(field, false)?.classList.remove('d-block');
}

function isValid(field) {
    if (field.closest('.picker')) {
        field.setCustomValidity(pickerError(field));
    }
    return field.checkValidity();
}

function showIfInvalid(field) {
    if (isValid(field)) {
        return false;
    }
    showError(field, message(field));
    return true;
}

function checkable(field) {
    return field.form && field.willValidate && field.getClientRects().length > 0;
}

document.querySelectorAll('form').forEach((form) => {
    form.noValidate = true;
});

document.addEventListener('fbs:content-updated', (event) => {
    event.target.querySelectorAll('form').forEach((form) => {
        form.noValidate = true;
    });
});

['input', 'change'].forEach((type) => {
    document.addEventListener(type, (event) => {
        const field = event.target;
        if (checkable(field) && !showIfInvalid(field)) {
            clearError(field);
        }
    });
});

document.addEventListener('focusout', (event) => {
    if (checkable(event.target)) {
        showIfInvalid(event.target);
    }
});

document.addEventListener('submit', (event) => {
    if (event.submitter?.formNoValidate) {
        return;
    }
    const invalid = Array.from(event.target.elements).filter((field) => checkable(field) && showIfInvalid(field));
    if (invalid.length) {
        event.preventDefault();
        event.stopImmediatePropagation();
        markedElement(invalid[0]).focus();
    }
}, true);
