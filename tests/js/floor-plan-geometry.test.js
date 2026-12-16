import test from 'node:test';
import assert from 'node:assert/strict';
import { planDimensions, layoutBounds, renderedLayoutBounds, tablePlacement, distributeTables, tablesForCategory, tablesForPlan, automaticPlanDimensions } from '../../resources/js/floor-geometry.js';

test('empty and invalid plans fall back to safe full-plan dimensions', () => {
    assert.deepEqual(planDimensions({ width: 0, height: -2 }), { width: 800, height: 520 });
    assert.deepEqual(layoutBounds({ plan: { width: 100, height: 50 } }), { x: 0, y: 0, width: 100, height: 50 });
});

test('saved layout bounds always include full plan dimensions and rotated assigned geometry', () => {
    assert.deepEqual(layoutBounds({
        plan: { width: 100, height: 80 },
        elements: [{ x: 120, y: 20, width: 40, height: 20, rotation: 45 }],
    }), { x: 0, y: 0, width: 161.21320343559643, height: 80 });
});

test('rendered bounds include every assigned center-origin table beyond saved geometry', () => {
    const bounds = renderedLayoutBounds({
        plan: { width: 100, height: 80 },
        elements: [{ x: 10, y: 10, width: 20, height: 20 }],
        tables: [
            { x: 240, y: 120, width: 100, height: 40, rotation: 90 },
            { x: 30, y: 30, width: 20, height: 20, rotation: 0 },
        ],
    });
    assert.deepEqual(bounds, { x: 0, y: 0, width: 260, height: 170 });
});

test('layout bounds rotate center-origin labels with their element', () => {
    const bounds = layoutBounds({ plan: { width: 100, height: 100 }, elements: [{ x: 10, y: 10, width: 20, height: 10, rotation: 90, label: 'Mesa', label_x: 0, label_y: 20, label_width: 30, label_height: 10 }] });
    assert.ok(Math.abs(bounds.x + 5) < 1e-9);
    assert.ok(Math.abs(bounds.y) < 1e-9);
    assert.equal(bounds.width, 105);
    assert.equal(bounds.height, 100);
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
    const bounds = automaticPlanDimensions(tables, plan);

    assert.equal(first.length, tables.length);
    assert.deepEqual(first, second);
    assert.equal(new Set(first.map(table => `${table.x},${table.y}`)).size, tables.length);
    for (const table of first) {
        assert.ok(table.x - table.width / 2 >= 0);
        assert.ok(table.y - table.height / 2 >= 0);
        assert.ok(table.x + table.width / 2 <= bounds.width);
        assert.ok(table.y + table.height / 2 <= bounds.height);
    }
});

test('automatic distributions are independent by category and preserve IDs', () => {
    const tables = [
        { id: 1, tipo: 'consumo', width: 100, height: 70 },
        { id: 2, tipo: 'billar', width: 100, height: 70 },
        { id: 3, tipo: 'consumo', width: 100, height: 70 },
        { id: 4, tipo: 'billar', width: 100, height: 70 },
    ];
    const plan = { width: 800, height: 520 };
    const pool = distributeTables(tables.filter(table => table.tipo !== 'consumo'), plan);
    const social = distributeTables(tables.filter(table => table.tipo === 'consumo'), plan);
    assert.deepEqual(pool.map(table => table.id), [2, 4]);
    assert.deepEqual(social.map(table => table.id), [1, 3]);
    assert.deepEqual(pool.map(({ x, y }) => [x, y]), social.map(({ x, y }) => [x, y]));
    for (const group of [pool, social]) {
        assert.equal(group.some(table => table.unplaced), false);
        assert.notDeepEqual(group[0] && [group[0].x, group[0].y], group[1] && [group[1].x, group[1].y]);
    }
});

test('category placement ignores generated API coordinates but preserves saved table geometry', () => {
    const tables = [
        { id: 1, tipo: 'billar', x: 80, y: 80, width: 180, height: 120, layout: { x: 80, y: 80 } },
        { id: 2, tipo: 'billar', x: 260, y: 80, width: 180, height: 120, layout: { x: 260, y: 80 } },
    ];
    const savedElement = { mesa_id: 1, x: 100, y: 120, width: 180, height: 120, rotation: 25 };
    const placed = tablesForCategory(tables, [savedElement], { width: 800, height: 520 }, false);

    assert.deepEqual(placed[0], { ...tables[0], x: 190, y: 180, rotation: 25, layout: savedElement, unplaced: false });
    assert.equal(placed[1].unplaced, undefined);
    assert.notDeepEqual([placed[1].x, placed[1].y], [tables[1].x, tables[1].y]);
});

test('automatic logical bounds expand with table quantity and distributions remain fitted', () => {
    for (const count of [1, 4, 8, 16, 32, 50, 100]) {
        const tables = Array.from({ length: count }, (_, id) => ({ id, width: 180, height: 120 }));
        const plan = { width: 800, height: 520 };
        const dimensions = automaticPlanDimensions(tables, plan);
        const placements = distributeTables(tables, plan);
        assert.equal(placements.filter(table => !table.unplaced).length, count);
        if (count >= 32) assert.ok(dimensions.width > 800 || dimensions.height > 520);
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
    const dimensions = automaticPlanDimensions(tables, plan);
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
        assert.ok(rect.right <= dimensions.width + 1e-8 && rect.bottom <= dimensions.height + 1e-8);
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
