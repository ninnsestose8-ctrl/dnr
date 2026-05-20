/* ═══════════════════════════════════════════════════════════════
   Digital Novel Repository — script.js
   Place at: assets/js/script.js
═══════════════════════════════════════════════════════════════ */

document.addEventListener('DOMContentLoaded', () => {

    /* ── Patch every "Read Now" link → read.php?id=X ── */
    function patchReadLinks() {

        /* 1) Popular Books & New Arrivals rows (.bcard) */
        document.querySelectorAll('.bcard').forEach(card => {
            const readBtn = card.querySelector('.bcard-read');
            if (!readBtn) return;

            const anyLink = card.querySelector('a[href*="id="]') || readBtn;
            const id = extractId(anyLink.getAttribute('href'));
            if (id) {
                readBtn.setAttribute('href', 'read.php?id=' + id);
                readBtn.addEventListener('click', e => {
                    e.stopPropagation();
                });
            }
        });

        /* 2) Full Library grid (.novel-card) */
        document.querySelectorAll('.novel-card').forEach(card => {
            const readBtn = card.querySelector('.novel-card-read');
            if (!readBtn) return;

            const editBtn = card.querySelector('.nc-btn-edit');
            const src     = editBtn ? editBtn.getAttribute('href') : readBtn.getAttribute('href');
            const id      = extractId(src);
            if (id) readBtn.setAttribute('href', 'read.php?id=' + id);
        });
    }

    function extractId(href) {
        if (!href) return null;
        const m = href.match(/[?&]id=(\d+)/);
        return m ? m[1] : null;
    }

    patchReadLinks();

    /* ── Smooth fade on page exit ── */
    document.addEventListener('click', e => {
        const link = e.target.closest('a[href]');
        if (!link) return;
        const href = link.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('javascript') || href === '') return;
        if (link.getAttribute('target') === '_blank') return;
        if (link.classList.contains('nc-btn-delete')) return;

        e.preventDefault();
        document.body.style.transition = 'opacity .22s ease';
        document.body.style.opacity    = '0';
        setTimeout(() => { window.location.href = href; }, 230);
    }, true);

    /* ── Sticky topbar ── */
    const topbar = document.querySelector('.topbar');
    if (topbar) {
        window.addEventListener('scroll', () => {
            topbar.classList.toggle('sticky', window.scrollY > 50);
        }, { passive: true });
    }

    /* ── Page fade-in ── */
    document.body.style.opacity    = '0';
    document.body.style.transition = 'opacity .35s ease';
    requestAnimationFrame(() => {
        requestAnimationFrame(() => { document.body.style.opacity = '1'; });
    });

});