const experience = document.querySelector('.dash-services-page');
if (experience) {
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    // Reveal the portfolio when a hero preview links to one of its projects.
    experience.querySelectorAll('.montage-screen').forEach(link => {
        link.addEventListener('click', () => {
            const target = document.getElementById(link.hash.slice(1));
            const portfolio = target?.closest('.experience-portfolio');
            if (portfolio) portfolio.open = true;
        });
    });
    const revealHash = () => {
        const target = document.getElementById(location.hash.slice(1));
        const portfolio = target?.closest('.experience-portfolio');
        if (portfolio) portfolio.open = true;
    };
    addEventListener('hashchange', revealHash);
    revealHash();

    const montage = experience.querySelector('[data-services-montage]');
    const finePointer = matchMedia('(hover: hover) and (pointer: fine)');
    if (montage) {
        const reel = montage.querySelector('.montage-reel');
        const window = montage.querySelector('.montage-window');
        const pauseButton = montage.querySelector('[data-montage-pause]');
        if (reel && pauseButton) {
            let userPaused = false;
            let inView = true;
            const syncPlayback = () => {
                montage.classList.toggle('is-loop-paused', userPaused || reducedMotion.matches);
                montage.classList.toggle('is-loop-suspended', !inView || document.hidden);
                pauseButton.disabled = reducedMotion.matches;
                pauseButton.textContent = reducedMotion.matches ? 'Imagens estáticas' : userPaused ? 'Reproduzir' : 'Pausar';
                pauseButton.setAttribute('aria-pressed', String(userPaused || reducedMotion.matches));
                pauseButton.setAttribute('aria-label', reducedMotion.matches ? 'Movimento reduzido ativado' : userPaused ? 'Reproduzir movimento das imagens' : 'Pausar movimento das imagens');
            };
            pauseButton.addEventListener('click', () => {
                userPaused = !userPaused;
                syncPlayback();
            });
            // Keep the original links reachable by keyboard; visual copies are
            // excluded from the tab order and from the accessibility tree.
            window.addEventListener('focusin', () => {
                montage.classList.add('is-keyboard-exploring');
                window.scrollTop = 0;
                window.scrollLeft = 0;
            });
            window.addEventListener('focusout', () => {
                queueMicrotask(() => {
                    if (!window.contains(document.activeElement)) {
                        montage.classList.remove('is-keyboard-exploring');
                        window.scrollTop = 0;
                        window.scrollLeft = 0;
                    }
                });
            });
            if ('IntersectionObserver' in globalThis) {
                new IntersectionObserver(([entry]) => {
                    inView = entry.isIntersecting;
                    syncPlayback();
                }, { threshold: 0 }).observe(montage);
            }
            document.addEventListener('visibilitychange', syncPlayback);
            reducedMotion.addEventListener('change', syncPlayback);
            syncPlayback();
        }
        let pointerFrame;
        montage.addEventListener('pointermove', event => {
            if (!finePointer.matches || reducedMotion.matches || event.pointerType === 'touch') return;
            cancelAnimationFrame(pointerFrame);
            pointerFrame = requestAnimationFrame(() => {
                const bounds = montage.getBoundingClientRect();
                montage.style.setProperty('--montage-x', `${(event.clientX - bounds.left - bounds.width / 2) * .025}px`);
                montage.style.setProperty('--montage-y', `${(event.clientY - bounds.top - bounds.height / 2) * .025}px`);
            });
        });
        const resetMontage = () => {
            cancelAnimationFrame(pointerFrame);
            montage.style.removeProperty('--montage-x');
            montage.style.removeProperty('--montage-y');
        };
        montage.addEventListener('pointerleave', resetMontage);
        montage.addEventListener('pointercancel', resetMontage);
        reducedMotion.addEventListener('change', resetMontage);
    }

    const exploreLinks = [...experience.querySelectorAll('.services-explore a')];
    const sections = exploreLinks.map(link => document.querySelector(link.hash)).filter(Boolean);
    let queued = false;
    const progress = () => {
        const range = document.documentElement.scrollHeight - innerHeight;
        experience.style.setProperty('--read-progress', range > 0 ? Math.min(1, Math.max(0, scrollY / range)) : 1);
        const active = sections.filter(section => section.getBoundingClientRect().top <= innerHeight * .4).at(-1);
        exploreLinks.forEach(link => {
            if (active && link.hash === `#${active.id}`) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
        queued = false;
    };
    const queueProgress = () => { if (!queued) { queued = true; requestAnimationFrame(progress); } };
    addEventListener('scroll', queueProgress, {passive:true});
    addEventListener('resize', queueProgress);
    new ResizeObserver(queueProgress).observe(document.body);
    progress();
}
