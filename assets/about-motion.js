(() => {
    const section = document.querySelector('#about');
    if (!section) return;

    const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
    const page = document.documentElement;
    const navigationWipe = document.querySelector('.nav-wipe');

    const roleBox = section.querySelector('.about-role');
    const typedEl = section.querySelector('.about-role-typed');
    const roles = (typedEl?.dataset.roles || 'Junior Developer|3rd Year')
        .split('|')
        .map((text) => text.trim())
        .filter(Boolean);

    let roleIndex = 0;
    let charIndex = roles[0]?.length ?? 0;
    let deleting = true;
    let typeTimer = 0;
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

        if (rect.top <= viewport * 0.78 && rect.bottom >= viewport * 0.12) {
            section.classList.add('is-revealed');
        } else if (rect.top > viewport * 0.95) {
            section.classList.remove('is-revealed');
        }
    }

    function scheduleReveal() {
        if (!revealFrame) {
            revealFrame = requestAnimationFrame(updateReveal);
        }
    }

    function stopTyping() {
        clearTimeout(typeTimer);
        typeTimer = 0;
        roleBox?.classList.remove('is-typing');
        if (typedEl && roles[0]) {
            typedEl.textContent = roles[0];
        }
    }

    function stepTyping() {
        if (!typedEl || roles.length < 2 || !motion.matches) {
            stopTyping();
            return;
        }

        roleBox?.classList.add('is-typing');
        const current = roles[roleIndex];

        if (deleting) {
            charIndex = Math.max(0, charIndex - 1);
            typedEl.textContent = current.slice(0, charIndex);
            if (charIndex === 0) {
                deleting = false;
                roleIndex = (roleIndex + 1) % roles.length;
                typeTimer = window.setTimeout(stepTyping, 280);
            } else {
                typeTimer = window.setTimeout(stepTyping, 42);
            }
        } else {
            charIndex = Math.min(current.length, charIndex + 1);
            typedEl.textContent = current.slice(0, charIndex);
            if (charIndex === current.length) {
                deleting = true;
                typeTimer = window.setTimeout(stepTyping, 1650);
            } else {
                typeTimer = window.setTimeout(stepTyping, 75);
            }
        }
    }

    function syncTyping() {
        clearTimeout(typeTimer);
        if (!typedEl || !motion.matches || document.hidden) {
            if (!motion.matches) stopTyping();
            return;
        }
        roleBox?.classList.add('is-typing');
        typeTimer = window.setTimeout(stepTyping, 1200);
    }

    const overlayObserver = new MutationObserver(scheduleReveal);
    overlayObserver.observe(page, { attributeFilter: ['class'] });
    if (navigationWipe) overlayObserver.observe(navigationWipe, { attributeFilter: ['hidden'] });

    window.addEventListener('scroll', scheduleReveal, { passive: true });
    window.addEventListener('resize', scheduleReveal);
    window.addEventListener('pageshow', () => {
        scheduleReveal();
        syncTyping();
    });
    document.addEventListener('visibilitychange', () => {
        scheduleReveal();
        syncTyping();
    });
    document.fonts?.ready.then(scheduleReveal);
    motion.addEventListener('change', () => {
        scheduleReveal();
        syncTyping();
    });

    scheduleReveal();
    syncTyping();
})();
