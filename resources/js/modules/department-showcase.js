const STANDARD_EASING = 'cubic-bezier(0.25, 0.1, 0.25, 1)';

export function initDepartmentShowcase() {
    const root = document.querySelector('[data-department-showcase]');
    if (!root) return;

    const cards = root.querySelectorAll('[data-dept-card]');
    const previewImg = document.getElementById('dept-showcase-image');
    const previewTitle = document.getElementById('dept-showcase-title');
    const previewDesc = document.getElementById('dept-showcase-desc');
    const previewLink = document.getElementById('dept-showcase-link');
    const reduced =
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let activeCard = null;

    const activateCard = (card) => {
        if (activeCard === card) return;
        activeCard = card;

        cards.forEach((btn) => {
            btn.classList.remove('bg-mc-surface-lavender', '-translate-y-0.5');
            btn.classList.add('bg-mc-white');
            btn.setAttribute('aria-pressed', 'false');
        });

        card.classList.remove('bg-mc-white');
        card.classList.add('bg-mc-surface-lavender', '-translate-y-0.5');
        card.setAttribute('aria-pressed', 'true');

        if (previewImg) {
            previewImg.src = card.dataset.deptImg || previewImg.src;
            previewImg.alt = `${card.dataset.deptName || 'Department'} 3D anatomical illustration`;
            if (!reduced && typeof previewImg.animate === 'function') {
                previewImg.animate(
                    [
                        { opacity: 0.35, transform: 'scale(0.92)' },
                        { opacity: 1, transform: 'scale(1)' },
                    ],
                    { duration: 300, easing: STANDARD_EASING, fill: 'both' }
                );
            }
        }

        if (previewTitle) previewTitle.textContent = card.dataset.deptName || '';
        if (previewDesc) previewDesc.textContent = card.dataset.deptDesc || '';
        if (previewLink && card.dataset.deptUrl) previewLink.href = card.dataset.deptUrl;
    };

    cards.forEach((card) => {
        card.addEventListener('mouseenter', () => activateCard(card));
        card.addEventListener('focus', () => activateCard(card));
        card.addEventListener('click', () => activateCard(card));
    });
}
