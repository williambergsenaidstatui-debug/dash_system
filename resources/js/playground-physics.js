export const clamp = (value, min, max) => Math.max(min, Math.min(Math.max(min, max), value));

// Time-based integration keeps throws consistent on both 60 Hz and 120 Hz displays.
export function stepBody(body, dt, width, height, gravity = 1100) {
    if (body.held) return;
    body.vy += gravity * dt;
    body.x += body.vx * dt;
    body.y += body.vy * dt;
    const right = Math.max(0, width - body.width);
    const floor = Math.max(0, height - body.height);
    if (body.x < 0 || body.x > right) {
        body.x = clamp(body.x, 0, right);
        body.vx *= -0.55;
    }
    if (body.y < 0) {
        body.y = 0;
        body.vy = Math.abs(body.vy) * 0.55;
    }
    if (body.y >= floor) {
        body.y = floor;
        body.vy = Math.abs(body.vy) < 70 ? 0 : -Math.abs(body.vy) * 0.5;
        body.vx *= Math.pow(0.04, dt);
        if (Math.abs(body.vx) < 4) body.vx = 0;
    }
}

export function separateBodies(a, b) {
    const overlapX = Math.min(a.x + a.width, b.x + b.width) - Math.max(a.x, b.x);
    const overlapY = Math.min(a.y + a.height, b.y + b.height) - Math.max(a.y, b.y);
    if (overlapX <= 0 || overlapY <= 0 || (a.held && b.held)) return;
    const axis = overlapX < overlapY ? 'x' : 'y';
    const velocity = axis === 'x' ? 'vx' : 'vy';
    const size = axis === 'x' ? 'width' : 'height';
    const direction = a[axis] + a[size] / 2 < b[axis] + b[size] / 2 ? -1 : 1;
    const overlap = axis === 'x' ? overlapX : overlapY;
    const share = a.held || b.held ? 1 : 0.5;
    if (!a.held) a[axis] += direction * overlap * share;
    if (!b.held) b[axis] -= direction * overlap * share;
    const relative = (a[velocity] - b[velocity]) * direction;
    if (relative < 0) {
        const impulse = -relative * 0.65;
        if (!a.held) a[velocity] += impulse * direction;
        if (!b.held) b[velocity] -= impulse * direction;
    }
}
