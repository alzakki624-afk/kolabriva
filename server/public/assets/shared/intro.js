(() => {
    const root = document.documentElement;
    if (!root.dataset.intro) return;

    const events = new AbortController();
    const options = {capture: true, signal: events.signal};
    const stop = () => {
        delete root.dataset.intro;
        clearTimeout(deadline);
        events.abort();
    };
    const deadline = window.setTimeout(stop, 1300);
    window.addEventListener('pagehide', stop, options);
    window.addEventListener('pointerdown', stop, options);
    window.addEventListener('keydown', stop, options);
    root.addEventListener('animationend', event => {
        if (event.target === root && event.animationName === 'kolabriva-reveal') stop();
    }, options);
})();
