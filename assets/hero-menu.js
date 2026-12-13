(() => {
    const hero = document.querySelector('.hero-card');
    const nav = hero.querySelector('.hero-nav');
    const toggle = nav.querySelector('.menu-toggle');
    const overlay = nav.querySelector('.menu-overlay');
    const coveredContent = document.querySelectorAll('.hero-body, .hero-footer, #main > section:not(.hero), .site-footer');
    const drawing = nav.querySelector('.menu-strokes');
    const stroke = drawing.querySelector('path');
    const wipe = document.querySelector('.nav-wipe');
    const wipeLabel = wipe.firstElementChild;
    const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
    let strokeAnimation;

    const isOpen = () => hero.dataset.menuState === 'open';

    function drawStroke() {
        strokeAnimation?.cancel();
        const { clientWidth: width, clientHeight: height } = overlay;
        if (!motion.matches || !width || !height || typeof stroke.animate !== 'function') return;

        const middle = height * (.35 + Math.random() * .3);
        const side = Math.random() > .5 ? 1 : -1;
        drawing.setAttribute('viewBox', `0 0 ${width} ${height}`);
        stroke.setAttribute('d',
            `M -70 ${middle} C ${width * .28} ${middle + side * height * .56}, ${width * .54} ${middle - side * height * .47}, ${width + 70} ${middle + side * height * .2}`);
        const length = stroke.getTotalLength();
        const travel = length + 60;
        stroke.style.strokeDasharray = `${length}px ${length + 120}px`;
        strokeAnimation = stroke.animate([
            { strokeDashoffset: `${travel}px`, easing: 'cubic-bezier(.28, .08, .21, 1)' },
            { strokeDashoffset: '0px', offset: .34 },
            { strokeDashoffset: '0px', offset: .69, easing: 'cubic-bezier(.32, 0, .58, 1)' },
            { strokeDashoffset: `${-travel}px` },
        ], { duration: 7800, delay: 260, fill: 'both' });
        strokeAnimation.onfinish = () => { if (isOpen()) drawStroke(); };
    }

    function setMenuOpen(open) {
        hero.dataset.menuState = open ? 'open' : 'closed';
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Close menu' : 'Menu');
        overlay.inert = !open;
        for (const element of coveredContent) element.inert = open;
        if (open) drawStroke();
        else strokeAnimation?.pause();
    }

    overlay.inert = true;
    hero.classList.add('menu-ready');
    toggle.hidden = false;

    let lastNavScroll = window.scrollY;
    let navFrame;

    function syncNavbar(show = false) {
        const top = window.scrollY;
        const floating = nav.getBoundingClientRect().bottom <= 0;
        if (floating !== hero.hasAttribute('data-nav-floating')) {
            if (floating) nav.style.setProperty('--nav-space', `${nav.getBoundingClientRect().height}px`);
            else nav.style.removeProperty('--nav-space');
            hero.toggleAttribute('data-nav-floating', floating);
            if (isOpen()) drawStroke();
        }
        if (show || !floating || Math.abs(top - lastNavScroll) > 8) {
            hero.toggleAttribute('data-nav-hidden', floating && !show && top > lastNavScroll);
            lastNavScroll = top;
        }
    }

    window.addEventListener('scroll', () => {
        if (navFrame !== undefined) return;
        navFrame = requestAnimationFrame(() => {
            navFrame = undefined;
            syncNavbar();
        });
    }, { passive: true });
    window.addEventListener('resize', () => {
        syncNavbar(true);
        if (isOpen()) drawStroke();
    });
    window.addEventListener('pageshow', () => syncNavbar(true));

    toggle.addEventListener('click', () => setMenuOpen(!isOpen()));
    nav.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !isOpen()) return;
        event.preventDefault();
        toggle.focus({ preventScroll: true });
        setMenuOpen(false);
    });
    nav.addEventListener('focusout', (event) => {
        if (isOpen() && event.relatedTarget && !nav.contains(event.relatedTarget)) setMenuOpen(false);
    });

    motion.addEventListener('change', () => { if (isOpen()) drawStroke(); });
    window.addEventListener('pagehide', () => {
        setMenuOpen(false);
        wipe.getAnimations({ subtree: true }).forEach((animation) => animation.cancel());
    });

    function goToSection(link, target) {
        const isHome = link.hash === '#home' || link.hash === '#top';
        setMenuOpen(false);
        if (location.hash !== link.hash) location.hash = link.hash;
        if (isHome) {
            window.scrollTo({ top: 0, behavior: 'instant' });
        } else {
            target.scrollIntoView({ behavior: 'instant' });
        }
        syncNavbar(isHome);
        if (!isHome) {
            hero.toggleAttribute('data-nav-hidden', hero.hasAttribute('data-nav-floating'));
            lastNavScroll = window.scrollY;
        }
        const heading = (isHome ? hero : target).querySelector('h1, h2') ?? target;
        heading.tabIndex = -1;
        heading.focus({ preventScroll: true });
    }

    document.addEventListener('click', async (event) => {
        const link = event.target.closest('.hero-nav a[href^="#"], .hero-actions a[href^="#"], .site-footer a[href^="#"]');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        const target = document.getElementById(link.hash.slice(1));
        if (!target) return;
        event.preventDefault();
        if (!wipe.hidden) return;
        if (!motion.matches || typeof wipe.animate !== 'function') {
            goToSection(link, target);
            return;
        }

        wipeLabel.textContent = (link.hash === '#home' || link.hash === '#top')
            ? 'Home'
            : link.hash === '#work'
                ? 'Projects'
                : (link.querySelector('.menu-title') ?? link).textContent.trim();
        const easing = 'cubic-bezier(.72, 0, .2, 1)';
        wipe.hidden = false;
        const cover = wipe.animate(
            [{ translate: '0 -101%' }, { translate: '0 0' }],
            { duration: 340, easing, fill: 'both' }
        );
        const label = wipeLabel.animate(
            [{ opacity: 0, translate: '0 30%' }, { opacity: 1, translate: '0 0' }],
            { duration: 260, delay: 220, easing: 'ease-out', fill: 'both' }
        );

        try {
            await Promise.all([cover.finished, label.finished]);
            goToSection(link, target);
            await wipe.animate(
                [{ translate: '0 0' }, { translate: '0 101%' }],
                { duration: 480, easing, fill: 'both' }
            ).finished;
        } catch (error) {
            if (error.name !== 'AbortError') throw error;
        } finally {
            wipe.hidden = true;
            wipe.getAnimations({ subtree: true }).forEach((animation) => animation.cancel());
        }
    });
})();
