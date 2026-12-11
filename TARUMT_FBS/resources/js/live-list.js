// Author: TAR UMT FBS team (M1-M4)
document.querySelectorAll('form[data-live-list]').forEach((form) => {
    const results = document.querySelector(form.dataset.liveList);
    const search = form.querySelector('input[type="search"]');
    let timer;
    let controller;

    if (!results) return;

    function filters() {
        const params = new URLSearchParams(new FormData(form));
        Array.from(params.keys()).forEach((key) => {
            if (params.get(key) === '') {
                params.delete(key);
            }
        });
        return params.toString();
    }

    function updateExports(query) {
        document.querySelectorAll('[data-export]').forEach((link) => {
            link.href = link.dataset.export + (query ? '?' + query : '');
        });
    }

    async function load(url) {
        clearTimeout(timer);
        controller?.abort();
        controller = new AbortController();

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal,
            });

            if (response.redirected) {
                window.location.href = response.url;
                return;
            }

            if (!response.ok) {
                window.location.href = url;
                return;
            }

            results.innerHTML = await response.text();
            if (results.matches('[data-live-list-time-pickers]')) {
                results.dispatchEvent(new CustomEvent('live-list:time-pickers-updated', { bubbles: true }));
            }
            history.replaceState(null, '', response.url);
            updateExports(new URL(response.url).searchParams.toString());
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.location.href = url;
            }
        }
    }

    function markChips() {
        form.querySelectorAll('[data-chip-for]').forEach((chip) => {
            const input = form.querySelector('input[name="' + chip.dataset.chipFor + '"]');
            const on = input.value === chip.dataset.chipValue;

            chip.classList.toggle('active', on);
            if (on) {
                chip.setAttribute('aria-current', 'true');
            } else {
                chip.removeAttribute('aria-current');
            }
        });
    }

    form.querySelectorAll('[data-chip-for]').forEach((chip) => {
        chip.addEventListener('click', (event) => {
            event.preventDefault();
            const input = form.querySelector('input[name="' + chip.dataset.chipFor + '"]');
            const value = input.value === chip.dataset.chipValue ? '' : chip.dataset.chipValue;
            input.closest('.form-dropdown').querySelector('.dropdown-item[data-value="' + value + '"]').click();
        });
    });

    function markFilters() {
        const params = new URLSearchParams(filters());
        params.delete('sort');
        form.querySelectorAll('[data-clear-filters]').forEach((link) => {
            link.hidden = params.toString() === '';
        });

        form.querySelectorAll('[data-filter-count]').forEach((counter) => {
            const panel = form.querySelector(counter.dataset.filterCount);
            const names = Array.from(panel.querySelectorAll('input[name]'))
                .filter((input) => input.value !== '')
                .map((input) => (input.name === 'to' ? 'from' : input.name));
            counter.textContent = new Set(names).size + ' on';
        });
    }

    function reload() {
        markChips();
        markFilters();
        const query = filters();
        load(form.getAttribute('action') + (query ? '?' + query : ''));
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        reload();
    });

    search?.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(reload, 300);
    });

    form.addEventListener('change', (event) => {
        if (event.target.matches('.facility-picker-value') && event.target.value !== '') {
            reload();
        } else if (event.target.matches('.picker-value')) {
            reload();
        }
    });

    form.querySelectorAll('.form-dropdown .dropdown-menu').forEach((menu) => {
        menu.addEventListener('click', (event) => {
            if (event.target.closest('.dropdown-item')) {
                setTimeout(reload, 0);
            }
        });
    });

    results.addEventListener('click', (event) => {
        const link = event.target.closest('nav a[href], a[data-live-link]');

        if (link && event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            event.preventDefault();
            load(link.href);
        }
    });
});
