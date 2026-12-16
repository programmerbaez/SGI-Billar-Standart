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

    const dimensions = planDimensions(plan);
    const totalCount = tables.length + occupied.length;
    const aspect = dimensions.width / dimensions.height;
    const baseColumns = Math.max(1, Math.ceil(Math.sqrt(totalCount * aspect)));
    const baseRows = Math.max(1, Math.ceil(totalCount / baseColumns));
    const fixedBounds = occupied.map(centeredRect).filter(Boolean);
    const minimumScale = 0.025;
    let bestPlacements = [];

    for (let density = 1; density <= 16; density *= 2) {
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
            if (scale < minimumScale) break;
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

export function tablesForPlan(tables, selectedPlanId, activePlanId, assignedMesaIds = []) {
    if (String(selectedPlanId) === String(activePlanId)) return tables;
    const assigned = assignedMesaIds instanceof Set ? assignedMesaIds : new Set(assignedMesaIds);
    return tables.filter(table => assigned.has(Number(table.id)));
}

export function layoutBounds({ plan, zones = [], elements = [], walls = [] } = {}) {
    let bounds = null;

    for (const item of [...zones, ...elements, ...walls]) {
        bounds = union(bounds, rotatedRect(item));
        if (item?.label) bounds = union(bounds, labelRect(item));
    }

    if (bounds) {
        return {
            x: bounds.left,
            y: bounds.top,
            width: Math.max(1, bounds.right - bounds.left),
            height: Math.max(1, bounds.bottom - bounds.top),
        };
    }

    const dimensions = planDimensions(plan);

    return { x: 0, y: 0, width: dimensions.width, height: dimensions.height };
}

export function basePlanTransform(plan, viewport) {
    const dimensions = planDimensions(plan);
    const width = Math.max(1, finite(viewport?.width, 1));
    const height = Math.max(1, finite(viewport?.height, 1));
    const scale = Math.min(width / dimensions.width, height / dimensions.height);

    return {
        scale,
        x: (width - dimensions.width * scale) / 2,
        y: (height - dimensions.height * scale) / 2,
    };
}

export function clampScale(scale, minZoom = 0.01, maxZoom = 6) {
    return Math.min(maxZoom, Math.max(minZoom, finite(scale, 1)));
}

export function fitCamera(bounds, viewport, base, options = {}) {
    const width = Math.max(1, finite(viewport?.width, 1));
    const height = Math.max(1, finite(viewport?.height, 1));
    const margin = Math.max(0, finite(options.margin, 32));
    const contentWidth = Math.max(1, finite(bounds?.width, 1));
    const contentHeight = Math.max(1, finite(bounds?.height, 1));
    const safeBaseScale = Math.max(0.0001, finite(base?.scale, 1));
    const availableWidth = Math.max(1, width - margin * 2);
    const availableHeight = Math.max(1, height - margin * 2);
    const fitScale = clampScale(Math.min(
        availableWidth / (contentWidth * safeBaseScale),
        availableHeight / (contentHeight * safeBaseScale),
    ), options.minZoom, options.maxZoom);
    const centerX = finite(base?.x) + (finite(bounds?.x) + contentWidth / 2) * safeBaseScale;
    const centerY = finite(base?.y) + (finite(bounds?.y) + contentHeight / 2) * safeBaseScale;

    return {
        scale: fitScale,
        fitScale,
        translateX: width / 2 - centerX * fitScale,
        translateY: height / 2 - centerY * fitScale,
    };
}

export function fitContentCamera(bounds, viewport, options = {}) {
    const width = Math.max(0, finite(viewport?.width));
    const height = Math.max(0, finite(viewport?.height));
    const margin = Math.max(0, finite(options.margin, 16));
    const paddingLeft = Math.max(0, finite(options.paddingLeft, margin));
    const paddingRight = Math.max(0, finite(options.paddingRight, margin));
    const paddingTop = Math.max(0, finite(options.paddingTop, margin));
    const paddingBottom = Math.max(0, finite(options.paddingBottom, margin));
    const x = finite(bounds?.x);
    const y = finite(bounds?.y);
    const contentWidth = Math.max(1, finite(bounds?.width, 1));
    const contentHeight = Math.max(1, finite(bounds?.height, 1));
    const availableWidth = Math.max(1, width - paddingLeft - paddingRight);
    const availableHeight = Math.max(1, height - paddingTop - paddingBottom);
    const scale = clampScale(Math.min(availableWidth / contentWidth, availableHeight / contentHeight), 0.0001, options.maxZoom ?? 6);

    return {
        scale,
        fitScale: scale,
        translateX: paddingLeft + (availableWidth - contentWidth * scale) / 2 - x * scale,
        translateY: paddingTop + (availableHeight - contentHeight * scale) / 2 - y * scale,
    };
}

export function zoomCameraAtPoint(camera, requestedScale, point, options = {}) {
    const scale = clampScale(requestedScale, options.minZoom, options.maxZoom);
    const currentScale = Math.max(0.0001, finite(camera?.scale, 1));
    const translateX = finite(camera?.translateX);
    const translateY = finite(camera?.translateY);
    const x = finite(point?.x);
    const y = finite(point?.y);
    const worldX = (x - translateX) / currentScale;
    const worldY = (y - translateY) / currentScale;

    return {
        scale,
        fitScale: finite(camera?.fitScale, scale),
        translateX: x - worldX * scale,
        translateY: y - worldY * scale,
    };
}

export function cameraMatrix(base, camera) {
    const scale = finite(camera?.scale, 1);
    return `matrix(${finite(base?.scale, 1) * scale} 0 0 ${finite(base?.scale, 1) * scale} ${finite(base?.x) * scale + finite(camera?.translateX)} ${finite(base?.y) * scale + finite(camera?.translateY)})`;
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
