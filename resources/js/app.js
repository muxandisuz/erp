import Chart from 'chart.js/auto';

window.Chart = Chart;

document.addEventListener('DOMContentLoaded', () => {
    // 1. Yuqori yuklanish chizig'i (Top Navigation Progress Bar)
    const bar = document.getElementById('topProgressBar');
    const startProgress = () => {
        if (!bar) return;
        bar.style.opacity = '1';
        bar.style.width = '72%';
    };

    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;
        const href = link.getAttribute('href') || '';
        if (
            link.target === '_blank' ||
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            e.metaKey ||
            e.ctrlKey ||
            e.shiftKey
        ) {
            return;
        }
        startProgress();
    });

    document.addEventListener('submit', (e) => {
        if (e.target.target === '_blank') return;
        startProgress();
    });

    window.addEventListener('pageshow', () => {
        if (!bar) return;
        bar.style.width = '100%';
        setTimeout(() => {
            bar.style.opacity = '0';
            bar.style.width = '0%';
        }, 180);
    });

    // 2. KPI raqamlarini silliq sanab chiqarish (Count-up animatsiya)
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('[data-countup]').forEach((el) => {
            const target = Number(el.getAttribute('data-countup'));
            if (Number.isNaN(target) || target === 0) return;

            const suffix = el.getAttribute('data-suffix') || '';
            const duration = 560;
            const startTime = performance.now();

            const tick = (now) => {
                const progress = Math.min(1, (now - startTime) / duration);
                const eased = 1 - Math.pow(1 - progress, 4);
                const current = Math.round(target * eased);
                el.textContent = current.toLocaleString('ru-RU').replace(/,/g, ' ') + suffix;

                if (progress < 1) {
                    requestAnimationFrame(tick);
                } else {
                    el.textContent = Math.round(target).toLocaleString('ru-RU').replace(/,/g, ' ') + suffix;
                }
            };

            requestAnimationFrame(tick);
        });
    }
});
