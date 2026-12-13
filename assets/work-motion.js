(() => {
    const section = document.querySelector('#work');
    if (!section) return;

    const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
    const desktopHover = window.matchMedia('(hover: hover) and (pointer: fine)');
    const page = document.documentElement;
    const navigationWipe = document.querySelector('.nav-wipe');
    const cards = [...section.querySelectorAll('.project')];
    let revealFrame = 0;

    function canAnimate() {
        return motion.matches && !document.hidden
            && !page.classList.contains('portfolio-intro-visible')
            && (!navigationWipe || navigationWipe.hidden);
    }

    function updateReveal() {
        revealFrame = 0;
        if (!motion.matches) {
            section.classList.remove('has-reveal', 'is-revealed');
            return;
        }

        section.classList.add('has-reveal');
        if (!canAnimate()) return;

        const rect = section.getBoundingClientRect();
        const viewport = window.innerHeight;
        if (viewport <= 0) return;

        if (rect.top <= viewport * 0.8 && rect.bottom >= viewport * 0.1) {
            section.classList.add('is-revealed');
        } else if (rect.top > viewport * 0.96) {
            section.classList.remove('is-revealed');
        }
    }

    function scheduleReveal() {
        if (!revealFrame) {
            revealFrame = requestAnimationFrame(updateReveal);
        }
    }

    const overlayObserver = new MutationObserver(scheduleReveal);
    overlayObserver.observe(page, { attributeFilter: ['class'] });
    if (navigationWipe) overlayObserver.observe(navigationWipe, { attributeFilter: ['hidden'] });

    window.addEventListener('scroll', scheduleReveal, { passive: true });
    window.addEventListener('resize', scheduleReveal);
    window.addEventListener('pageshow', scheduleReveal);
    document.addEventListener('visibilitychange', scheduleReveal);
    document.fonts?.ready.then(scheduleReveal);
    motion.addEventListener('change', scheduleReveal);
    scheduleReveal();

    if (cards.length === 0) return;

    const backdrop = document.createElement('div');
    backdrop.className = 'project-spotlight-backdrop';
    backdrop.setAttribute('aria-hidden', 'true');
    backdrop.hidden = true;

    const spotlight = document.createElement('div');
    spotlight.className = 'project-spotlight';
    spotlight.setAttribute('aria-hidden', 'true');
    spotlight.hidden = true;

    document.body.append(backdrop, spotlight);

    let activeCard = null;
    let hoveredCard = null;
    let hoveringSpotlight = false;
    let activeAnim = null;
    let closeTimer = 0;
    let switchTimer = 0;

    function clearTimers() {
        clearTimeout(closeTimer);
        clearTimeout(switchTimer);
        closeTimer = 0;
        switchTimer = 0;
    }

    function hideSpotlight(immediate = false) {
        clearTimers();
        if (!activeCard && spotlight.hidden) return;
        const source = activeCard;
        activeCard = null;
        hoveringSpotlight = false;
        source?.classList.remove('is-spotlight-source');
        backdrop.classList.remove('is-visible');
        spotlight.style.pointerEvents = 'none';
        spotlight.setAttribute('aria-hidden', 'true');
        activeAnim?.cancel();

        if (immediate || !motion.matches || typeof spotlight.animate !== 'function' || !source) {
            spotlight.hidden = true;
            backdrop.hidden = true;
            spotlight.replaceChildren();
            return;
        }

        const src = source.getBoundingClientRect();
        const dst = spotlight.getBoundingClientRect();
        if (dst.width <= 0 || dst.height <= 0) {
            spotlight.hidden = true;
            backdrop.hidden = true;
            spotlight.replaceChildren();
            return;
        }

        const dx = (src.left + src.width / 2) - (dst.left + dst.width / 2);
        const dy = (src.top + src.height / 2) - (dst.top + dst.height / 2);
        const sx = src.width / dst.width;
        const sy = src.height / dst.height;

        activeAnim = spotlight.animate([
            { transform: 'translate3d(-50%, -50%, 0) scale(1)', opacity: 1 },
            { transform: `translate3d(calc(-50% + ${dx}px), calc(-50% + ${dy}px), 0) scale(${sx}, ${sy})`, opacity: 0 },
        ], {
            duration: 200,
            easing: 'cubic-bezier(.4, 0, .6, 1)',
            fill: 'forwards',
        });

        activeAnim.onfinish = () => {
            if (activeCard) return;
            spotlight.hidden = true;
            backdrop.hidden = true;
            spotlight.replaceChildren();
        };
    }

    function showSpotlight(card) {
        if (!motion.matches || !desktopHover.matches || !canAnimate()) return;
        clearTimers();
        if (activeCard === card && !spotlight.hidden) return;

        activeAnim?.cancel();
        activeCard?.classList.remove('is-spotlight-source');
        activeCard = card;
        card.classList.add('is-spotlight-source');

        const media = card.querySelector('.project-media')?.cloneNode(true);
        const copy = card.querySelector('.project-copy')?.cloneNode(true);
        spotlight.replaceChildren(...[media, copy].filter(Boolean));
        spotlight.style.pointerEvents = 'auto';
        spotlight.removeAttribute('aria-hidden');

        backdrop.hidden = false;
        spotlight.hidden = false;
        requestAnimationFrame(() => backdrop.classList.add('is-visible'));

        const src = card.getBoundingClientRect();
        const dst = spotlight.getBoundingClientRect();
        if (typeof spotlight.animate !== 'function' || dst.width <= 0 || dst.height <= 0) return;

        const dx = (src.left + src.width / 2) - (dst.left + dst.width / 2);
        const dy = (src.top + src.height / 2) - (dst.top + dst.height / 2);
        const sx = src.width / dst.width;
        const sy = src.height / dst.height;

        activeAnim = spotlight.animate([
            { transform: `translate3d(calc(-50% + ${dx}px), calc(-50% + ${dy}px), 0) scale(${sx}, ${sy})`, opacity: .65 },
            { transform: 'translate3d(-50%, -50%, 0) scale(1)', opacity: 1 },
        ], {
            duration: 300,
            easing: 'cubic-bezier(.2, .8, .2, 1)',
            fill: 'forwards',
        });
    }

    function scheduleClose(delay = 220) {
        clearTimeout(closeTimer);
        closeTimer = window.setTimeout(() => {
            if (hoveringSpotlight || hoveredCard === activeCard) return;
            if (hoveredCard) {
                showSpotlight(hoveredCard);
            } else {
                hideSpotlight();
            }
        }, delay);
    }

    cards.forEach((card) => {
        card.addEventListener('pointerenter', (event) => {
            if (event.pointerType === 'touch') return;
            hoveredCard = card;

            if (!activeCard || spotlight.hidden) {
                showSpotlight(card);
                return;
            }

            if (activeCard === card) {
                clearTimers();
                return;
            }

            // Allow a brief bridge window so moving from a card toward the centered spotlight
            // doesn't immediately switch cards if the cursor grazes a neighbor along the way.
            clearTimeout(switchTimer);
            switchTimer = window.setTimeout(() => {
                if (!hoveringSpotlight && hoveredCard === card) {
                    showSpotlight(card);
                }
            }, 220);
        });

        card.addEventListener('pointerleave', (event) => {
            if (event.pointerType === 'touch') return;
            if (hoveredCard === card) hoveredCard = null;
            if (activeCard === card && !hoveringSpotlight) {
                scheduleClose(240);
            }
        });
    });

    spotlight.addEventListener('pointerenter', (event) => {
        if (event.pointerType === 'touch') return;
        hoveringSpotlight = true;
        clearTimers();
    });

    spotlight.addEventListener('pointerleave', (event) => {
        if (event.pointerType === 'touch') return;
        hoveringSpotlight = false;
        scheduleClose(110);
    });

    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && activeCard) hideSpotlight();
    });
    window.addEventListener('scroll', () => hideSpotlight(true), { passive: true });
    window.addEventListener('blur', () => hideSpotlight(true));
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) hideSpotlight(true);
    });
    motion.addEventListener('change', () => {
        if (!motion.matches) hideSpotlight(true);
    });
})();
