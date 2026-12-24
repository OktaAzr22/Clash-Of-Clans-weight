<!-- Top Progress Bar -->
<div id="topProgressBar"
     class="pointer-events-none fixed left-0 top-0 z-[120] h-[3px] w-0 bg-gradient-to-r from-amber-400 via-indigo-500 to-emerald-400 opacity-0 transition-all duration-300 ease-out">
</div>

<script>
(function () {
    const bar = document.getElementById('topProgressBar');
    let progressTimer = null;

    function startProgress() {
        if (!bar) return;
        clearInterval(progressTimer);
        bar.style.transition = 'none';
        bar.style.width = '0%';
        bar.classList.remove('opacity-0');
        bar.classList.add('opacity-100');

        requestAnimationFrame(() => {
            bar.style.transition = 'width 400ms ease-out, opacity 200ms ease';
            bar.style.width = '30%';
        });

        let current = 30;
        progressTimer = setInterval(() => {
            if (current < 88) {
                current += Math.random() * 8;
                bar.style.width = Math.min(current, 88) + '%';
            }
        }, 350);
    }

    function finishProgress() {
        if (!bar) return;
        clearInterval(progressTimer);
        bar.style.width = '100%';
        setTimeout(() => {
            bar.classList.remove('opacity-100');
            bar.classList.add('opacity-0');
            setTimeout(() => {
                bar.style.transition = 'none';
                bar.style.width = '0%';
            }, 200);
        }, 150);
    }

    // Jalan saat klik link navigasi internal
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;

        const href = link.getAttribute('href');
        const isExternal = link.target === '_blank' || link.hasAttribute('download');
        const isAnchorOrJs = !href || href.startsWith('#') || href.startsWith('javascript:');
        const isNewTabClick = e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0;

        if (isExternal || isAnchorOrJs || isNewTabClick || link.hasAttribute('data-no-loader')) {
            return;
        }

        startProgress();
    });

    // Jalan saat form di-submit (tanpa mengubah tampilan tombol)
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented || e.target.hasAttribute('data-no-loader')) return;
        startProgress();
    });

    // Reset saat pengguna menekan tombol Back browser
    window.addEventListener('pageshow', finishProgress);
})();
</script>