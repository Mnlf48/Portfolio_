(() => {
    const root = document.documentElement;
    const themeToggle = document.getElementById('theme-toggle');
    const storageKey = 'portfolio:theme';

    function applyTheme(theme) {
        const isDark = theme === 'dark';
        if (isDark) {
            root.setAttribute('data-theme', 'dark');
        } else {
            root.removeAttribute('data-theme');
        }
        if (themeToggle) {
            themeToggle.setAttribute('aria-checked', String(isDark));
        }
    }

    try {
        const saved = localStorage.getItem(storageKey);
        if (saved === 'dark' || saved === 'light') {
            applyTheme(saved);
        }
    } catch {
        // Keep default light theme when storage is unavailable.
    }

    themeToggle?.addEventListener('click', () => {
        const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        applyTheme(next);
        try {
            localStorage.setItem(storageKey, next);
        } catch {
            // Ignore storage errors.
        }
    });

    // Contact Modal + API submission
    const contactDialog = document.getElementById('contact-dialog');
    const contactForm = document.getElementById('bento-contact-form');
    const contactStatus = document.getElementById('bento-contact-status');
    const closeContactBtn = document.getElementById('close-contact-dialog');
    const openTriggers = document.querySelectorAll('[data-open-contact]');

    openTriggers.forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            if (!contactDialog) return;
            if (contactStatus) {
                contactStatus.textContent = '';
                contactStatus.hidden = true;
                contactStatus.classList.remove('is-error');
            }
            contactDialog.showModal();
            contactForm?.querySelector('input')?.focus();
        });
    });

    closeContactBtn?.addEventListener('click', () => contactDialog?.close());
    contactDialog?.addEventListener('click', (event) => {
        if (event.target === contactDialog) contactDialog.close();
    });

    contactForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(contactForm);
        const payload = {
            first_name: String(formData.get('first_name') || '').trim(),
            last_name: String(formData.get('last_name') || '').trim(),
            email: String(formData.get('email') || '').trim(),
            number: String(formData.get('number') || '').trim(),
            concern: String(formData.get('concern') || '').trim(),
        };

        const errors = contactForm.querySelectorAll('.field-error');
        errors.forEach((el) => { el.textContent = ''; });

        if (!payload.first_name || !payload.last_name || !payload.email || !payload.number || !payload.concern) {
            if (contactStatus) {
                contactStatus.textContent = 'Please complete all required fields.';
                contactStatus.classList.add('is-error');
                contactStatus.hidden = false;
            }
            return;
        }

        const submitBtn = contactForm.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending...';
        }

        try {
            const res = await fetch('api/contact.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(payload),
            });
            const json = await res.json().catch(() => null);
            if (!res.ok) {
                throw new Error(json?.error?.message || 'Could not send message.');
            }
            contactForm.reset();
            if (contactStatus) {
                contactStatus.textContent = 'Message sent! Thank you for reaching out.';
                contactStatus.classList.remove('is-error');
                contactStatus.hidden = false;
            }
        } catch (err) {
            if (contactStatus) {
                contactStatus.textContent = err.message;
                contactStatus.classList.add('is-error');
                contactStatus.hidden = false;
            }
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Send Message';
            }
        }
    });

    // Gallery Lightbox
    const lightboxDialog = document.getElementById('gallery-dialog');
    const lightboxImg = document.getElementById('lightbox-img');
    const lightboxTitle = document.getElementById('lightbox-title');
    const closeLightbox = document.getElementById('close-lightbox');

    document.querySelectorAll('[data-gallery-src]').forEach((tile) => {
        tile.addEventListener('click', () => {
            if (!lightboxDialog || !lightboxImg) return;
            lightboxImg.src = tile.dataset.gallerySrc || '';
            lightboxImg.alt = tile.dataset.galleryAlt || '';
            if (lightboxTitle) lightboxTitle.textContent = tile.dataset.galleryAlt || 'Gallery';
            lightboxDialog.showModal();
        });
    });

    closeLightbox?.addEventListener('click', () => lightboxDialog?.close());
    lightboxDialog?.addEventListener('click', (event) => {
        if (event.target === lightboxDialog) lightboxDialog.close();
    });
})();
