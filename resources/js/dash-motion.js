// Reversible scroll entrances/exits; content stays visible without JavaScript.
const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
const textHoverPreference = window.matchMedia('(hover: hover) and (pointer: fine)');

document.querySelectorAll('.swiss-home h1, .swiss-home h2').forEach((heading) => {
    const surfaces = [heading, ...heading.querySelectorAll('em, span')];
    surfaces.forEach((surface) => {
        surface.style.setProperty('--text-base-gradient', getComputedStyle(surface).backgroundImage);
    });

    heading.addEventListener('pointermove', (event) => {
        if (!textHoverPreference.matches || event.pointerType === 'touch') return;

        surfaces.forEach((surface) => {
            const bounds = surface.getBoundingClientRect();
            surface.style.setProperty('--text-pointer-x', `${event.clientX - bounds.left}px`);
            surface.style.setProperty('--text-pointer-y', `${event.clientY - bounds.top}px`);
            surface.classList.add('has-text-spotlight');
        });
    });

    const clearSpotlight = () => surfaces.forEach(surface => surface.classList.remove('has-text-spotlight'));
    heading.addEventListener('pointerleave', clearSpotlight);
    heading.addEventListener('pointercancel', clearSpotlight);
    textHoverPreference.addEventListener('change', clearSpotlight);
});

const motionElements = document.querySelectorAll('.dash-hero-copy, .dash-section-heading, .dash-service, .dash-project, .dash-method-layout > div, .dash-method-steps li, .dash-voice-grid figure, .dash-footer-cta, .dash-blueprint-aside, .dash-blueprint-drawing, .dash-about .team-heading, .dash-about .team-card, .dash-contact .contact-hero__inner, .dash-contact .channels, .dash-contact .form-wrap, .services-hero-copy, .solutions-workspace, .experience-config-header, .services-final-grid');
if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(({ target, isIntersecting }) => {
            const show = isIntersecting || motionPreference.matches;
            target.classList.toggle('motion-in', show);
            target.classList.toggle('motion-out', !show);
        });
    }, { threshold: .08 });
    motionElements.forEach((element) => {
        element.dataset.motion = '';
        observer.observe(element);
    });
    motionPreference.addEventListener('change', () => {
        motionElements.forEach(element => {
            element.classList.remove('motion-out');
            observer.unobserve(element);
            observer.observe(element);
        });
    });
}
