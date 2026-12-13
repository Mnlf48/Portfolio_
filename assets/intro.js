(() => {
    const motion = matchMedia('(prefers-reduced-motion: no-preference)');
    const navigation = performance.getEntriesByType('navigation')[0];
    const isRefresh = navigation?.type === 'reload';
    const scrollKey = 'portfolio:refresh-scroll';
    const initialUrl = location.href;
    const page = document.documentElement;
    let returnTop;
    let saveFrame = 0;

    function persistScroll() {
        cancelAnimationFrame(saveFrame);
        saveFrame = 0;
        if (page.classList.contains('portfolio-intro-visible')) return;
        try {
            const top = returnTop ?? window.scrollY;
            sessionStorage.setItem(scrollKey, JSON.stringify({ url: location.href, top }));
        } catch {
            // Scroll restoration can still use the current position or fragment.
        }
    }

    function schedulePersistScroll() {
        if (saveFrame || page.classList.contains('portfolio-intro-visible')) return;
        saveFrame = requestAnimationFrame(persistScroll);
    }

    window.addEventListener('scroll', schedulePersistScroll, { passive: true });
    window.addEventListener('hashchange', persistScroll, { passive: true });
    window.addEventListener('beforeunload', persistScroll);
    window.addEventListener('pagehide', persistScroll);

    if (!motion.matches || navigation?.type === 'back_forward' || (!isRefresh && location.hash)) {
        return;
    }

    const scrollRestoration = history.scrollRestoration;
    if (isRefresh) {
        try {
            const saved = JSON.parse(sessionStorage.getItem(scrollKey));
            if (saved?.url === initialUrl && Number.isFinite(saved.top) && saved.top >= 0) {
                returnTop = saved.top;
            }
        } catch {
            // Use the current position or fragment if session storage is unavailable.
        }
        if (scrollRestoration) history.scrollRestoration = 'manual';
    }

    const listeners = new AbortController();
    const { signal } = listeners;
    let frame = 0;
    let hold;
    let transition;
    let safety;

    function getTargetElement() {
        if (!location.hash || location.hash === '#top') return null;
        const id = decodeURIComponent(location.hash.slice(1));
        return document.getElementById(id) || document.querySelector(':target');
    }

    function smoothScrollTo(targetTop) {
        const startTop = window.scrollY;
        const maxTop = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        const destination = Math.min(Math.max(0, targetTop), maxTop);
        const distance = destination - startTop;
        if (Math.abs(distance) < 2) return;

        const duration = Math.min(1150, Math.max(550, Math.round(Math.abs(distance) * 0.28)));
        const scrollAbort = new AbortController();
        let scrollFrame = 0;
        let startTime;

        const cancelScroll = () => {
            cancelAnimationFrame(scrollFrame);
            scrollAbort.abort();
        };

        for (const event of ['wheel', 'touchstart', 'pointerdown', 'keydown']) {
            window.addEventListener(event, cancelScroll, { passive: true, capture: true, signal: scrollAbort.signal });
        }

        const easeInOutCubic = (t) => (t < 0.5 ? 4 * t * t * t : 1 - ((-2 * t + 2) ** 3) / 2);

        function step(now) {
            startTime ??= now;
            const progress = Math.min(1, (now - startTime) / duration);
            const current = startTop + distance * easeInOutCubic(progress);
            window.scrollTo({ top: current, behavior: 'instant' });
            if (progress < 1) {
                scrollFrame = requestAnimationFrame(step);
            } else {
                scrollAbort.abort();
            }
        }

        scrollFrame = requestAnimationFrame(step);
    }

    function finish(reveal, restoreScroll = false, animateScroll = false) {
        if (signal.aborted) return;

        listeners.abort();
        cancelAnimationFrame(frame);
        clearTimeout(hold);
        clearTimeout(safety);
        page.classList.remove('portfolio-intro-visible');
        transition?.cancel();

        if (reveal) page.classList.add('hero-enter');
        if (isRefresh) {
            if (scrollRestoration) history.scrollRestoration = scrollRestoration;
            if (restoreScroll && location.href === initialUrl) {
                let targetTop = returnTop;
                if (targetTop === undefined) {
                    const targetEl = getTargetElement();
                    if (targetEl) {
                        targetTop = targetEl.getBoundingClientRect().top + window.scrollY;
                    }
                }
                if (targetTop > 0) {
                    if (animateScroll && motion.matches) {
                        smoothScrollTo(targetTop);
                    } else {
                        window.scrollTo({ top: targetTop, behavior: 'instant' });
                    }
                } else {
                    window.scrollTo({ top: 0, behavior: 'instant' });
                }
            }
            returnTop = undefined;
        }
    }

    const dismiss = () => finish(false, true, false);
    const stopAndRestore = () => finish(false, true, false);

    function resetScrollForRefresh() {
        if (isRefresh && window.scrollY > 0) {
            returnTop ??= window.scrollY;
            window.scrollTo({ top: 0, behavior: 'instant' });
        }
    }

    function play() {
        const overlay = document.querySelector('.portfolio-intro');
        const surface = overlay?.querySelector('.intro-surface');
        const counter = overlay?.querySelector('.intro-counter');
        const card = document.querySelector('.hero-card');

        if (!surface?.animate || !counter || !card || (!isRefresh && window.scrollY > 0)) {
            stopAndRestore();
            return;
        }

        resetScrollForRefresh();
        overlay.style.setProperty('--intro-blue', getComputedStyle(card).backgroundColor);

        function shrinkToCard() {
            resetScrollForRefresh();
            const bounds = card.getBoundingClientRect();
            const scaleX = bounds.width / overlay.clientWidth;
            const scaleY = bounds.height / overlay.clientHeight;
            if (!Number.isFinite(scaleX) || !Number.isFinite(scaleY) || scaleX <= 0 || scaleY <= 0) {
                stopAndRestore();
                return;
            }

            const radius = parseFloat(getComputedStyle(card).borderTopLeftRadius) || 0;
            overlay.classList.add('is-shrinking');
            transition = surface.animate([
                { transform: 'translate(0, 0) scale(1)', borderRadius: '0px' },
                {
                    transform: `translate(${bounds.left}px, ${bounds.top}px) scale(${scaleX}, ${scaleY})`,
                    borderRadius: `${radius / scaleX}px / ${radius / scaleY}px`,
                },
            ], {
                duration: 740,
                easing: 'cubic-bezier(.72, 0, .2, 1)',
                fill: 'forwards',
            });
            transition.onfinish = () => finish(true, true, true);
        }

        let firstFrame;
        function count(now) {
            firstFrame ??= now;
            const progress = Math.min(1, (now - firstFrame) / 670);
            counter.textContent = `${Math.floor(100 * (1 - (1 - progress) ** 1.55))}%`;
            if (progress < 1) {
                frame = requestAnimationFrame(count);
            } else {
                hold = window.setTimeout(shrinkToCard, 210);
            }
        }

        frame = requestAnimationFrame(count);
    }

    page.classList.add('portfolio-intro-visible');
    safety = window.setTimeout(stopAndRestore, 2200);

    const options = { capture: true, passive: true, signal };
    for (const event of ['pointerdown', 'focusin', 'wheel', 'touchmove', 'hashchange', 'pagehide']) {
        window.addEventListener(event, dismiss, options);
    }
    window.addEventListener('keydown', (event) => {
        if (event.key === 'F5' || event.ctrlKey || event.metaKey || event.altKey || event.repeat) return;
        dismiss();
    }, options);
    window.addEventListener('load', resetScrollForRefresh, { once: true, signal });
    window.addEventListener('resize', stopAndRestore, options);
    window.addEventListener('scroll', () => {
        if (!isRefresh && window.scrollY > 0) dismiss();
    }, options);
    motion.addEventListener('change', stopAndRestore, { signal });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', play, { once: true, signal });
    } else {
        play();
    }
})();
