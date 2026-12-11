// Author: TAR UMT FBS team (M1-M4)
const form = document.querySelector('[data-search]');

if (form) {
    const input = form.querySelector('input[name="q"]');
    const list = form.querySelector('[role="listbox"]');
    const status = form.querySelector('[data-search-status]');
    let timer = null;
    let request = null;
    let active = -1;

    function close() {
        list.hidden = true;
        list.replaceChildren();
        active = -1;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
    }

    function highlight(index) {
        const options = list.querySelectorAll('[role="option"]');
        active = index;
        options.forEach((option, i) => {
            option.setAttribute('aria-selected', String(i === index));
            option.classList.toggle('active', i === index);
        });
        if (options[index]) {
            input.setAttribute('aria-activedescendant', options[index].id);
            options[index].scrollIntoView({ block: 'nearest' });
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    }

    function render(results) {
        close();
        status.textContent = results.length ? results.length + ' matches. Use the arrow keys to pick one.' : 'No matches.';
        if (!results.length) {
            return;
        }

        results.forEach((result, i) => {
            const option = document.createElement('li');
            const name = document.createElement('span');
            const type = document.createElement('small');
            option.id = 'strip-search-option-' + i;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.className = 'list-group-item list-group-item-action d-flex justify-content-between gap-3';
            option.dataset.url = result.url;
            name.textContent = result.name;
            type.textContent = result.type;
            type.className = 'text-body-secondary';
            option.append(name, type);
            list.append(option);
        });

        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }

    function search() {
        const q = input.value.trim();
        if (request) {
            request.abort();
        }
        if (q.length < 2) {
            close();
            return;
        }

        request = new AbortController();
        fetch(form.dataset.search + '?q=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: request.signal })
            .then((response) => (response.ok ? response.json() : null))
            .then((data) => (data ? render(data.results || []) : close()))
            .catch(() => {});
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(search, 250);
    });

    input.addEventListener('keydown', (event) => {
        const count = list.querySelectorAll('[role="option"]').length;

        if (event.key === 'ArrowDown' && count) {
            event.preventDefault();
            highlight((active + 1) % count);
        } else if (event.key === 'ArrowUp' && count) {
            event.preventDefault();
            highlight((active - 1 + count) % count);
        } else if (event.key === 'Enter' && active >= 0) {
            event.preventDefault();
            window.location.href = list.querySelectorAll('[role="option"]')[active].dataset.url;
        } else if (event.key === 'Escape' && !list.hidden) {
            event.preventDefault();
            close();
        }
    });

    list.addEventListener('mousedown', (event) => event.preventDefault());
    list.addEventListener('click', (event) => {
        const option = event.target.closest('[role="option"]');
        if (option) {
            window.location.href = option.dataset.url;
        }
    });

    form.addEventListener('focusout', (event) => {
        if (!form.contains(event.relatedTarget)) {
            close();
        }
    });
}
