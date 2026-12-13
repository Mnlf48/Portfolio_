(() => {
    const card = document.querySelector('.skills-card');
    const title = card?.querySelector('.skills-title');
    const items = [...(card?.querySelectorAll('.skill-item') ?? [])];
    if (!card || !title || items.length === 0) return;

    const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');

    function shuffle(array) {
        const copy = [...array];
        for (let i = copy.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [copy[i], copy[j]] = [copy[j], copy[i]];
        }
        return copy;
    }

    const order = shuffle(items);
    const innerCount = Math.min(9, Math.floor(order.length * 0.4));
    const outerCount = order.length - innerCount;
    const basePhaseInner = Math.random() * Math.PI * 2;
    const basePhaseOuter = Math.random() * Math.PI * 2;

    const nodes = order.map((item, index) => {
        const isInner = index < innerCount;
        const ringIndex = isInner ? index : index - innerCount;
        const ringTotal = isInner ? innerCount : outerCount;
        const baseAngle = (isInner ? basePhaseInner : basePhaseOuter)
            + (ringIndex / ringTotal) * Math.PI * 2
            + (Math.random() - 0.5) * 0.14;

        return {
            item,
            isInner,
            ringFactor: isInner
                ? 0.22 + (Math.random() - 0.5) * 0.12
                : 0.84 + (Math.random() - 0.5) * 0.16,
            angle: baseAngle,
            speed: isInner ? 0.22 : -0.15,
            bobPhase: Math.random() * Math.PI * 2,
        };
    });

    let metrics = null;
    let rafId = 0;
    let lastTime = 0;
    let paused = false;
    let resizeTimer;

    function measure() {
        card.classList.add('is-scattered');
        const cardRect = card.getBoundingClientRect();
        const titleRect = title.getBoundingClientRect();
        if (cardRect.width <= 0 || cardRect.height <= 0) return;

        const itemSize = items[0].getBoundingClientRect().width || 56;
        const half = itemSize / 2;
        const edgePad = half + Math.max(12, itemSize * 0.22);

        const maxRx = Math.max(40, cardRect.width / 2 - edgePad);
        const maxRy = Math.max(40, cardRect.height / 2 - edgePad);

        const titleHalfW = titleRect.width / 2;
        const titleHalfH = titleRect.height / 2;
        const minRx = Math.min(maxRx * 0.72, titleHalfW + half + Math.max(14, itemSize * 0.28));
        const minRy = Math.min(maxRy * 0.72, titleHalfH + half + Math.max(14, itemSize * 0.28));

        metrics = {
            minRx,
            minRy,
            spanRx: Math.max(8, maxRx - minRx),
            spanRy: Math.max(8, maxRy - minRy),
        };
    }

    function renderPositions(dt = 0) {
        if (!metrics) return;
        for (const node of nodes) {
            if (!paused && motion.matches) {
                node.angle += node.speed * dt;
                node.bobPhase += dt * 1.4;
            }
            const wobble = motion.matches ? Math.sin(node.bobPhase) * 0.04 : 0;
            const factor = Math.min(1, Math.max(0.05, node.ringFactor + wobble));
            const rx = metrics.minRx + metrics.spanRx * factor;
            const ry = metrics.minRy + metrics.spanRy * factor;
            const x = Math.cos(node.angle) * rx;
            const y = Math.sin(node.angle) * ry;
            node.item.style.transform = `translate3d(calc(-50% + ${x.toFixed(1)}px), calc(-50% + ${y.toFixed(1)}px), 0)`;
        }
    }

    function tick(now) {
        if (!lastTime) lastTime = now;
        const dt = Math.min(0.05, (now - lastTime) / 1000);
        lastTime = now;

        if (!document.hidden && !paused) {
            renderPositions(dt);
        }
        if (motion.matches) {
            rafId = requestAnimationFrame(tick);
        }
    }

    function start() {
        cancelAnimationFrame(rafId);
        measure();
        renderPositions(0);
        if (motion.matches) {
            lastTime = 0;
            rafId = requestAnimationFrame(tick);
        }
    }

    items.forEach((item) => {
        item.addEventListener('pointerenter', () => { paused = true; });
        item.addEventListener('pointerleave', () => { paused = false; });
        item.addEventListener('focus', () => { paused = true; });
        item.addEventListener('blur', () => { paused = false; });
    });

    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(() => {
            measure();
            renderPositions(0);
        }, 100);
    });

    motion.addEventListener('change', start);
    document.fonts?.ready.then(() => {
        measure();
        renderPositions(0);
    });

    start();
})();
