import { clamp, stepBody, separateBodies } from './playground-physics';

const controls = document.querySelector('.dash-play');
if (controls) initPlayground();

function initPlayground() {
    const root = document.documentElement;
    const themeButton = document.querySelector('[data-theme-toggle]');
    const themeControl = themeButton?.closest('.dash-theme-control');
    if (!themeControl) return;
    const torchButton = controls.querySelector('[data-flashlight-toggle]');
    const status = controls.querySelector('[data-play-status]');
    const torch = document.querySelector('.dash-flashlight');
    const canvas = document.querySelector('.dash-confetti');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const finePointer = matchMedia('(hover: hover) and (pointer: fine)');
    let escapes = 0;
    let torchEnabled = false;
    let gravityCleanup = null;
    const announce = message => { status.textContent = message; };

    controls.hidden = false;
    themeControl.hidden = false;
    const isDark = () => root.dataset.theme === 'dark';
    function syncTheme() {
        const dark = isDark();
        themeButton.setAttribute('aria-checked', String(dark));
        themeButton.title = dark ? 'Ativar modo claro' : 'Ativar modo escuro';
        torchButton.hidden = !dark;
        torchButton.disabled = !finePointer.matches;
        torchButton.title = finePointer.matches ? 'Ilumine a página com o cursor' : 'A lanterna precisa de um mouse ou trackpad';
        if (!dark || !finePointer.matches) torchEnabled = false;
        torch.hidden = !torchEnabled;
        torchButton.setAttribute('aria-pressed', String(torchEnabled));
        torchButton.setAttribute('aria-label', torchEnabled ? 'Desligar lanterna' : 'Ligar lanterna');
    }
    syncTheme();
    finePointer.addEventListener('change', syncTheme);
    themeButton.addEventListener('pointerenter', event => {
        if (isDark() || escapes >= 2 || reduced.matches || !finePointer.matches || event.pointerType !== 'mouse') return;
        const travel = themeControl.clientWidth - themeButton.offsetWidth;
        if (travel <= 0) return;
        escapes++;
        themeButton.style.transform = `translateX(${escapes === 1 ? travel : 0}px)`;
        themeButton.title = escapes === 1 ? 'Opa! Tenta me pegar…' : 'Tudo bem, agora eu deixo.';
        announce(themeButton.title);
    });
    themeButton.addEventListener('click', () => {
        root.dataset.theme = isDark() ? 'light' : 'dark';
        themeButton.style.transform = '';
        try { localStorage.setItem('dash-theme', root.dataset.theme); } catch { /* Theme still works without storage. */ }
        syncTheme();
        announce(isDark() ? 'Modo escuro ativado.' : 'Modo claro ativado.');
    });
    window.addEventListener('storage', event => {
        if (event.key !== 'dash-theme' && event.key !== null) return;
        root.dataset.theme = event.newValue === 'dark' ? 'dark' : 'light';
        syncTheme();
    });
    torchButton.addEventListener('click', () => {
        torchEnabled = !torchEnabled;
        syncTheme();
        announce(torchEnabled ? 'Lanterna ligada. Mova o mouse para iluminar.' : 'Lanterna desligada.');
    });
    let torchFrame = 0;
    let pointerX = innerWidth / 2;
    let pointerY = innerHeight / 2;
    document.addEventListener('pointermove', event => {
        if (!torchEnabled || event.pointerType === 'touch') return;
        pointerX = event.clientX;
        pointerY = event.clientY;
        torch.hidden = false;
        if (!torchFrame) torchFrame = requestAnimationFrame(() => {
            torch.style.setProperty('--torch-x', `${pointerX}px`);
            torch.style.setProperty('--torch-y', `${pointerY}px`);
            torchFrame = 0;
        });
    }, { passive: true });
    document.documentElement.addEventListener('pointerleave', () => { torch.hidden = true; });
    // Keep focused content readable when someone switches from a mouse to the keyboard.
    document.addEventListener('keydown', event => {
        if (event.key === 'Tab') torch.hidden = true;
        if (event.key === 'Escape') {
            torchEnabled = false;
            syncTheme();
        }
    });

    const burst = createConfetti(canvas, reduced);
    let clicks = 0;
    let lastClick = 0;
    document.addEventListener('click', event => {
        if (gravityCleanup || event.button !== 0 || event.detail === 0 || !isEmptySpace(event)) {
            clicks = 0;
            return;
        }
        const now = performance.now();
        clicks = now - lastClick < 650 ? clicks + 1 : 1;
        lastClick = now;
        if (clicks === 5) {
            clicks = 0;
            burst.fire(event.clientX, event.clientY);
            announce('Surpresa! Uma chuva de emojis para você.');
        }
    });
    document.querySelectorAll('[data-gravity-trigger]').forEach(trigger => {
        trigger.hidden = false;
        trigger.addEventListener('click', () => {
            if (gravityCleanup) return;
            burst.clear();
            torch.hidden = true;
            gravityCleanup = startGravity(trigger, reduced, () => {
                gravityCleanup = null;
                syncTheme();
                announce('Tudo de volta ao lugar.');
            });
        });
    });
    reduced.addEventListener('change', () => {
        burst.clear();
        gravityCleanup?.();
        themeButton.style.transform = '';
    });
    window.addEventListener('pagehide', () => {
        gravityCleanup?.();
        burst.clear();
        cancelAnimationFrame(torchFrame);
        torchFrame = 0;
    });
}

function isEmptySpace(event) {
    const target = event.target;
    if (!(target instanceof Element) || target.closest('a, button, input, select, textarea, label, summary, form, [role="button"], [contenteditable], [data-play-hint], .dash-play, nav, img, svg, canvas, video, iframe, h1, h2, h3, h4, p, blockquote, figcaption')) return false;
    if (window.getSelection()?.toString()) return false;
    // A container can have direct text nodes. Count its padding, but never its text.
    for (const node of target.childNodes) {
        if (node.nodeType !== Node.TEXT_NODE || !node.textContent.trim()) continue;
        const range = document.createRange();
        range.selectNodeContents(node);
        if ([...range.getClientRects()].some(rect => event.clientX >= rect.left && event.clientX <= rect.right && event.clientY >= rect.top && event.clientY <= rect.bottom)) return false;
    }
    return true;
}

function createConfetti(canvas, reduced) {
    const ctx = canvas.getContext('2d');
    const emojis = ['✨', '🚀', '💙', '⚡', '🎉', '🌙'];
    let particles = [];
    let frame = 0;
    let timer = 0;
    let previous = 0;
    function clear() {
        cancelAnimationFrame(frame);
        clearTimeout(timer);
        frame = 0;
        particles = [];
        canvas.hidden = true;
    }
    function draw(now) {
        const dt = Math.min((now - previous) / 1000, 0.033);
        previous = now;
        ctx.clearRect(0, 0, innerWidth, innerHeight);
        particles = particles.filter(p => p.life > 0 && p.y < innerHeight + 50);
        particles.forEach(p => {
            if (!reduced.matches) {
                p.vy += 850 * dt;
                p.x += p.vx * dt;
                p.y += p.vy * dt;
                p.angle += p.spin * dt;
                p.life -= dt;
            }
            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate(p.angle);
            ctx.globalAlpha = Math.min(1, p.life);
            ctx.font = `${p.size}px "Segoe UI Emoji", "Apple Color Emoji", sans-serif`;
            ctx.fillText(p.emoji, 0, 0);
            ctx.restore();
        });
        if (particles.length && !reduced.matches) frame = requestAnimationFrame(draw);
        else if (!reduced.matches) clear();
    }
    window.addEventListener('resize', clear);
    document.addEventListener('visibilitychange', () => { if (document.hidden) clear(); });
    return {
        clear,
        fire(x, y) {
            if (!ctx) return;
            clear();
            const dpr = Math.min(devicePixelRatio || 1, 2);
            canvas.width = innerWidth * dpr;
            canvas.height = innerHeight * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            canvas.hidden = false;
            particles = Array.from({ length: reduced.matches ? 8 : 54 }, (_, i) => ({
                x: x + (reduced.matches ? Math.cos(i * Math.PI / 4) * 50 : 0),
                y: y + (reduced.matches ? Math.sin(i * Math.PI / 4) * 50 : 0),
                vx: (Math.random() - 0.5) * 700, vy: -220 - Math.random() * 520,
                angle: 0, spin: (Math.random() - 0.5) * 5, life: 2 + Math.random(),
                size: 18 + Math.random() * 16, emoji: emojis[i % emojis.length],
            }));
            previous = performance.now();
            frame = requestAnimationFrame(draw);
            if (reduced.matches) timer = setTimeout(clear, 900);
        },
    };
}

function startGravity(trigger, reduced, onClose) {
    const layer = document.createElement('div');
    layer.className = 'dash-gravity';
    layer.setAttribute('role', 'dialog');
    layer.setAttribute('aria-modal', 'true');
    layer.setAttribute('aria-label', 'Brincadeira de gravidade');
    layer.innerHTML = '<div class="dash-gravity-panel"><p><strong>Você clicou. Soltou tudo.</strong>Arraste e solte. Use as setas no teclado. Esc para sair.</p><button type="button" class="dash-play-button">Restaurar página</button></div>';
    const closeButton = layer.querySelector('button');
    const candidates = [...document.querySelectorAll('main h1, main h2, main h3, main p, main img, footer h2, footer h3, footer p, .dash-footer-brand, .dash-footer-baseline > span')];
    const sources = candidates.filter(el => {
        const rect = el.getBoundingClientRect();
        const style = getComputedStyle(el);
        return !el.closest('form, [hidden], [aria-hidden="true"]') && style.visibility !== 'hidden' && Number(style.opacity) > 0 && rect.width > 20 && rect.height > 12 && rect.width < innerWidth - 16 && rect.height < innerHeight * 0.5 && rect.bottom > 0 && rect.top < innerHeight;
    }).filter((el, _, all) => !all.some(other => other !== el && other.contains(el))).slice(0, 18);
    const bodies = sources.map(source => {
        const rect = source.getBoundingClientRect();
        const piece = document.createElement('div');
        piece.className = 'dash-gravity-piece';
        // Transparent text needs its original surface to stay legible in either theme.
        let surface = source;
        while (surface) {
            const color = getComputedStyle(surface).backgroundColor;
            if (color !== 'transparent' && color !== 'rgba(0, 0, 0, 0)') {
                piece.style.backgroundColor = color;
                break;
            }
            surface = surface.parentElement;
        }
        piece.tabIndex = 0;
        piece.setAttribute('role', 'button');
        piece.setAttribute('aria-label', `Mover: ${(source.textContent.trim() || source.getAttribute('alt') || 'imagem').slice(0, 70)}. Use as setas.`);
        const clone = source.cloneNode(true);
        // Freeze appearance before leaving the original CSS ancestry; no live controls or duplicate IDs.
        const originals = [source, ...source.querySelectorAll('*')];
        [clone, ...clone.querySelectorAll('*')].forEach((el, i) => {
            const computed = getComputedStyle(originals[i]);
            for (const property of computed) el.style.setProperty(property, computed.getPropertyValue(property));
            for (const attribute of [...el.attributes]) {
                if (attribute.name === 'id' || attribute.name.startsWith('on') || attribute.name.startsWith('data-') || ['href', 'tabindex', 'autofocus'].includes(attribute.name)) el.removeAttribute(attribute.name);
            }
            el.style.animation = 'none';
            el.style.transition = 'none';
            el.style.pointerEvents = 'none';
        });
        clone.setAttribute('aria-hidden', 'true');
        clone.inert = true;
        Object.assign(clone.style, { margin: '0', transform: 'none', opacity: '1', visibility: 'visible', width: `${rect.width}px`, height: `${rect.height}px` });
        piece.style.width = `${rect.width}px`;
        piece.style.height = `${rect.height}px`;
        piece.append(clone);
        layer.append(piece);
        source.classList.add('dash-gravity-source');
        return { element: piece, x: clamp(rect.left, 0, innerWidth - rect.width), y: clamp(rect.top, 0, innerHeight - rect.height), width: rect.width, height: rect.height, vx: (Math.random() - 0.5) * 150, vy: -80, held: false };
    });
    const inertStates = [...document.body.children].map(el => [el, el.inert]);
    inertStates.forEach(([el]) => { el.inert = true; });
    const oldOverflow = document.documentElement.style.overflow;
    document.documentElement.style.overflow = 'hidden';
    document.body.append(layer);
    let frame = 0;
    let previous = 0;
    let quietFrames = 0;
    let closed = false;
    const events = new AbortController();
    const listen = (target, type, fn) => target.addEventListener(type, fn, { signal: events.signal });
    function render() {
        bodies.forEach(body => { body.element.style.transform = `translate3d(${body.x}px, ${body.y}px, 0)`; });
    }
    function tick(now) {
        const dt = Math.min((now - previous) / 1000, 0.025);
        previous = now;
        let moved = false;
        bodies.forEach(body => {
            body.lastX = body.x;
            body.lastY = body.y;
            stepBody(body, dt, innerWidth, innerHeight);
        });
        for (let i = 0; i < bodies.length; i++) {
            for (let j = i + 1; j < bodies.length; j++) separateBodies(bodies[i], bodies[j]);
        }
        bodies.forEach(body => {
            body.x = clamp(body.x, 0, innerWidth - body.width);
            body.y = clamp(body.y, 0, innerHeight - body.height);
            if (body.held || Math.abs(body.x - body.lastX) + Math.abs(body.y - body.lastY) > 0.2) moved = true;
        });
        render();
        quietFrames = moved ? 0 : quietFrames + 1;
        frame = quietFrames < 90 ? requestAnimationFrame(tick) : 0;
    }
    function wake() {
        quietFrames = 0;
        if (!frame && !reduced.matches && !document.hidden) {
            previous = performance.now();
            frame = requestAnimationFrame(tick);
        }
    }
    bodies.forEach(body => {
        let drag = null;
        listen(body.element, 'pointerdown', event => {
            if (event.button !== 0 || drag) return;
            event.preventDefault();
            body.element.focus({ preventScroll: true });
            body.element.setPointerCapture(event.pointerId);
            body.held = true;
            body.vx = body.vy = 0;
            drag = { id: event.pointerId, dx: event.clientX - body.x, dy: event.clientY - body.y, time: performance.now() };
            wake();
        });
        listen(body.element, 'pointermove', event => {
            if (!drag || drag.id !== event.pointerId) return;
            const now = performance.now();
            const dt = Math.max((now - drag.time) / 1000, 0.008);
            const x = clamp(event.clientX - drag.dx, 0, innerWidth - body.width);
            const y = clamp(event.clientY - drag.dy, 0, innerHeight - body.height);
            body.vx = clamp((x - body.x) / dt, -1600, 1600);
            body.vy = clamp((y - body.y) / dt, -1600, 1600);
            body.x = x;
            body.y = y;
            drag.time = now;
            render();
        });
        const release = event => {
            if (!drag || drag.id !== event.pointerId) return;
            if (event.type !== 'pointerup' || performance.now() - drag.time > 100) body.vx = body.vy = 0;
            drag = null;
            body.held = false;
            if (body.element.hasPointerCapture(event.pointerId)) body.element.releasePointerCapture(event.pointerId);
            wake();
        };
        ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(type => listen(body.element, type, release));
        listen(body.element, 'keydown', event => {
            const directions = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] };
            if (!directions[event.key]) return;
            event.preventDefault();
            const [x, y] = directions[event.key];
            body.x = clamp(body.x + x * 30, 0, innerWidth - body.width);
            body.y = clamp(body.y + y * 30, 0, innerHeight - body.height);
            body.vx = x * 450;
            body.vy = y * 450;
            render();
            wake();
        });
    });
    function close() {
        if (closed) return;
        closed = true;
        cancelAnimationFrame(frame);
        events.abort();
        layer.remove();
        sources.forEach(el => el.classList.remove('dash-gravity-source'));
        inertStates.forEach(([el, inert]) => { el.inert = inert; });
        document.documentElement.style.overflow = oldOverflow;
        trigger.focus({ preventScroll: true });
        onClose();
    }
    listen(closeButton, 'click', close);
    listen(window, 'resize', close);
    listen(document, 'visibilitychange', () => {
        if (document.hidden) { cancelAnimationFrame(frame); frame = 0; }
        else wake();
    });
    listen(layer, 'keydown', event => {
        if (event.key === 'Escape') { event.preventDefault(); close(); }
        if (event.key === 'Tab') {
            const focusable = [closeButton, ...bodies.map(body => body.element)];
            const current = focusable.indexOf(document.activeElement);
            event.preventDefault();
            focusable[(current + (event.shiftKey ? -1 : 1) + focusable.length) % focusable.length].focus({ preventScroll: true });
        }
    });
    render();
    wake();
    closeButton.focus({ preventScroll: true });
    return close;
}
