import test from 'node:test';
import assert from 'node:assert/strict';
import { planDimensions, layoutBounds, basePlanTransform, fitContentCamera, fitCamera, zoomCameraAtPoint, tablePlacement, distributeTables, tablesForPlan } from '../../resources/js/floor-geometry.js';

test('empty and invalid plans fall back to safe full-plan dimensions', () => {
    assert.deepEqual(planDimensions({ width: 0, height: -2 }), { width: 800, height: 520 });
    assert.deepEqual(layoutBounds({ plan: { width: 100, height: 50 } }), { x: 0, y: 0, width: 100, height: 50 });
});

test('layout bounds rotate center-origin labels with their element', () => {
    const bounds = layoutBounds({ plan: { width: 100, height: 100 }, elements: [{ x: 10, y: 10, width: 20, height: 10, rotation: 90, label: 'Mesa', label_x: 0, label_y: 20, label_width: 30, label_height: 10 }] });
    assert.ok(Math.abs(bounds.x + 5) < 1e-9);
    assert.ok(Math.abs(bounds.y) < 1e-9);
    assert.equal(bounds.width, 30);
    assert.equal(bounds.height, 30);
});

test('fit contains and centers bounds; pointer zoom preserves anchor', () => {
    const base = basePlanTransform({ width: 100, height: 100 }, { width: 200, height: 100 });
    const camera = fitCamera({ x: 10, y: 20, width: 50, height: 25 }, { width: 200, height: 100 }, base);
    assert.equal(camera.translateX + (base.x + 35 * base.scale) * camera.scale, 100);
    assert.equal(camera.translateY + (base.y + 32.5 * base.scale) * camera.scale, 50);
    const zoomed = zoomCameraAtPoint(camera, camera.scale * 2, { x: 75, y: 40 });
    assert.equal((75 - camera.translateX) / camera.scale, (75 - zoomed.translateX) / zoomed.scale);
    assert.equal((40 - camera.translateY) / camera.scale, (40 - zoomed.translateY) / zoomed.scale);
});

test('fit can contain plans at the maximum persisted dimensions', () => {
    const dimensions = { x: 0, y: 0, width: 10000, height: 10000 };
    const viewport = { width: 400, height: 300 };
    const camera = fitCamera(dimensions, viewport, { scale: 1, x: 0, y: 0 });

    assert.ok(camera.scale < 0.12);
    assert.ok(dimensions.width * camera.scale <= viewport.width - 64);
    assert.ok(dimensions.height * camera.scale <= viewport.height - 64);
});

test('content fit handles negative and rotated bounds across operational viewport sizes', () => {
    const counts = [1, 4, 8, 16, 24, 50, 100];
    const viewports = [
        { width: 360, height: 800 }, { width: 768, height: 1024 }, { width: 1024, height: 768 },
        { width: 1280, height: 800 }, { width: 1366, height: 768 }, { width: 1440, height: 900 },
        { width: 1920, height: 1080 },
    ];

    for (const count of counts) {
        const tables = Array.from({ length: count }, (_, index) => ({
            x: (index % 10) * 210 - 80,
            y: Math.floor(index / 10) * 150 + 140,
            width: index % 2 ? 240 : 180,
            height: index % 2 ? 110 : 120,
            rotation: index % 3 ? 0 : 45,
            label: `Table ${index + 1}`,
        }));
        const bounds = layoutBounds({ plan: { width: 2400, height: 1800 }, elements: tables });

        for (const viewport of viewports) {
            const camera = fitContentCamera(bounds, viewport, { paddingLeft: 20, paddingRight: 35, paddingTop: 16, paddingBottom: 24 });
            const left = bounds.x * camera.scale + camera.translateX;
            const top = bounds.y * camera.scale + camera.translateY;
            const right = (bounds.x + bounds.width) * camera.scale + camera.translateX;
            const bottom = (bounds.y + bounds.height) * camera.scale + camera.translateY;

            assert.ok(left >= 19.99 && top >= 15.99);
            assert.ok(right <= viewport.width - 34.99 && bottom <= viewport.height - 23.99);
        }
    }
});

test('element top-left is converted to a rendered table center while preserving dimensions and rotation', () => {
    assert.deepEqual(tablePlacement({ x: 25, y: 40, width: 200, height: 100, rotation: 30 }), {
        x: 125, y: 90, width: 200, height: 100, rotation: 30,
    });
});

test('fallback distribution places many tables at unique bounded positions deterministically', () => {
    const tables = Array.from({ length: 40 }, (_, id) => ({ id, width: 180, height: 120 }));
    const plan = { width: 1200, height: 800 };
    const first = distributeTables(tables, plan);
    const second = distributeTables(tables, plan);

    assert.equal(first.length, tables.length);
    assert.deepEqual(first, second);
    assert.equal(new Set(first.map(table => `${table.x},${table.y}`)).size, tables.length);
    for (const table of first) {
        assert.ok(table.x - table.width / 2 >= 0);
        assert.ok(table.y - table.height / 2 >= 0);
        assert.ok(table.x + table.width / 2 <= plan.width);
        assert.ok(table.y + table.height / 2 <= plan.height);
    }
});

test('fallback distribution avoids saved mesa bounds', () => {
    const fixed = [{ id: 999, x: 600, y: 400, width: 240, height: 160, rotation: 0 }];
    const tables = Array.from({ length: 40 }, (_, id) => ({ id, width: 180, height: 120, rotation: 0 }));
    const placed = distributeTables(tables, { width: 1200, height: 800 }, fixed);

    assert.equal(placed.some(table => table.unplaced), false);
    for (const table of placed.filter(table => !table.unplaced)) {
        const overlaps = Math.abs(table.x - fixed[0].x) < (table.width + fixed[0].width) / 2
            && Math.abs(table.y - fixed[0].y) < (table.height + fixed[0].height) / 2;
        assert.equal(overlaps, false);
    }
});

test('rotated fallback tables remain in plan and do not overlap each other', () => {
    const plan = { width: 1200, height: 800 };
    const tables = Array.from({ length: 40 }, (_, id) => ({
        id, width: 1000, height: 500, rotation: id % 2 === 0 ? 45 : 135,
    }));
    const placed = distributeTables(tables, plan);
    const drawable = placed.filter(table => !table.unplaced);
    assert.equal(drawable.length, tables.length);

    const bounds = table => {
        const radians = table.rotation * Math.PI / 180;
        const width = Math.abs(table.width * Math.cos(radians)) + Math.abs(table.height * Math.sin(radians));
        const height = Math.abs(table.width * Math.sin(radians)) + Math.abs(table.height * Math.cos(radians));
        return {
            left: table.x - width / 2,
            right: table.x + width / 2,
            top: table.y - height / 2,
            bottom: table.y + height / 2,
        };
    };
    const rectangles = drawable.map(bounds);
    for (const rect of rectangles) {
        assert.ok(rect.left >= -1e-8 && rect.top >= -1e-8);
        assert.ok(rect.right <= plan.width + 1e-8 && rect.bottom <= plan.height + 1e-8);
    }
    for (let first = 0; first < rectangles.length; first++) {
        for (let second = first + 1; second < rectangles.length; second++) {
            const a = rectangles[first], b = rectangles[second];
            const overlaps = a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top;
            assert.equal(overlaps, false);
        }
    }
});

test('fallback marks Mesa unplaced instead of overlapping a fully occupied plan', () => {
    const plan = { width: 1200, height: 800 };
    const tables = [{ id: 1, width: 180, height: 120, rotation: 0 }];
    const occupied = [{ id: 99, x: 600, y: 400, width: 1200, height: 800, rotation: 0 }];
    const [table] = distributeTables(tables, plan, occupied);

    assert.equal(table.unplaced, true);
    assert.equal(table.x, undefined);
    assert.equal(table.y, undefined);
});

test('selected inactive plan exposes only Mesa assigned to that plan', () => {
    const tables = [{ id: 1 }, { id: 2 }, { id: 3 }];
    assert.deepEqual(tablesForPlan(tables, 1, 1, [2]), tables);
    assert.deepEqual(tablesForPlan(tables, 2, 1, [2]), [{ id: 2 }]);
    assert.deepEqual(tablesForPlan(tables, 2, 1, new Set([3])), [{ id: 3 }]);
});
