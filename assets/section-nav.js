const sectionLinks = document.querySelectorAll('.site-menu a[href^="#"]');

function markCurrentSection() {
    const hash = location.hash;
    const current = !hash || hash === '#top' ? '#home' : hash;

    for (const link of sectionLinks) {
        if (link.hash === current) {
            link.setAttribute('aria-current', 'location');
        } else {
            link.removeAttribute('aria-current');
        }
    }
}

window.addEventListener('hashchange', markCurrentSection);
window.addEventListener('pageshow', markCurrentSection);
markCurrentSection();
