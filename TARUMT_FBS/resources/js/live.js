// Author: TAR UMT FBS team (M1-M4)
export function live(url, ms, onData) {
    let timer = null;

    function load() {
        if (document.hidden) {
            return;
        }
        fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then((response) => (response.ok ? response.json() : null))
            .then((data) => {
                if (data) {
                    onData(data);
                }
            })
            .catch(() => {});
    }

    function start() {
        clearInterval(timer);
        timer = setInterval(load, ms);
    }

    function onVisibility() {
        if (document.hidden) {
            clearInterval(timer);
            timer = null;
        } else {
            load();
            start();
        }
    }

    document.addEventListener('visibilitychange', onVisibility);
    if (!document.hidden) {
        start();
    }

    return function stop() {
        clearInterval(timer);
        timer = null;
        document.removeEventListener('visibilitychange', onVisibility);
    };
}
