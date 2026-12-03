(() => {
    const draw = () => document.querySelectorAll('.public-bracket').forEach(bracket => {
        const svg = bracket.querySelector('svg');
        const bounds = bracket.getBoundingClientRect();
        svg.setAttribute('width', bracket.scrollWidth);
        svg.setAttribute('height', bracket.offsetHeight);
        svg.replaceChildren();
        const matches = [...bracket.querySelectorAll('[data-game-id]')];
        const byId = new Map(matches.map(match => [match.dataset.gameId, match]));
        matches.forEach(match => {
            const source = match.getBoundingClientRect();
            [[match.dataset.nextGame, match.dataset.nextSlot], [match.dataset.loserNextGame, match.dataset.loserNextSlot]].forEach(([id, slot]) => {
                const targetMatch = byId.get(id);
                if (!targetMatch) return;
                const target = targetMatch.getBoundingClientRect();
                const x = source.right - bounds.left;
                const y = source.top + source.height / 2 - bounds.top;
                const endX = target.left - bounds.left;
                const endY = target.top + target.height * (slot === 'home' ? .35 : .7) - bounds.top;
                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('d', `M ${x} ${y} H ${(x + endX) / 2} V ${endY} H ${endX}`);
                svg.appendChild(path);
            });
        });
    });
    let frame;
    const schedule = () => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(draw);
    };
    const panel = document.getElementById('publicResults');
    if (!panel) return;
    // Live refresh replaces this panel's children every 15 seconds.
    new MutationObserver(schedule).observe(panel, {childList: true});
    new ResizeObserver(schedule).observe(panel);
    schedule();
})();
