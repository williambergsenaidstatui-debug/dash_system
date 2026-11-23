import test from 'node:test';
import assert from 'node:assert/strict';
import { clamp, stepBody, separateBodies } from '../../resources/js/playground-physics.js';

const body = (overrides = {}) => ({ x: 100, y: 100, width: 80, height: 40, vx: 0, vy: 0, held: false, ...overrides });

test('gravity accelerates falling pieces and preserves held pieces', () => {
    const falling = body();
    stepBody(falling, 1 / 60, 800, 600);
    assert.ok(falling.vy > 0 && falling.y > 100);
    const held = body({ held: true, vx: 100, vy: 200 });
    const before = { ...held };
    stepBody(held, 1 / 60, 800, 600);
    assert.deepEqual(held, before);
});

test('throws rebound within the viewport and eventually settle', () => {
    const piece = body({ x: 715, vx: 1200, vy: -900 });
    stepBody(piece, 1 / 60, 800, 600);
    assert.ok(piece.vx < 0);
    for (let i = 0; i < 1200; i++) {
        stepBody(piece, 1 / 60, 800, 600);
        assert.ok(piece.x >= 0 && piece.x <= 720);
        assert.ok(piece.y >= 0 && piece.y <= 560);
    }
    assert.equal(piece.y, 560);
    assert.equal(piece.vx, 0);
    assert.equal(piece.vy, 0);
});

test('collisions separate pieces and transfer momentum', () => {
    const a = body({ x: 100, vx: 200 });
    const b = body({ x: 170 });
    separateBodies(a, b);
    assert.ok(a.x + a.width <= b.x);
    assert.ok(b.vx > 0 && a.vx < 200);
});

test('collisions do not move a piece held by the pointer', () => {
    const held = body({ held: true });
    const moving = body({ x: 170, vx: -200 });
    separateBodies(held, moving);
    assert.equal(held.x, 100);
    assert.ok(moving.x >= held.x + held.width);
});

test('falling distance is consistent across refresh rates', () => {
    const a = body();
    const b = body();
    for (let i = 0; i < 30; i++) stepBody(a, 1 / 60, 1000, 1000);
    for (let i = 0; i < 60; i++) stepBody(b, 1 / 120, 1000, 1000);
    assert.ok(Math.abs(a.y - b.y) < 3);
    assert.ok(Math.abs(a.vy - b.vy) < 0.001);
});

test('tiny viewports cannot generate negative positions', () => {
    const piece = body();
    stepBody(piece, 1 / 60, 20, 20);
    assert.equal(piece.x, 0);
    assert.equal(piece.y, 0);
    assert.equal(clamp(30, 0, -50), 0);
});
