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
            history.replaceState(null, '', response.url);
            updateExports(new URL(response.url).searchParams.toString());
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.location.href = url;
            }
        }
    }

    function reload() {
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
        if (event.target.matches('.picker-value')) {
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
        const link = event.target.closest('nav a[href]');

        if (link && event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            event.preventDefault();
            load(link.href);
        }
    });
});
