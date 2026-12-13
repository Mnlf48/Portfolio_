(() => {
    const section = document.querySelector('#contact');
    const form = section?.querySelector('.contact-form');
    if (!section || !form) return;

    const status = form.querySelector('.contact-status');
    const fields = [...form.querySelectorAll('.contact-field')];
    const submitBtn = form.querySelector('.contact-submit');

    const steps = [
        form.querySelector('#contact-first-name'),
        form.querySelector('#contact-last-name'),
        form.querySelector('#contact-email'),
        form.querySelector('#contact-number'),
        form.querySelector('#contact-concern'),
        submitBtn,
    ].filter(Boolean);

    const hand = document.createElement('span');
    hand.className = 'contact-hand';
    hand.setAttribute('aria-hidden', 'true');
    hand.innerHTML = `<svg viewBox="0 0 32 22" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="1.5" y="2.5" width="29" height="17" rx="3.2" fill="currentColor" stroke="#ffffff" stroke-width="1.4"/>
        <rect x="4.5" y="5.5" width="3.5" height="2.6" rx=".7" fill="#39ff6a"/>
        <rect x="9.5" y="5.5" width="3.5" height="2.6" rx=".7" fill="#39ff6a"/>
        <rect x="14.5" y="5.5" width="3.5" height="2.6" rx=".7" fill="#39ff6a"/>
        <rect x="19.5" y="5.5" width="3.5" height="2.6" rx=".7" fill="#39ff6a"/>
        <rect x="24.5" y="5.5" width="3" height="2.6" rx=".7" fill="#39ff6a"/>
        <rect x="5.5" y="9.7" width="3.5" height="2.6" rx=".7" fill="#39ff6a"/>
        <rect x="10.5" y="9.7" width="3.5" height="2.6" rx=".7" fill="#39ff6a"/>
        <rect x="15.5" y="9.7" width="3.5" height="2.6" rx=".7" fill="#39ff6a"/>
        <rect x="20.5" y="9.7" width="6.5" height="2.6" rx=".7" fill="#39ff6a"/>
        <rect x="4.5" y="13.9" width="4" height="2.6" rx=".7" fill="#39ff6a"/>
        <rect x="10" y="13.9" width="12" height="2.6" rx=".7" fill="#39ff6a"/>
        <rect x="23.5" y="13.9" width="4" height="2.6" rx=".7" fill="#39ff6a"/>
    </svg>`;
    form.appendChild(hand);

    let isSectionInView = false;
    let isSubmitted = false;
    let positionFrame = 0;

    function isStepComplete(control) {
        if (!control || control === submitBtn) return false;
        return control.value.trim().length > 0;
    }

    function getTargetStep() {
        for (const step of steps) {
            if (step === submitBtn || !isStepComplete(step)) {
                return step;
            }
        }
        return submitBtn;
    }

    function positionHand(target = getTargetStep()) {
        positionFrame = 0;
        if (!target || !isSectionInView || isSubmitted) {
            hand.classList.remove('is-visible');
            return;
        }

        const formRect = form.getBoundingClientRect();
        const targetRect = target.getBoundingClientRect();
        const handWidth = hand.offsetWidth || 31;
        const handHeight = hand.offsetHeight || 25;

        const rawX = (targetRect.left - formRect.left) - handWidth - 8;
        const minSafeX = -(formRect.left - 6);
        const x = Math.max(minSafeX, rawX);
        const y = (targetRect.top - formRect.top) + (targetRect.height / 2) - (handHeight / 2);

        hand.style.setProperty('--hand-x', `${x.toFixed(1)}px`);
        hand.style.setProperty('--hand-y', `${y.toFixed(1)}px`);
        hand.classList.add('is-visible');
    }

    function schedulePosition(target = getTargetStep()) {
        cancelAnimationFrame(positionFrame);
        positionFrame = requestAnimationFrame(() => positionHand(target));
    }

    function checkVisibility() {
        const rect = section.getBoundingClientRect();
        const viewport = window.innerHeight;
        const inView = viewport > 0 && rect.top <= viewport * 0.78 && rect.bottom >= viewport * 0.18;
        if (inView !== isSectionInView) {
            isSectionInView = inView;
            schedulePosition();
        } else if (inView) {
            schedulePosition();
        }
    }

    function validateField(wrapper) {
        const control = wrapper.querySelector('input, textarea');
        const error = wrapper.querySelector('.field-error');
        if (!control || !error) return true;

        const value = control.value.trim();
        let message = '';

        if (control.required && value === '') {
            message = 'This field is required';
        } else if (control.type === 'email' && value !== '' && !control.checkValidity()) {
            message = 'Please enter a valid email address';
        }

        wrapper.classList.toggle('is-invalid', message !== '');
        error.textContent = message;
        return message === '';
    }

    fields.forEach((wrapper) => {
        const control = wrapper.querySelector('input, textarea');
        if (!control) return;

        control.addEventListener('input', () => {
            isSubmitted = false;
            if (wrapper.classList.contains('is-invalid')) {
                validateField(wrapper);
            }
            schedulePosition(getTargetStep());
        });

        control.addEventListener('focus', () => {
            isSubmitted = false;
            if (!isStepComplete(control)) {
                schedulePosition(control);
            } else {
                schedulePosition(getTargetStep());
            }
        });

        control.addEventListener('blur', () => {
            schedulePosition(getTargetStep());
        });
    });

    window.addEventListener('scroll', checkVisibility, { passive: true });
    window.addEventListener('resize', () => schedulePosition());
    document.fonts?.ready.then(checkVisibility);
    checkVisibility();

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        let allValid = true;
        let firstInvalid = null;

        fields.forEach((wrapper) => {
            const valid = validateField(wrapper);
            if (!valid) {
                allValid = false;
                if (!firstInvalid) firstInvalid = wrapper.querySelector('input, textarea');
            }
        });

        if (!allValid) {
            if (status) {
                status.hidden = true;
                status.textContent = '';
                status.classList.remove('is-error');
            }
            firstInvalid?.focus();
            schedulePosition(firstInvalid);
            return;
        }

        const data = new FormData(form);
        const payload = {
            first_name: String(data.get('first_name') ?? '').trim(),
            last_name: String(data.get('last_name') ?? '').trim(),
            email: String(data.get('email') ?? '').trim(),
            number: String(data.get('number') ?? '').trim(),
            concern: String(data.get('concern') ?? '').trim(),
        };

        const originalLabel = submitBtn?.textContent || 'Send Message';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending…';
        }
        if (status) {
            status.hidden = true;
            status.textContent = '';
            status.classList.remove('is-error');
        }

        try {
            const response = await fetch('api/contact.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify(payload),
            });

            const result = await response.json().catch(() => null);
            if (!response.ok) {
                throw new Error(result?.error?.message || 'Could not send message. Please try again.');
            }

            form.reset();
            isSubmitted = true;
            hand.classList.remove('is-visible');
            if (status) {
                status.textContent = 'Message sent! Thank you for reaching out.';
                status.classList.remove('is-error');
                status.hidden = false;
            }
        } catch (error) {
            if (status) {
                status.textContent = error.message || 'Could not send message. Please try again.';
                status.classList.add('is-error');
                status.hidden = false;
            }
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalLabel;
            }
        }
    });
})();
