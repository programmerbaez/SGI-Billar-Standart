const finite = (value, fallback = 0) => Number.isFinite(Number(value)) ? Number(value) : fallback;

export function planDimensions(plan) {
    const rawWidth = Number(plan?.width);
    const rawHeight = Number(plan?.height);
    const width = Number.isFinite(rawWidth) && rawWidth > 0 ? rawWidth : 800;
    const height = Number.isFinite(rawHeight) && rawHeight > 0 ? rawHeight : 520;

    return {
        width,
        height,
    };
}

export function automaticPlanDimensions(tables, plan, occupied = []) {
    const dimensions = planDimensions(plan);
    const count = tables.length + occupied.length;
    const columns = Math.max(1, Math.ceil(Math.sqrt(count * dimensions.width / dimensions.height)));
    const rows = Math.max(1, Math.ceil(count / columns));
    const tableWidth = Math.max(1, ...tables.map(table => finite(table.width, 180)));
    const tableHeight = Math.max(1, ...tables.map(table => finite(table.height, 120)));

    return {
        width: Math.max(dimensions.width, columns * (tableWidth + 8)),
        height: Math.max(dimensions.height, rows * (tableHeight + 8)),
    };
}

function rotatedRect(item) {
    const x = finite(item?.x);
    const y = finite(item?.y);
    const width = finite(item?.width);
    const height = finite(item?.height);

    if (width <= 0 || height <= 0) return null;

    const radians = finite(item?.rotation) * Math.PI / 180;
    const boundsWidth = Math.abs(width * Math.cos(radians)) + Math.abs(height * Math.sin(radians));
    const boundsHeight = Math.abs(width * Math.sin(radians)) + Math.abs(height * Math.cos(radians));
    const centerX = x + width / 2;
    const centerY = y + height / 2;

    return {
        left: centerX - boundsWidth / 2,
        top: centerY - boundsHeight / 2,
        right: centerX + boundsWidth / 2,
        bottom: centerY + boundsHeight / 2,
    };
}

function union(first, second) {
    if (!first) return second;
    if (!second) return first;

    return {
        left: Math.min(first.left, second.left),
        top: Math.min(first.top, second.top),
        right: Math.max(first.right, second.right),
        bottom: Math.max(first.bottom, second.bottom),
    };
}

function labelRect(item) {
    const label = typeof item?.label === 'string' ? item.label.trim() : '';
    if (!label) return null;

    const width = Math.max(1, finite(item.label_width, finite(item.width, 180) * .68));
    const height = Math.max(1, finite(item.label_height, 18));
    const centerX = finite(item.x) + finite(item.width, 180) / 2;
    const centerY = finite(item.y) + finite(item.height, 120) / 2;
    const x = finite(item.label_x, 0);
    const y = finite(item.label_y, 0);
    const radians = finite(item.rotation) * Math.PI / 180;
    const labelCenterX = centerX + x * Math.cos(radians) - y * Math.sin(radians);
    const labelCenterY = centerY + x * Math.sin(radians) + y * Math.cos(radians);
    const boundsWidth = Math.abs(width * Math.cos(radians)) + Math.abs(height * Math.sin(radians));
    const boundsHeight = Math.abs(width * Math.sin(radians)) + Math.abs(height * Math.cos(radians));

    return {
        left: labelCenterX - boundsWidth / 2,
        top: labelCenterY - boundsHeight / 2,
        right: labelCenterX + boundsWidth / 2,
        bottom: labelCenterY + boundsHeight / 2,
    };
}

function centeredRect(item) {
    const width = Math.max(1, finite(item?.width, 180));
    const height = Math.max(1, finite(item?.height, 120));
    return rotatedRect({
        x: finite(item?.x) - width / 2,
        y: finite(item?.y) - height / 2,
        width,
        height,
        rotation: finite(item?.rotation),
    });
}

function intersects(first, second, gap = 0) {
    return first.left < second.right + gap
        && first.right + gap > second.left
        && first.top < second.bottom + gap
        && first.bottom + gap > second.top;
}

export function distributeTables(tables, plan, occupied = []) {
    if (!tables.length) return [];

    tables = [...tables];
    const dimensions = automaticPlanDimensions(tables, plan, occupied);
    const totalCount = tables.length + occupied.length;
    const aspect = dimensions.width / dimensions.height;
    const baseColumns = Math.max(1, Math.ceil(Math.sqrt(totalCount * aspect)));
    const baseRows = Math.max(1, Math.ceil(totalCount / baseColumns));
    const fixedBounds = occupied.map(centeredRect).filter(Boolean);
    const minimumScale = Number.EPSILON;
    let bestPlacements = [];

    for (let density = 1; density <= 64; density *= 2) {
        const columns = baseColumns * density;
        const rows = baseRows * density;
        if (columns * rows > 300000) break;
        const cellWidth = dimensions.width / columns;
        const cellHeight = dimensions.height / rows;
        const gap = Math.min(8, cellWidth * 0.1, cellHeight * 0.1);
        const placements = [];
        let slot = 0;

        for (const table of tables) {
            const sourceWidth = Math.max(1, finite(table.width, 180));
            const sourceHeight = Math.max(1, finite(table.height, 120));
            const radians = finite(table.rotation) * Math.PI / 180;
            const rotatedWidth = Math.abs(sourceWidth * Math.cos(radians)) + Math.abs(sourceHeight * Math.sin(radians));
            const rotatedHeight = Math.abs(sourceWidth * Math.sin(radians)) + Math.abs(sourceHeight * Math.cos(radians));
            const scale = Math.min(1, Math.max(0, cellWidth - gap) / rotatedWidth, Math.max(0, cellHeight - gap) / rotatedHeight);
            if (scale <= minimumScale) break;
            const width = sourceWidth * scale;
            const height = sourceHeight * scale;
            let placement = null;

            while (slot < columns * rows) {
                const index = slot++;
                const column = index % columns;
                const row = Math.floor(index / columns);
                const x = (column + 0.5) * cellWidth;
                const y = (row + 0.5) * cellHeight;
                const bounds = centeredRect({ x, y, width, height, rotation: table.rotation });
                const inside = bounds.left >= 0 && bounds.top >= 0
                    && bounds.right <= dimensions.width && bounds.bottom <= dimensions.height;

                const intersectsFixed = fixedBounds.some(used => intersects(bounds, used, gap));
                if (inside && !intersectsFixed) {
                    placement = { ...table, x, y, width, height };
                    break;
                }
            }

            if (!placement) break;

            placements.push(placement);
        }

        if (placements.length > bestPlacements.length) bestPlacements = placements;
        if (bestPlacements.length === tables.length) return bestPlacements;

        if (cellWidth < dimensions.width * minimumScale / Math.max(1, Math.abs(Math.cos(Math.PI / 4)) + Math.abs(Math.sin(Math.PI / 4)))
            && cellHeight < dimensions.height * minimumScale / Math.max(1, Math.abs(Math.cos(Math.PI / 4)) + Math.abs(Math.sin(Math.PI / 4)))) {
            break;
        }
    }

    const placedIds = new Set(bestPlacements.map(table => table.id));
    return [
        ...bestPlacements,
        ...tables.filter(table => !placedIds.has(table.id)).map(({ x, y, ...table }) => ({ ...table, x: undefined, y: undefined, unplaced: true })),
    ];
}

export function tablesForCategory(tables, elements, plan, social) {
    const category = tables.filter(table => (table.tipo === 'consumo') === social);
    const positioned = new Map(elements.filter(element => element.mesa_id).map(element => [Number(element.mesa_id), element]));
    const saved = category.filter(table => positioned.has(table.id) && !table.unplaced)
        .map(table => ({ ...table, ...tablePlacement(positioned.get(table.id)), layout: positioned.get(table.id), unplaced: false }));
    const savedIds = new Set(saved.map(table => table.id));
    const fallback = category.filter(table => !savedIds.has(table.id));

    return [...saved, ...distributeTables(fallback, plan, saved)];
}

export function tablesForPlan(tables, selectedPlanId, activePlanId, assignedMesaIds = []) {
    if (String(selectedPlanId) === String(activePlanId)) return tables;
    const assigned = assignedMesaIds instanceof Set ? assignedMesaIds : new Set(assignedMesaIds);
    return tables.filter(table => assigned.has(Number(table.id)));
}

export function layoutBounds({ plan, zones = [], elements = [], walls = [] } = {}) {
    let bounds = null;
    const dimensions = planDimensions(plan);
    bounds = union(bounds, { left: 0, top: 0, right: dimensions.width, bottom: dimensions.height });

    for (const item of [...zones, ...elements, ...walls]) {
        bounds = union(bounds, rotatedRect(item));
        if (item?.label) bounds = union(bounds, labelRect(item));
    }

    return {
        x: bounds.left,
        y: bounds.top,
        width: Math.max(1, bounds.right - bounds.left),
        height: Math.max(1, bounds.bottom - bounds.top),
    };
}

export function renderedLayoutBounds({ plan, zones = [], elements = [], walls = [], tables = [] } = {}) {
    const bounds = layoutBounds({ plan, zones, elements, walls });
    let edges = {
        left: bounds.x,
        top: bounds.y,
        right: bounds.x + bounds.width,
        bottom: bounds.y + bounds.height,
    };

    for (const table of tables) {
        const tableBounds = centeredRect(table);
        if (tableBounds) edges = union(edges, tableBounds);
    }

    return {
        x: edges.left,
        y: edges.top,
        width: Math.max(1, edges.right - edges.left),
        height: Math.max(1, edges.bottom - edges.top),
    };
}

export function tablePlacement(element, fallback = {}) {
    const width = Math.max(1, finite(element?.width, 180));
    const height = Math.max(1, finite(element?.height, 120));
    if (!element) return { ...fallback, width: finite(fallback.width, 180), height: finite(fallback.height, 120), rotation: finite(fallback.rotation) };
    return {
        x: finite(element.x) + width / 2,
        y: finite(element.y) + height / 2,
        width,
        height,
        rotation: finite(element.rotation),
    };
}
