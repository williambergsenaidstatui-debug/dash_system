(() => {
    const selector = '[data-dashsports-live][id]';
    if (!document.querySelector(selector)) return;

    let stopped = false;
    let timer;
    const schedule = () => {
        if (!stopped) timer = window.setTimeout(refresh, 15000);
    };
    async function refresh() {
        if (document.hidden) return schedule();
        try {
            const response = await fetch(window.location.href, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                signal: AbortSignal.timeout(10000),
            });
            if (response.redirected || [401, 403, 419].includes(response.status)) {
                stopped = true;
                return;
            }
            if (!response.ok) return;
            const next = new DOMParser().parseFromString(await response.text(), 'text/html');
            document.querySelectorAll(selector).forEach(current => {
                const fresh = next.getElementById(current.id);
                if (!fresh?.hasAttribute('data-dashsports-live')) return;
                const active = current.contains(document.activeElement) ? document.activeElement : null;
                const preserveInteraction = current.hasAttribute('data-dashsports-live-preserve');
                if (active && (!preserveInteraction || active.closest('form, input, textarea, select, [contenteditable]'))) return;
                const preserved = preserveInteraction ? [...current.querySelectorAll('[data-dashsports-preserve][id]')].map(element => ({
                    id: element.id,
                    top: element.scrollTop,
                    left: element.scrollLeft,
                    open: element instanceof HTMLDetailsElement ? element.open : null,
                })) : [];
                const focusId = active?.id;
                // Only read-only panels are refreshed; score forms keep unsaved changes.
                current.innerHTML = fresh.innerHTML;
                current.className = fresh.className;
                preserved.forEach(state => {
                    const element = document.getElementById(state.id);
                    if (!element || !current.contains(element)) return;
                    element.scrollTop = state.top;
                    element.scrollLeft = state.left;
                    if (state.open !== null) element.open = state.open;
                });
                if (focusId) document.getElementById(focusId)?.focus({preventScroll: true});
            });
        } catch {
            // Temporary network failures retry on the next interval.
        } finally {
            schedule();
        }
    }
    window.addEventListener('pagehide', () => {
        stopped = true;
        window.clearTimeout(timer);
    });
    schedule();
})();
