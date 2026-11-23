const carousel = document.querySelector('[data-niche-carousel]');
if (carousel) {
    const panels = [...carousel.querySelectorAll('[data-service-panel]')];
    const tabs = [...carousel.querySelectorAll('[data-niche]')];
    const images = JSON.parse(carousel.querySelector('[data-service-images]').textContent);
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const pause = carousel.querySelector('[data-pause]');
    let index = 0, rotation = 0, paused = reduced.matches, timer;
    const show = (next, manual = false) => {
        const previous = index;
        index = (next + panels.length) % panels.length;
        panels.forEach((panel, i) => { panel.hidden = i !== index; });
        tabs.forEach(tab => tab.setAttribute('aria-pressed', String(tab.dataset.niche === panels[index].dataset.nicheName)));
        rotation += next < previous ? 45 : -45;
        carousel.querySelector('.niche-wheel').style.setProperty('--wheel-rotation', `${rotation}deg`);
        carousel.querySelectorAll('[data-wheel-image]').forEach((image, slot) => image.setAttribute('href', images[(index + slot) % images.length] || 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22/%3E'));
        carousel.querySelector('[data-counter]').textContent = `${String(index + 1).padStart(2, '0')} / ${String(panels.length).padStart(2, '0')}`;
        if (manual) carousel.querySelector('[data-announcement]').textContent = `${panels[index].dataset.nicheName}: ${panels[index].querySelector('h2').textContent}`;
    }
    const stop = () => clearInterval(timer);
    const start = () => {
        stop();
        pause.textContent = paused ? 'Reproduzir' : 'Pausar';
        pause.setAttribute('aria-pressed', String(paused));
        if (!paused && !document.hidden && panels.length > 1 && !carousel.matches(':hover') && !carousel.contains(document.activeElement)) timer = setInterval(() => show(index + 1), 6000);
    }
    carousel.querySelector('[data-prev]').addEventListener('click', () => show(index - 1, true));
    carousel.querySelector('[data-next]').addEventListener('click', () => show(index + 1, true));
    tabs.forEach(tab => tab.addEventListener('click', () => show(panels.findIndex(panel => panel.dataset.nicheName === tab.dataset.niche), true)));
    pause.addEventListener('click', () => { paused = !paused; start(); });
    carousel.addEventListener('mouseenter', stop);
    carousel.addEventListener('mouseleave', start);
    carousel.addEventListener('focusin', stop);
    carousel.addEventListener('focusout', () => setTimeout(start, 0));
    document.addEventListener('visibilitychange', start);
    reduced.addEventListener('change', () => { paused = reduced.matches; start(); });
    const visual = carousel.querySelector('.niche-visual');
    let dragStart = null;
    visual.addEventListener('pointerdown', event => {
        if (event.button !== 0 || panels.length < 2) return;
        dragStart = { x: event.clientX, y: event.clientY };
        visual.setPointerCapture(event.pointerId);
        stop();
    });
    visual.addEventListener('pointerup', event => {
        if (!dragStart) return;
        const dx = event.clientX - dragStart.x;
        const dy = event.clientY - dragStart.y;
        const distance = Math.abs(dx) > Math.abs(dy) ? dx : dy;
        if (Math.abs(distance) > 35) show(index + (distance < 0 ? 1 : -1), true);
        dragStart = null;
        start();
    });
    visual.addEventListener('pointercancel', () => { dragStart = null; start(); });
    visual.addEventListener('keydown', event => {
        if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) return;
        event.preventDefault();
        show(index + (['ArrowRight', 'ArrowDown'].includes(event.key) ? 1 : -1), true);
    });
    start();
}
