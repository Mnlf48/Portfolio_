(() => {
    const title = document.getElementById('home-title');
    const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
    if (!title || !motion.matches || typeof title.animate !== 'function') return;

    for (const phrase of title.querySelectorAll('[data-hero-phrase]')) {
        const glyphs = Array.from(phrase.textContent, (letter) => {
            const glyph = document.createElement('span');
            glyph.className = 'hero-glyph';
            glyph.setAttribute('aria-hidden', 'true');
            const face = document.createElement('span');
            face.textContent = letter;
            glyph.append(face, face.cloneNode(true));
            return glyph;
        });
        phrase.replaceChildren(...glyphs);
    }

    title.addEventListener('pointerover', (event) => {
        const glyph = event.target.closest('.hero-glyph');
        if (!glyph || !motion.matches || event.pointerType === 'touch') return;

        const [current, incoming] = glyph.children;
        if (current.getAnimations().length) return;

        const bounds = glyph.getBoundingClientRect();
        const distance = event.clientX < bounds.left + bounds.width / 2 ? 110 : -110;
        const timing = { duration: 410, easing: 'cubic-bezier(.34, .05, .28, 1)' };
        current.animate([
            { transform: 'translateX(0)' },
            { transform: `translateX(${distance}%)` },
        ], timing);
        incoming.animate([
            { transform: `translateX(${-distance}%)`, opacity: 1 },
            { transform: 'translateX(0)', opacity: 1 },
        ], timing);
    });
})();
