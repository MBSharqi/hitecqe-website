const header = document.querySelector('[data-site-header]');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

const onScroll = () => {
    if (!header) {
        return;
    }

    header.classList.toggle('is-scrolled', window.scrollY > 50);
};

onScroll();
window.addEventListener('scroll', onScroll, { passive: true });

const menu = document.querySelector('[data-site-menu]');
const openBtn = document.querySelector('[data-nav-open]');
const closeBtn = document.querySelector('[data-nav-close]');

if (header && menu && openBtn && closeBtn) {
    const disclosure = openBtn.parentElement;
    let closeTimer;

    const setMenuOpen = (open, restoreFocus = true) => {
        window.clearTimeout(closeTimer);
        disclosure.open = open;
        openBtn.setAttribute('aria-expanded', String(open));
        document.body.classList.toggle('nav-open', open);
        menu.inert = !open;

        if (open) {
            menu.hidden = false;
            closeBtn.focus();
            requestAnimationFrame(() => {
                if (disclosure.open) {
                    menu.classList.add('is-open');
                }
            });
            return;
        }

        menu.classList.remove('is-open');
        closeTimer = window.setTimeout(() => { menu.hidden = true; }, reducedMotion.matches ? 0 : 300);
        if (restoreFocus) {
            openBtn.focus();
        }
    };

    const links = menu.querySelectorAll('a[href]');
    const lastLink = links[links.length - 1];
    openBtn.addEventListener('click', (event) => {
        event.preventDefault();
        setMenuOpen(!disclosure.open);
    });
    closeBtn.addEventListener('click', () => setMenuOpen(false));
    links.forEach((link) => link.addEventListener('click', () => setMenuOpen(false)));
    menu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            setMenuOpen(false);
        }
        if (event.key === 'Tab' && lastLink) {
            if (event.shiftKey && document.activeElement === closeBtn) {
                event.preventDefault();
                lastLink.focus();
            } else if (!event.shiftKey && document.activeElement === lastLink) {
                event.preventDefault();
                closeBtn.focus();
            }
        }
    });
    window.matchMedia('(min-width: 992px)').addEventListener('change', (event) => {
        if (event.matches && disclosure.open) {
            setMenuOpen(false, false);
        }
    });

    // Move the overlay outside the transformed header once its controls are ready.
    menu.hidden = true;
    closeBtn.hidden = false;
    disclosure.open = false;
    openBtn.setAttribute('aria-expanded', 'false');
    menu.setAttribute('role', 'dialog');
    menu.setAttribute('aria-modal', 'true');
    menu.setAttribute('aria-label', 'Mobile navigation');
    header.after(menu);
}

if ('IntersectionObserver' in window && !reducedMotion.matches) {
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.16, rootMargin: '0px 0px -6% 0px' }
    );

    document.querySelectorAll('[data-reveal]').forEach((node) => {
        observer.observe(node);
        node.classList.add('will-reveal');
    });
}

const waPrompt = document.querySelector('[data-wa-prompt]');
const waPromptClose = document.querySelector('[data-wa-prompt-close]');
const waPromptKey = 'hitecqe_wa_prompt_dismissed';

let waPromptDismissed = false;
try {
    waPromptDismissed = sessionStorage.getItem(waPromptKey) === '1';
} catch {
    // The prompt still works for the current page when storage is unavailable.
}

if (waPrompt && !waPromptDismissed) {
    window.setTimeout(() => {
        waPrompt.hidden = false;
        requestAnimationFrame(() => {
            waPrompt.classList.add('is-visible');
        });
    }, 2200);
}

waPromptClose?.addEventListener('click', () => {
    waPrompt?.classList.remove('is-visible');
    try {
        sessionStorage.setItem(waPromptKey, '1');
    } catch {
        // Dismissal is still applied to the current page.
    }
    window.setTimeout(() => {
        if (waPrompt) {
            waPrompt.hidden = true;
        }
    }, 280);
});
