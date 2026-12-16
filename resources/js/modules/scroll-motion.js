const STANDARD_EASING = 'cubic-bezier(0.25, 0.1, 0.25, 1)';

const prefersReducedMotion = () =>
    typeof window !== 'undefined' &&
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function animateElement(el, keyframes, opts = {}) {
    if (!el || typeof el.animate !== 'function' || prefersReducedMotion()) {
        el.style.opacity = '1';
        el.style.transform = 'none';
        el.style.filter = 'none';
        return null;
    }

    return el.animate(keyframes, {
        duration: 420,
        easing: STANDARD_EASING,
        fill: 'both',
        ...opts,
    });
}

function initMorphingNavbar() {
    const nav = document.querySelector('[data-mc-navbar]');
    const spacer = document.querySelector('[data-mc-navbar-spacer]');
    if (!nav) return;

    const updateNav = () => {
        const scrolled = window.scrollY > 64;
        if (scrolled) {
            if (spacer && !spacer.style.height) {
                spacer.style.height = `${nav.offsetHeight}px`;
            }
            nav.classList.add('mc-nav-scrolled');
        } else {
            if (spacer) {
                spacer.style.height = '0px';
            }
            nav.classList.remove('mc-nav-scrolled');
        }
    };

    let ticking = false;
    window.addEventListener(
        'scroll',
        () => {
            if (!ticking) {
                window.requestAnimationFrame(() => {
                    updateNav();
                    ticking = false;
                });
                ticking = true;
            }
        },
        { passive: true }
    );
    updateNav();
}

function initWordBlurReveals() {
    const headings = document.querySelectorAll('[data-mc-word-reveal]');
    if (!headings.length) return;

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        headings.forEach((h) => h.classList.add('is-revealed'));
        return;
    }

    const prepared = [];
    headings.forEach((heading) => {
        const rawText = (heading.textContent || '').trim();
        if (!rawText) return;

        heading.setAttribute('aria-label', rawText);
        heading.textContent = '';

        const words = rawText.split(/\s+/);
        words.forEach((word, index) => {
            const span = document.createElement('span');
            span.textContent = word;
            span.setAttribute('aria-hidden', 'true');
            span.className = 'inline-block mc-word-token';
            span.style.opacity = '0';
            heading.appendChild(span);
            if (index < words.length - 1) {
                heading.appendChild(document.createTextNode(' '));
            }
        });

        prepared.push(heading);
    });

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                el.classList.add('is-revealed');
                const tokens = el.querySelectorAll('.mc-word-token');
                tokens.forEach((token, idx) => {
                    animateElement(
                        token,
                        [
                            { opacity: 0, filter: 'blur(8px)', transform: 'translateY(10px)' },
                            { opacity: 1, filter: 'blur(0px)', transform: 'translateY(0)' },
                        ],
                        { duration: 460, delay: idx * 60 }
                    );
                });
                observer.unobserve(el);
            });
        },
        { threshold: 0.2, rootMargin: '0px 0px -30px 0px' }
    );

    prepared.forEach((h) => observer.observe(h));
}

function initLerpScrollParallax() {
    if (prefersReducedMotion()) return;

    const nodes = Array.from(document.querySelectorAll('[data-mc-parallax]')).map((el) => ({
        el,
        distance: Number(el.dataset.mcParallax || 0),
        current: 0,
        target: 0,
    }));

    if (!nodes.length) return;

    let rafId = null;

    const computeTargets = () => {
        const vh = window.innerHeight || 900;
        nodes.forEach((item) => {
            if (!item.distance) return;
            const rect = item.el.getBoundingClientRect();
            const progress = Math.min(1, Math.max(0, (vh - rect.top) / (vh + rect.height)));
            item.target = (progress - 0.35) * item.distance;
        });
    };

    const tick = () => {
        let moving = false;
        nodes.forEach((item) => {
            const delta = item.target - item.current;
            if (Math.abs(delta) > 0.08) {
                item.current += delta * 0.14;
                moving = true;
            } else {
                item.current = item.target;
            }
            item.el.style.transform = `translate3d(0, ${item.current.toFixed(2)}px, 0)`;
        });

        if (moving) {
            rafId = window.requestAnimationFrame(tick);
        } else {
            rafId = null;
        }
    };

    const onScroll = () => {
        computeTargets();
        if (rafId === null) {
            rafId = window.requestAnimationFrame(tick);
        }
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    computeTargets();
    nodes.forEach((item) => {
        item.current = item.target;
        item.el.style.transform = `translate3d(0, ${item.current.toFixed(2)}px, 0)`;
    });
}

function initInViewReveals() {
    const reduced = prefersReducedMotion();
    const revealEls = document.querySelectorAll('[data-mc-reveal]');
    const staggerGroups = document.querySelectorAll('[data-mc-stagger]');

    if (reduced || !('IntersectionObserver' in window)) {
        revealEls.forEach((el) => el.classList.add('is-revealed'));
        staggerGroups.forEach((group) => {
            Array.from(group.children).forEach((child) => child.classList.add('is-revealed'));
        });
        return;
    }

    const revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const delay = Number(el.dataset.mcDelay || 0);
                const variant = el.dataset.mcReveal || 'slideUp';

                el.classList.add('is-revealed');
                if (variant === 'scaleIn') {
                    animateElement(
                        el,
                        [
                            { opacity: 0, transform: 'scale(0.95)' },
                            { opacity: 1, transform: 'scale(1)' },
                        ],
                        { duration: 480, delay }
                    );
                } else if (variant === 'pop') {
                    animateElement(
                        el,
                        [
                            { opacity: 0, transform: 'scale(0.92)' },
                            { opacity: 1, transform: 'scale(1)' },
                        ],
                        { duration: 460, delay }
                    );
                } else {
                    animateElement(
                        el,
                        [
                            { opacity: 0, transform: 'translateY(22px)' },
                            { opacity: 1, transform: 'translateY(0)' },
                        ],
                        { duration: 440, delay }
                    );
                }

                revealObserver.unobserve(el);
            });
        },
        { threshold: 0.12, rootMargin: '0px 0px -30px 0px' }
    );

    revealEls.forEach((el) => revealObserver.observe(el));

    const staggerObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const children = Array.from(entry.target.children);
                children.forEach((child, index) => {
                    child.classList.add('is-revealed');
                    animateElement(
                        child,
                        [
                            { opacity: 0, transform: 'translateY(22px) scale(0.97)' },
                            { opacity: 1, transform: 'translateY(0) scale(1)' },
                        ],
                        { duration: 440, delay: index * 75 }
                    );
                });
                staggerObserver.unobserve(entry.target);
            });
        },
        { threshold: 0.1, rootMargin: '0px 0px -20px 0px' }
    );

    staggerGroups.forEach((group) => staggerObserver.observe(group));
}

function initCountUpMetrics() {
    const counters = document.querySelectorAll('[data-mc-countup]');
    if (!counters.length || prefersReducedMotion() || !('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const target = Number(el.dataset.mcCountup || 0);
                const suffix = el.dataset.mcSuffix || '';
                const formatComma = el.dataset.mcComma === '1';
                const start = performance.now();
                const duration = 780;

                const step = (now) => {
                    const progress = Math.min(1, (now - start) / duration);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const value = Math.round(target * eased);
                    el.textContent = `${formatComma ? value.toLocaleString('en-US') : value}${suffix}`;
                    if (progress < 1) {
                        window.requestAnimationFrame(step);
                    }
                };

                window.requestAnimationFrame(step);
                observer.unobserve(el);
            });
        },
        { threshold: 0.35 }
    );

    counters.forEach((el) => observer.observe(el));
}

function initFaqAccordion() {
    const items = document.querySelectorAll('[data-mc-faq-item]');
    if (!items.length) return;

    items.forEach((item) => {
        const trigger = item.querySelector('[data-mc-faq-trigger]');
        const icon = item.querySelector('[data-mc-faq-icon]');
        if (!trigger) return;

        trigger.addEventListener('click', () => {
            const isOpen = item.classList.contains('mc-faq-open');

            items.forEach((other) => {
                other.classList.remove('mc-faq-open');
                const otherBtn = other.querySelector('[data-mc-faq-trigger]');
                const otherIcon = other.querySelector('[data-mc-faq-icon]');
                if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
                if (otherIcon) otherIcon.textContent = '+';
            });

            if (!isOpen) {
                item.classList.add('mc-faq-open');
                trigger.setAttribute('aria-expanded', 'true');
                if (icon) icon.textContent = '−';
            }
        });
    });
}

export function initScrollMotion() {
    document.documentElement.classList.add('mc-motion-ready');
    initMorphingNavbar();
    initWordBlurReveals();
    initLerpScrollParallax();
    initInViewReveals();
    initCountUpMetrics();
    initFaqAccordion();
}
