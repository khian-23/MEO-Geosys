(function () {
    
    'use strict';

    const mapElement = document.getElementById('map');
    if (!mapElement || typeof d3 === 'undefined') {
        return;
    }
    function getMapHeight() {
        const measuredHeight = Math.max(mapElement.clientHeight || 0, 0);
        if (document.fullscreenElement === mapCard) {
            return Math.max(measuredHeight, 560);
        }
        return Math.max(measuredHeight, 480);
    }

    const tooltip = d3.select('#tooltip');
    const searchInput = document.getElementById('barangaySearch');
    const searchButton = document.getElementById('barangaySearchBtn');
    const searchList = document.getElementById('barangaySearchList');
    const infoPanel = document.getElementById('barangayInfoPanel');
    const statusText = document.getElementById('mapStatusText');
    const layerButtons = Array.from(document.querySelectorAll('[data-layer-toggle]'));
    const zoningDrawButtons = Array.from(document.querySelectorAll('[data-zone-draw]'));
    const finishDrawingButton = document.getElementById('finishDrawingBtn');
    const cancelDrawingButton = document.getElementById('cancelDrawingBtn');
    const deleteZoningButton = document.getElementById('deleteZoningBtn');
    const editZoningButton = document.getElementById('editZoningBtn');
    const zoningToolbarStatus = document.getElementById('zoningToolbarStatus');
    const zoningToolbarHint = document.getElementById('zoningToolbarHint');
    const mapCard = document.getElementById('mapCard');
    const mapCanvasShell = document.getElementById('mapCanvasShell');
    const fullscreenButton = document.getElementById('mapFullscreenBtn');
    const fullscreenButtonText = document.getElementById('mapFullscreenBtnText');
     const exitFullscreenButton = document.getElementById('mapExitFullscreenBtn');
    const saveInfraBtn = document.getElementById("saveInfraBtn");

    if (saveInfraBtn) {

        saveInfraBtn.addEventListener("click", (e) => {

            e.preventDefault();

            openAreaModal();

        });

    }
    const ZONING_STORAGE_KEY = 'meo-geosys-zoning-polygons';
    const ZONING_STYLES = {
          residential: {
        label: 'Residential',
        fill: 'rgba(147, 197, 253, 0.45)',
        stroke: '#60a5fa',
    },
        commercial: {
        label: 'Commercial',
        fill: 'rgba(253, 186, 116, 0.45)',
        stroke: '#fb923c',
    },

    agricultural: {
        label: 'Agricultural',
        fill: 'rgba(134, 239, 172, 0.45)',
        stroke: '#4ade80',
    },
};
    const state = {
        clientLotPolygon: null,
        zoningLoaded: false,
        selectedInfraId: null,
        height: getMapHeight(),
        width: Math.max(mapElement.clientWidth, 320),
        selectedBarangay: null,
        hoveredBarangay: null,
        transform: d3.zoomIdentity,
        lastRenderedZoom: 1,
        zoomFramePending: false,
        pendingZoomScale: 1,
        currentBuildingTier: null,
        datasets: null,
        buildingBuckets: null,
        renderedBuildings: [],
        zoningPolygons: [],
        namedBuildings: [],
        namedRoads: [],
        barangayIndex: new Map(),
        selectedZoningId: null,
        selectedLandType: null,
        drawing: {
            active: false,
            zoneType: null,
            points: [],
            hoverPoint: null,
            editing: false,
        },
        layerState: {
            barangays: true,
            waterways: true,
            roads: true,
            zoning: true,
            buildings: true,
            labels: true,
        },
    };
    const infrastructurePolygons =
        window.infrastructurePolygons || [];
    const mobileApplicationMarkers =
        window.mobileApplicationMarkers || [];
    console.log(infrastructurePolygons);
    const BUILDING_ZOOM_THRESHOLD = 1;
    const BUILDING_LABEL_ZOOM_THRESHOLD = 7;
    const BARANGAY_LABEL_MAX_ZOOM = 4;
    const EARTH_RADIUS_METERS = 6378137;
    const DEFAULT_BUILDING_FOCUS_SCALE = 2.4;
    const MAX_BUILDING_LABELS = 10;
    const BUILDING_RENDER_TIERS = {
        low: { step: 42 },
        medium: { step: 20 },
        high: { step: 8 },
    };

    const svg = d3.select(mapElement)
        .append('svg')
        .attr('width', state.width)
        .attr('height', state.height)
        .attr('viewBox', `0 0 ${state.width} ${state.height}`)
        .attr('preserveAspectRatio', 'xMidYMid meet');
    const root = svg.append('g')
        .attr('class', 'gis-root');

    const layerGroups = {
        barangays: root.append('g').attr('class', 'gis-layer layer-barangays'),
        waterways: root.append('g').attr('class', 'gis-layer layer-waterways'),
        roads: root.append('g').attr('class', 'gis-layer layer-roads'),
        zoning: root.append('g').attr('class', 'gis-layer layer-zoning'),
        buildings: root.append('g').attr('class', 'gis-layer layer-buildings'),
        labels: root.append('g').attr('class', 'gis-layer layer-labels'),
    };

    const infrastructureLayer =
        root.append("g")
        .attr("class", "infrastructure-layer"); // ← appended to root, on top of all layers
    const mobileApplicationLayer =
        root.append('g')
        .attr('class', 'mobile-application-layer');
    const zoningGroups = {
        polygons: layerGroups.zoning.append('g').attr('class', 'zoning-polygons'),
        draft: layerGroups.zoning.append('g').attr('class', 'zoning-draft'),
        handles: layerGroups.zoning.append('g').attr('class', 'zoning-handles'),
    };
    const labelGroups = {
        barangays: layerGroups.labels.append('g').attr('class', 'label-group label-group-barangays'),
        buildings: layerGroups.labels.append('g').attr('class', 'label-group label-group-buildings'),
    };

    const projection = d3.geoMercator();
    const path = d3.geoPath().projection(projection);
    // ← MOVE zoomBehavior HERE so it's defined before any function uses it
    const zoomBehavior = d3.zoom()
        .filter((event) => {
            // During drawing: allow scroll wheel zoom, block drag/pan
            if (state.drawing.active || state.drawing.editing) {
                return event.type === 'wheel';  // ← only wheel events pass through
            }
            return !event.ctrlKey && !event.button;
        })
        .scaleExtent([1, 40])
        .wheelDelta((event) => {
            const delta = typeof event.deltaY === 'number' ? event.deltaY : 0;
            return -delta * 0.0011;
        })
        .on('zoom', (event) => {
            state.transform = event.transform;
            root.attr('transform', event.transform);
            scheduleZoomUiUpdate(event.transform.k);
        });

svg.call(zoomBehavior);
function normalizePolygonCoordinates(rawCoordinates, source = 'lnglat') {
    let coordinates = rawCoordinates;

    if (typeof coordinates === 'string') {
        try {
            // FIX: replace single quotes with double quotes before parsing
            const sanitized = coordinates
                .replace(/'/g, '"')          // single → double quotes
                .replace(/\bNaN\b/g, 'null') // guard against NaN values
                .trim();
            coordinates = JSON.parse(sanitized);
        } catch (error) {
            console.error('Invalid polygon coordinates:', error, rawCoordinates);
            return [];
        }
    }

    if (!Array.isArray(coordinates)) {
        return [];
    }

    return coordinates
        .map((coordinate) => {
            if (!Array.isArray(coordinate) || coordinate.length < 2) {
                return null;
            }

            const first = Number(coordinate[0]);
            const second = Number(coordinate[1]);

            if (!Number.isFinite(first) || !Number.isFinite(second)) {
                return null;
            }

            // [lat, lng] → swap to [lng, lat] for D3
            return source === 'latlng'
                ? [second, first]
                : [first, second];
        })
        .filter(Boolean);
}

    function renderInfrastructurePolygons() {
        if (!Array.isArray(infrastructurePolygons)) return;

        infrastructureLayer.selectAll("*").remove();

        infrastructurePolygons.forEach((polygon) => {
            if (!polygon.coordinates) return;

            let coords = polygon.coordinates;

            // Parse if string (DB-loaded)
            if (typeof coords === 'string') {
                try { coords = JSON.parse(coords.replace(/'/g, '"')); }
                catch(e) { console.error('Coord parse error', polygon.id); return; }
            }

            if (!Array.isArray(coords) || coords.length < 3) return;

            // Normalize: Pontevedra lng~122, lat~10
            // If first value > 90 → already [lng,lat], keep. If < 20 → [lat,lng], swap.
            const normalized = coords.map(c => {
                if (!Array.isArray(c) || c.length < 2) return null;
                const a = Number(c[0]), b = Number(c[1]);
                if (!isFinite(a) || !isFinite(b)) return null;
                return a > 90 ? [a, b] : [b, a];
            }).filter(Boolean);

            if (normalized.length < 3) return;

            // Close the ring
            const closed = normalized.slice();
            const f = closed[0], l = closed[closed.length - 1];
            if (f[0] !== l[0] || f[1] !== l[1]) closed.push([f[0], f[1]]);

            // Project to SVG points
            const projected = closed.map(c => {
                const p = projection(c);
                return (p && isFinite(p[0]) && isFinite(p[1])) ? p.join(',') : null;
            }).filter(Boolean);

            if (projected.length < 3) return;

            infrastructureLayer
                .append("polygon")
                .attr("points", projected.join(" "))
                .attr("fill", getInfraColor(polygon.infrastructure_type))
                .attr("fill-opacity", 0.45)
                .attr("stroke", getInfraStroke(polygon.infrastructure_type))
                .attr("stroke-width", 2)
                .attr("vector-effect", "non-scaling-stroke")
                .style("cursor", "pointer")
                .on("mouseover", function() { d3.select(this).attr("fill-opacity", 0.7); })
                .on("mouseout",  function() { d3.select(this).attr("fill-opacity", 0.45); })
                .on("click", function(event) {
                    event.stopPropagation();
                    state.selectedInfraId = polygon.id;
                    showInfraPanel(polygon);
                });
        });

        console.log('Infrastructure rendered:', infrastructurePolygons.length, 'polygons');
    }
    function renderMobileApplicationMarkers() {
        if (!Array.isArray(mobileApplicationMarkers)) return;

        const markers = mobileApplicationMarkers
            .filter((item) => Number.isFinite(Number(item.latitude)) && Number.isFinite(Number(item.longitude)))
            .map((item) => ({
                ...item,
                latitude: Number(item.latitude),
                longitude: Number(item.longitude),
            }));

        const selection = mobileApplicationLayer
            .selectAll('g.mobile-application-marker')
            .data(markers, (item) => item.id);

        const entered = selection.enter()
            .append('g')
            .attr('class', 'mobile-application-marker')
            .style('cursor', 'pointer')
            .on('click', function(event, item) {
                event.stopPropagation();
                renderMobileApplicationPanel(item);
            });

        entered.append('circle')
            .attr('r', 13)
            .attr('fill', 'rgba(240,188,30,0.18)')
            .attr('stroke', 'rgba(26,18,8,0.35)')
            .attr('stroke-width', 1)
            .attr('vector-effect', 'non-scaling-stroke');

        entered.append('circle')
            .attr('r', 6)
            .attr('fill', '#f0bc1e')
            .attr('stroke', '#1a1208')
            .attr('stroke-width', 1.5)
            .attr('vector-effect', 'non-scaling-stroke');

        selection.merge(entered)
            .attr('transform', (item) => {
                const point = projection([item.longitude, item.latitude]);
                return point ? `translate(${point[0]},${point[1]})` : 'translate(-9999,-9999)';
            });

        selection.exit().remove();
    }
    function renderMobileApplicationPanel(item) {
        if (!infoPanel) return;

        const owner = `${item.first_name || ''} ${item.last_name || ''}`.trim() || 'Unknown owner';
        infoPanel.innerHTML = `
            <div class="map-panel-section">
                <div class="map-panel-kicker">Mobile Application</div>
                <div class="map-panel-title">${escapeHtml(item.reference_number || 'Mapped application')}</div>
                <div class="map-panel-subtitle">Submitted from the mobile walk-and-capture polygon workflow.</div>
            </div>
            <div class="map-panel-grid">
                <div class="map-stat-card">
                    <div class="map-stat-label">Status</div>
                    <div class="map-stat-value">${escapeHtml(String(item.status || 'pending').toUpperCase())}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Building Type</div>
                    <div class="map-stat-value">${escapeHtml(item.building_type || 'N/A')}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Barangay</div>
                    <div class="map-stat-value">${escapeHtml(item.barangay_name || 'N/A')}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Capture Mode</div>
                    <div class="map-stat-value">${escapeHtml(item.location_capture_mode || 'mobile')}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Centroid</div>
                    <div class="map-stat-value">${escapeHtml(formatCoordinates([item.longitude, item.latitude]))}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Lot Area</div>
                    <div class="map-stat-value">${item.lot_area_sqm ? `${escapeHtml(String(item.lot_area_sqm))} sqm` : 'N/A'}</div>
                </div>
            </div>
            <div class="map-panel-section">
                <div class="map-panel-kicker">Applicant</div>
                <ul class="map-feature-list">
                    <li class="map-feature-item"><i class="fas fa-user"></i><span>${escapeHtml(owner)}</span></li>
                    <li class="map-feature-item"><i class="fas fa-location-dot"></i><span>${escapeHtml(item.project_location || 'No location text')}</span></li>
                </ul>
            </div>
        `;
    }
    function getClientLotStyle(type) {
        const styles = {
            'commercial':    { fill: 'rgba(234,88,12,0.35)',   stroke: '#ea580c' },
            'residential':   { fill: 'rgba(30,64,175,0.3)',    stroke: '#1e40af' },
            'industrial':    { fill: 'rgba(107,33,168,0.3)',   stroke: '#6b21a8' },
            'institutional': { fill: 'rgba(185,28,28,0.3)',    stroke: '#b91c1c' },
            'agricultural':  { fill: 'rgba(22,163,74,0.3)',    stroke: '#16a34a' },
            'mixed':         { fill: 'rgba(234,179,8,0.3)',    stroke: '#ca8a04' },
        };
        const normalized = (type || '').toLowerCase();
        for (const key of Object.keys(styles)) {
            if (normalized.includes(key)) return styles[key];
        }
        return { fill: 'rgba(100,100,100,0.25)', stroke: '#6b7280' };
    }

    function renderClientLotPolygon() {

        layerGroups.zoning
            .selectAll(".client-lot-polygon")
            .remove();

        let polygonData = [];

        if (
            state.clientLotPolygon &&
            Array.isArray(state.clientLotPolygon.coordinates)
        ) {

            polygonData = [state.clientLotPolygon];

        } else if (
            Array.isArray(window.clientLotCoordinates) &&
            window.clientLotCoordinates.length >= 3
        ) {

            polygonData = [{
                coordinates: window.clientLotCoordinates
            }];

        }

        if (!polygonData.length) {
            return;
        }

        const buildingType =
            window.currentBuildingType || '';

        const style =
            getClientLotStyle(buildingType);

        polygonData.forEach(d => {

            const projectedPoints =
                d.coordinates
                    .map(coord => {

                        if (
                            !Array.isArray(coord) ||
                            coord.length < 2
                        ) {
                            return null;
                        }

                        let lng = Number(coord[0]);
                        let lat = Number(coord[1]);

                        // auto-fix reversed coordinates
                        if (lng < 90 && lat > 90) {
                            [lng, lat] = [lat, lng];
                        }

                        const projected =
                            projection([lng, lat]);

                        if (
                            !projected ||
                            projected.some(v => !isFinite(v))
                        ) {
                            return null;
                        }

                        return projected.join(",");

                    })
                    .filter(Boolean);

            if (projectedPoints.length < 3) {
                return;
            }

            layerGroups.zoning
                .append("polygon")
                .attr("class", "client-lot-polygon")
                .attr("points", projectedPoints.join(" "))
                .attr("fill", style.fill)
                .attr("fill-opacity", 0.45)
                .attr("stroke", "#ff0000")
                .attr("stroke-width", 3)
                .attr("stroke-opacity", 1)
                .attr("vector-effect", "non-scaling-stroke")
                .style("pointer-events", "none");

        });

    }

    function getInfraColor(type) {
        const colors = {
            residential:   'rgba(30,64,175,0.3)',
            commercial:    'rgba(234,88,12,0.35)',
            agricultural:  'rgba(22,163,74,0.3)',
            industrial:    'rgba(107,33,168,0.3)',
            institutional: 'rgba(185,28,28,0.3)',
            mixed:         'rgba(234,179,8,0.3)',
        };
        const normalized = (type || '').toLowerCase();
        for (const key of Object.keys(colors)) {
            if (normalized.includes(key)) return colors[key];
        }
        return 'rgba(100,100,100,0.25)';
    }

    function getInfraStroke(type) {
        const strokes = {
            residential:   '#1e40af',
            commercial:    '#ea580c',
            agricultural:  '#16a34a',
            industrial:    '#6b21a8',
            institutional: '#b91c1c',
            mixed:         '#ca8a04',
        };
        const normalized = (type || '').toLowerCase();
        for (const key of Object.keys(strokes)) {
            if (normalized.includes(key)) return strokes[key];
        }
        return '#6b7280';
    }

    function renderZoningHandles() {
        const selectedFeature = getSelectedZoningPolygon();
        const handleData = state.drawing.editing && selectedFeature
            ? selectedFeature.coordinates.map((coordinate, index) => ({
                coordinate,
                index,
                polygonId: selectedFeature.id,
            }))
            : [];

        const dragBehavior = d3.drag()
            .on('start', (event) => {
                event.sourceEvent.stopPropagation();
            })
            .on('drag', (event, handle) => {
                const localPoint = state.transform.invert([event.x, event.y]);
                const nextCoordinate = projection.invert(localPoint);
                if (!nextCoordinate || !Number.isFinite(nextCoordinate[0]) || !Number.isFinite(nextCoordinate[1])) {
                    return;
                }
                const polygon = getSelectedZoningPolygon();
                if (!polygon) return;
                polygon.coordinates[handle.index] = nextCoordinate;
                renderZoningPolygons();
                renderZoningHandles();
            });

        zoningGroups.handles.selectAll('circle')
            .data(handleData, (handle) => `${handle.polygonId}-${handle.index}`)
            .join('circle')
            .attr('cx', (handle) => projection(handle.coordinate)[0])
            .attr('cy', (handle) => projection(handle.coordinate)[1])
            .attr('r', 5)
            .attr('fill', '#f5f5f0')
            .attr('stroke', (handle) => ZONING_STYLES[getSelectedZoningPolygon().zoneType].stroke)
            .attr('stroke-width', 2)
            .style('cursor', 'move')
            .call(dragBehavior);
    }


    function showInfraPanel(polygon) {
        const panel = document.getElementById('barangayInfoPanel');
        if (!panel) return;

        const formatVal = (v) => v && v !== 'null' ? v : '—';
        const formatMoney = (v) => v ? '₱' + parseFloat(v).toLocaleString('en-PH', {minimumFractionDigits: 2}) : '—';
        const formatDate = (v) => v ? new Date(v).toLocaleDateString('en-PH', {year:'numeric', month:'long', day:'numeric'}) : '—';
        const formatArea = (v) => v && v > 0 ? parseFloat(v).toLocaleString() + ' sqm' : '—';

        panel.innerHTML = `
            <div class="map-panel-section">
                <div class="map-panel-kicker">Infrastructure Record</div>
                <div class="map-panel-title">${escapeHtml(formatVal(polygon.name))}</div>
                <div class="map-panel-subtitle">
                    <span style="
                        display:inline-block;
                        padding:2px 10px;
                        border-radius:20px;
                        font-size:10px;
                        font-weight:600;
                        background:${getInfraColor(polygon.infrastructure_type)};
                        border:1px solid ${getInfraStroke(polygon.infrastructure_type)};
                        color:var(--ink);
                        text-transform:capitalize;
                    ">${escapeHtml(formatVal(polygon.infrastructure_type))}</span>
                </div>
            </div>

            <div class="map-panel-grid">
                <div class="map-stat-card">
                    <div class="map-stat-label">Area</div>
                    <div class="map-stat-value">${formatArea(polygon.area_sqm)}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Barangay</div>
                    <div class="map-stat-value">${escapeHtml(formatVal(polygon.barangay))}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Street</div>
                    <div class="map-stat-value">${escapeHtml(formatVal(polygon.street))}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">City</div>
                    <div class="map-stat-value">${escapeHtml(formatVal(polygon.city_municipality))}</div>
                </div>
            </div>

            <div class="map-panel-section">
                <div class="map-panel-kicker">Permit Details</div>
                <div class="map-panel-grid">
                    <div class="map-stat-card">
                        <div class="map-stat-label">Permit No.</div>
                        <div class="map-stat-value">${escapeHtml(formatVal(polygon.permit_number))}</div>
                    </div>
                    <div class="map-stat-card">
                        <div class="map-stat-label">Reference No.</div>
                        <div class="map-stat-value">${escapeHtml(formatVal(polygon.reference_number))}</div>
                    </div>
                    <div class="map-stat-card">
                        <div class="map-stat-label">Assessment Fee</div>
                        <div class="map-stat-value">${formatMoney(polygon.assessment_fee)}</div>
                    </div>
                    <div class="map-stat-card">
                        <div class="map-stat-label">Approved Date</div>
                        <div class="map-stat-value">${formatDate(polygon.approved_date)}</div>
                    </div>
                    <div class="map-stat-card">
                        <div class="map-stat-label">Building Type</div>
                        <div class="map-stat-value">${escapeHtml(formatVal(polygon.building_type))}</div>
                    </div>
                    <div class="map-stat-card">
                        <div class="map-stat-label">Floors</div>
                        <div class="map-stat-value">${escapeHtml(formatVal(polygon.num_floors))}</div>
                    </div>
                </div>
            </div>

            <div class="map-panel-section">
                <div class="map-panel-kicker">Owner & Personnel</div>
                <ul class="map-feature-list">
                    <li class="map-feature-item">
                        <i class="fas fa-user"></i>
                        <span><strong>Owner:</strong> ${escapeHtml(formatVal(polygon.owner_name))}</span>
                    </li>
                    <li class="map-feature-item">
                        <i class="fas fa-hard-hat"></i>
                        <span><strong>Engineer:</strong> ${escapeHtml(formatVal(polygon.engineer_name))}</span>
                    </li>
                    <li class="map-feature-item">
                        <i class="fas fa-clipboard-check"></i>
                        <span><strong>Inspector:</strong> ${escapeHtml(formatVal(polygon.inspector_name))}</span>
                    </li>
                    <li class="map-feature-item">
                        <i class="fas fa-envelope"></i>
                        <span><strong>Email:</strong> ${escapeHtml(formatVal(polygon.email))}</span>
                    </li>
                    <li class="map-feature-item">
                        <i class="fas fa-phone"></i>
                        <span><strong>Phone:</strong> ${escapeHtml(formatVal(polygon.phone))}</span>
                    </li>
                </ul>
            </div>

            ${polygon.additional_remarks ? `
            <div class="map-panel-section">
                <div class="map-panel-kicker">Remarks</div>
                <p style="font-size:12px;color:var(--ink-soft);line-height:1.6;">
                    ${escapeHtml(polygon.additional_remarks)}
                </p>
            </div>` : ''}
            <div style="margin-top:12px;">
                <button onclick="deleteInfraPolygon(${polygon.id})" style="
                    background:none;
                    border:1px solid rgba(155,28,28,0.4);
                    border-radius:8px;
                    padding:6px 14px;
                    font-size:11px;
                    color:var(--crimson);
                    cursor:pointer;
                    font-family:var(--font-mono);
                    margin-right:6px;
                "><i class="fas fa-trash-alt"></i> Delete</button>
                <button onclick="renderOverviewPanel()" style="
                    background:none;
                    border:1px solid var(--border);
                    border-radius:8px;
                    padding:6px 14px;
                    font-size:11px;
                    color:var(--muted);
                    cursor:pointer;
                    font-family:var(--font-mono);
                "><i class="fas fa-arrow-left"></i> Back to Overview</button>
            </div>

            <div style="margin-top:12px;">
                <button onclick="renderOverviewPanel()" style="
                    background:none;
                    border:1px solid var(--border);
                    border-radius:8px;
                    padding:6px 14px;
                    font-size:11px;
                    color:var(--muted);
                    cursor:pointer;
                    font-family:var(--font-mono);
                "><i class="fas fa-arrow-left"></i> Back to Overview</button>
            </div>
        `;
    }

    window.showInfraPanel = showInfraPanel;
    function bindUi() {
        const lotToolsModal =
            document.getElementById("lotToolsModal");

        const openLotToolsModalBtn =
            document.getElementById("openLotToolsModalBtn");

        const closeLotToolsModalBtn =
            document.getElementById("closeLotToolsModalBtn");

        if (openLotToolsModalBtn && lotToolsModal) {

            openLotToolsModalBtn.addEventListener("click", () => {

                lotToolsModal.classList.add("active");

            });

        }

        if (closeLotToolsModalBtn && lotToolsModal) {

            closeLotToolsModalBtn.addEventListener("click", () => {

                lotToolsModal.classList.remove("active");

            });

        }
        const deleteClientLotBtn =
            document.getElementById("deleteClientLotBtn");
        // Re-color the drawn polygon when building type dropdown changes
        const infraTypeSelect = document.getElementById("infraType");
        if (infraTypeSelect) {
            infraTypeSelect.addEventListener("change", () => {
                renderClientLotPolygon();
            });
        }
        if (deleteClientLotBtn) {

            deleteClientLotBtn.addEventListener("click", () => {

                if (!state.clientLotPolygon) {
                    return;
                }

                const confirmed = confirm(
                    "Delete current client lot polygon?"
                );

                if (!confirmed) {
                    return;
                }

                state.clientLotPolygon = null;

                renderClientLotPolygon();

            });

        }
        const startLotDrawingBtn =
            document.getElementById("startLotDrawingBtn");
        if (searchButton) {
            searchButton.addEventListener('click', handleSearch);
        }

        if (searchInput) {
            searchInput.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    handleSearch();
                }
            });
        }

        layerButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const layerName = button.dataset.layerToggle;
                if (!layerName || !(layerName in state.layerState)) {
                    return;
                }

                state.layerState[layerName] = !state.layerState[layerName];
                applyLayerVisibility();
                setLayerButtonState();
                updateStatus();
            });
        });

        zoningDrawButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const zoneType = button.dataset.zoneDraw;
                if (!zoneType || !ZONING_STYLES[zoneType]) {
                    return;
                }

                startDrawing(zoneType);
            });
        });

        if (finishDrawingButton) {
            finishDrawingButton.addEventListener('click', finishDrawing);
        }

        if (cancelDrawingButton) {
            cancelDrawingButton.addEventListener('click', () => cancelDrawing(false));
        }

        if (deleteZoningButton) {
            deleteZoningButton.addEventListener('click', deleteSelectedZoningPolygon);
        }

        if (editZoningButton) {
            editZoningButton.addEventListener('click', toggleEditSelectedZoning);
        }

        if (fullscreenButton && mapCard && document.fullscreenEnabled) {
            fullscreenButton.addEventListener('click', toggleFullscreen);
            document.addEventListener('fullscreenchange', handleFullscreenChange);
        } else if (fullscreenButton) {
            fullscreenButton.style.display = 'none';
        }

        svg.on('click.drawing', (event) => {
            if (!state.drawing.active) {
                return;
            }

            event.stopPropagation();
            const zoningPanel =
    document.getElementById('zoningEditorPanel');

        /* ONLY allow polygon selection if editor is OPEN */
        if (
            zoningPanel &&
            zoningPanel.classList.contains('hidden')
        ) {
            return;
        }
            addDrawingPoint(event);
        });

        svg.on('mousemove.drawing', (event) => {
            if (!state.drawing.active) {
                return;
            }

            state.drawing.hoverPoint = getGeoPointFromEvent(event);
            renderDraftPolygon();
        });

        svg.on('dblclick.zoom', null);
    }

    function scheduleZoomUiUpdate(scale) {
        state.pendingZoomScale = scale;
        if (state.zoomFramePending) {
            return;
        }

        state.zoomFramePending = true;
        window.requestAnimationFrame(() => {
            state.zoomFramePending = false;
            const nextScale = state.pendingZoomScale;
            maybeRefreshBuildingLayer(nextScale);
            updateZoomDrivenVisibility(nextScale);
            updateLabelStyles(nextScale);
            updateBuildingLabelVisibility(nextScale);
            updateStatus();
            state.lastRenderedZoom = nextScale;
        });
    }

    function renderMap() {
        const { barangays, roads, waterways } = state.datasets;

        layerGroups.barangays.selectAll('path')
            .data(barangays.features || [])
            .join('path')
            .attr('class', 'barangay')
            .attr('d', path)
            .attr('fill', '#d8d5cc')
            .attr('stroke', '#6d675f')
            .attr('stroke-width', 0.9)
            .on('mouseover', function (event, feature) {
                if (state.drawing.active) {
                    return;
                }
                state.hoveredBarangay = feature;
                updateBarangayStyles();
                showTooltip(event, `<strong>${escapeHtml(getBarangayName(feature))}</strong>`);
            })
            .on('mousemove', (event) => {
                if (state.drawing.active) {
                    return;
                }
                moveTooltip(event);
            })
            .on('mouseout', () => {
                if (state.drawing.active) {
                    return;
                }
                state.hoveredBarangay = null;
                updateBarangayStyles();
                hideTooltip();
            })
            .on('click', (event, feature) => {
                if (state.drawing.active) {
                    return;
                }
                event.stopPropagation();
                selectBarangay(feature, true);
            });

        layerGroups.waterways.selectAll('path')
            .data(waterways.features || [])
            .join('path')
            .attr('class', 'waterway')
            .attr('d', path)
            .attr('fill', 'none')
            .attr('stroke', '#7694ad')
            .attr('stroke-width', 1)
            .attr('stroke-linecap', 'round')
            .attr('stroke-linejoin', 'round')
            .attr('opacity', 0.78);

        layerGroups.roads.selectAll('path')
            .data(roads.features || [])
            .join('path')
            .attr('class', 'road')
            .attr('d', path)
            .attr('fill', 'none')
            .attr('stroke', '#4f4b45')
            .attr('stroke-width', (feature) => getRoadStrokeWidth(feature?.properties?.fclass))
            .attr('stroke-linecap', 'round')
            .attr('stroke-linejoin', 'round')
            .attr('opacity', 0.7);

        layerGroups.buildings.selectAll('path')
            .data(state.renderedBuildings)
            .join('path')
            .attr('class', 'building')
            .attr('d', path)
            .attr('fill', '#8d4b46')
            .attr('stroke', '#fff6ef')
            .attr('stroke-width', 0.18)
            .attr('opacity', 0.72);

        labelGroups.barangays.selectAll('text')
            .data(barangays.features || [])
            .join('text')
            .attr('class', 'barangay-label')
            .attr('x', (feature) => path.centroid(feature)[0])
            .attr('y', (feature) => path.centroid(feature)[1])
            .text((feature) => getBarangayName(feature));

        labelGroups.buildings.selectAll('text')
            .data(state.namedBuildings)
            .join('text')
            .attr('class', 'building-label')
            .attr('x', (feature) => path.centroid(feature)[0])
            .attr('y', (feature) => path.centroid(feature)[1])
            .text((feature) => feature.properties.name);

        updateBarangayStyles();
        applyLayerVisibility();
        updateLabelStyles(state.transform.k || 1);
        updateBuildingLabelVisibility(state.transform.k || 1);
        renderMobileApplicationMarkers();

        svg.on('click', () => {
            if (state.drawing.active) {
                return;
            }
            state.selectedZoningId = null;
            state.drawing.editing = false;
            state.selectedBarangay = null;
            state.hoveredBarangay = null;
            updateBarangayStyles();
            renderZoningPolygons();
            renderZoningHandles();
            updateDrawingUi();
            hideTooltip();
            renderOverviewPanel(); // ← this fires and wipes the panel
            updateStatus();
        });
    }

    function fitProjection() {
        syncMapDimensions();
        projection.fitSize([state.width, state.height], state.datasets.barangays);
        svg
            .attr('width', state.width)
            .attr('height', state.height)
            .attr('viewBox', `0 0 ${state.width} ${state.height}`);
    }

    function attachResizeHandler() {
        let resizeTimer = null;
        window.addEventListener('resize', () => {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(() => {
                const nextWidth = Math.max(mapElement.clientWidth, 320);
                const nextHeight = getMapHeight();
                if (nextWidth === state.width && nextHeight === state.height) {
                    return;
                }

                fitProjection();
                renderMap();
                renderZoningPolygons();
                renderDraftPolygon();

                if (state.selectedBarangay) {
                    focusBarangay(state.selectedBarangay, false);
                } else {
                    applyDefaultView(false);
                }
            }, 120);
        });
    }

    function syncMapDimensions() {
        state.width = Math.max(mapElement.clientWidth, 320);
        state.height = getMapHeight();
    }



    function toggleFullscreen() {
        if (!mapCard) {
            return;
        }

        if (document.fullscreenElement === mapCard) {
            document.exitFullscreen();
            return;
        }

        mapCard.requestFullscreen();
    }

    function handleFullscreenChange() {
        const isFullscreen = document.fullscreenElement === mapCard;
        if (mapCard) {
            mapCard.classList.toggle('is-fullscreen', isFullscreen);
        }

        if (fullscreenButton) {
            const icon = fullscreenButton.querySelector('i');
            if (icon) {
                icon.className = isFullscreen ? 'fas fa-compress' : 'fas fa-expand';
            }
        }

        if (fullscreenButtonText) {
            fullscreenButtonText.textContent = isFullscreen ? 'Exit Fullscreen' : 'Fullscreen';
        }

        window.setTimeout(() => {
            fitProjection();
            renderMap();
            renderZoningPolygons();
            renderDraftPolygon();
            if (state.selectedBarangay) {
                focusBarangay(state.selectedBarangay, false);
            } else {
                applyDefaultView(false);
            }
        }, 80);
    }

    function applyDefaultView(animate = false) {
        const focusFeatureCollection = {
            type: 'FeatureCollection',
            features: state.renderedBuildings.length ? state.renderedBuildings : (state.datasets?.barangays?.features || []),
        };

        const bounds = path.bounds(focusFeatureCollection);
        const dx = bounds[1][0] - bounds[0][0];
        const dy = bounds[1][1] - bounds[0][1];
        const x = (bounds[0][0] + bounds[1][0]) / 2;
        const y = (bounds[0][1] + bounds[1][1]) / 2;
        const scale = Math.max(1, Math.min(18, Math.max(DEFAULT_BUILDING_FOCUS_SCALE, 0.88 / Math.max(dx / state.width, dy / state.height))));
        const translate = [
            state.width / 2 - scale * x,
            state.height / 2 - scale * y,
        ];
        const transform = d3.zoomIdentity.translate(translate[0], translate[1]).scale(scale);

        if (animate) {
            svg.transition().duration(700).call(zoomBehavior.transform, transform);
            return;
        }

        svg.call(zoomBehavior.transform, transform);
    }

    function handleSearch() {
        const query = normalizeName(searchInput?.value || '');
        if (!query) {
            renderOverviewPanel();
            state.selectedBarangay = null;
            updateBarangayStyles();
            updateStatus();
            return;
        }

        const feature = state.barangayIndex.get(query);
        if (!feature) {
            state.selectedBarangay = null;
            updateBarangayStyles();
            infoPanel.innerHTML = `
                <div class="map-panel-empty">
                    <i class="fas fa-location-crosshairs"></i>
                    <h5>No barangay match</h5>
                    <p>The search term <strong>${escapeHtml(searchInput.value)}</strong> does not match any barangay in Pontevedra.</p>
                </div>
            `;
            updateStatus('Search returned no match');
            return;
        }

        selectBarangay(feature, true);
    }

    function selectBarangay(feature, shouldZoom) {
        state.selectedBarangay = feature;
        if (searchInput) {
            searchInput.value = getBarangayName(feature);
        }
        updateBarangayStyles();
        renderBarangayPanel(feature);
        updateStatus();

        if (shouldZoom) {
            focusBarangay(feature, true);
        }
    }

    function focusBarangay(feature, animate) {
        const bounds = path.bounds(feature);
        const dx = bounds[1][0] - bounds[0][0];
        const dy = bounds[1][1] - bounds[0][1];
        const x = (bounds[0][0] + bounds[1][0]) / 2;
        const y = (bounds[0][1] + bounds[1][1]) / 2;
        const scale = Math.max(1, Math.min(18, 0.82 / Math.max(dx / state.width, dy / state.height)));
        const translate = [
            state.width / 2 - scale * x,
            state.height / 2 - scale * y,
        ];
        const transform = d3.zoomIdentity.translate(translate[0], translate[1]).scale(scale);

        if (animate) {
            svg.transition().duration(700).call(zoomBehavior.transform, transform);
            return;
        }

        svg.call(zoomBehavior.transform, transform);
    }

    function updateBarangayStyles() {
        layerGroups.barangays.selectAll('path')
            .classed('is-active', (feature) => state.selectedBarangay === feature)
            .classed('is-dimmed', (feature) => !!state.selectedBarangay && state.selectedBarangay !== feature)
            .attr('fill', (feature) => {
                if (state.selectedBarangay === feature) {
                    return '#b8d4f0';
                }
                if (state.hoveredBarangay === feature) {
                    return '#c8c4bb';
                }
                return '#d8d5cc';
            });
    }

    function applyLayerVisibility() {
        layerGroups.barangays.classed('gis-layer-hidden', !state.layerState.barangays);
        layerGroups.waterways.classed('gis-layer-hidden', !state.layerState.waterways);
        layerGroups.roads.classed('gis-layer-hidden', !state.layerState.roads);
        layerGroups.zoning.classed('gis-layer-hidden', !state.layerState.zoning);
        updateZoomDrivenVisibility(state.transform.k || 1);
    }

    function updateZoomDrivenVisibility(scale) {
        const buildingsVisible = state.layerState.buildings && scale >= BUILDING_ZOOM_THRESHOLD;
        const labelsVisible = state.layerState.labels;
        const barangayLabelsVisible = labelsVisible && scale <= BARANGAY_LABEL_MAX_ZOOM;
        const buildingLabelsVisible = labelsVisible && state.layerState.buildings && scale >= BUILDING_LABEL_ZOOM_THRESHOLD;

        layerGroups.buildings.classed('gis-layer-hidden', !buildingsVisible);
        labelGroups.barangays.classed('gis-layer-hidden', !barangayLabelsVisible);
        labelGroups.buildings.classed('gis-layer-hidden', !buildingLabelsVisible);
    }

    function maybeRefreshBuildingLayer(scale) {
        const nextTier = getBuildingTier(scale);
        if (state.currentBuildingTier === nextTier && state.renderedBuildings.length) {
            return;
        }

        state.currentBuildingTier = nextTier;
        state.renderedBuildings = state.buildingBuckets?.[nextTier] || [];

        layerGroups.buildings.selectAll('path')
            .data(state.renderedBuildings, getFeatureKey)
            .join('path')
            .attr('class', 'building')
            .attr('d', path)
            .attr('fill', '#8d4b46')
            .attr('stroke', '#fff6ef')
            .attr('stroke-width', 0.18)
            .attr('opacity', 0.72);
    }

    function updateLabelStyles(scale) {
        const safeScale = Math.max(scale || 1, 1);
        const barangayFontSize = clamp(2, 8 / safeScale, 9);
        const buildingFontSize = clamp(1.2, 6 / safeScale, 7);

        labelGroups.barangays.selectAll('text')
            .style('font-size', `${barangayFontSize}px`);

        labelGroups.buildings.selectAll('text')
            .style('font-size', `${buildingFontSize}px`);
    }

    function updateBuildingLabelVisibility(scale) {
        const labelSelection = labelGroups.buildings.selectAll('text');
        const labelsEnabled = state.layerState.labels
            && state.layerState.buildings
            && scale >= BUILDING_LABEL_ZOOM_THRESHOLD;

        if (!labelsEnabled) {
            labelSelection.style('display', 'none');
            return;
        }

        const placed = [];
        const minDistance = scale >= 20 ? 96 : scale >= 12 ? 78 : 64;
        let shownCount = 0;

        labelSelection.each(function (feature) {
            const label = d3.select(this);
            const centroid = path.centroid(feature);
            const screenPoint = state.transform.apply(centroid);
            const inViewport = screenPoint[0] >= 16
                && screenPoint[0] <= state.width - 16
                && screenPoint[1] >= 16
                && screenPoint[1] <= state.height - 16;

            if (!inViewport || shownCount >= MAX_BUILDING_LABELS) {
                label.style('display', 'none');
                return;
            }

            const overlaps = placed.some((point) => {
                const dx = point[0] - screenPoint[0];
                const dy = point[1] - screenPoint[1];
                return Math.sqrt((dx * dx) + (dy * dy)) < minDistance;
            });

            if (overlaps) {
                label.style('display', 'none');
                return;
            }

            placed.push(screenPoint);
            shownCount += 1;
            label.style('display', 'block');
        });
    }

    function renderZoningPolygons() {

        zoningGroups.polygons
            .selectAll('polygon')
            .data(
                state.zoningPolygons,
                (feature) => feature.id
            )
            .join('polygon')

            .style('paint-order', 'fill')

            .attr(
                'class',
                (feature) =>
                    `zoning-polygon zoning-${feature.zoneType}`
            )

            .attr(
                'points',
                (feature) =>
                    feature.coordinates
                        .map((coordinate) =>
                            projection(coordinate).join(',')
                        )
                        .join(' ')
            )

            .attr(
                'fill',
                (feature) =>
                    ZONING_STYLES[feature.zoneType].fill
            )

            .attr('stroke', (feature) => {

                if (
                    feature.id === state.selectedZoningId
                ) {
                    return '#ff0000';
                }

                return ZONING_STYLES[
                    feature.zoneType
                ].stroke;

            })

            .attr('stroke-width', (feature) => {

                return feature.id ===
                    state.selectedZoningId
                    ? 3
                    : 0.4;

            })

            .attr(
                'vector-effect',
                'non-scaling-stroke'
            )

            .style(
                'mix-blend-mode',
                'multiply'
            )

            .attr(
                'opacity',
                (feature) =>
                    feature.id ===
                    state.selectedZoningId
                        ? 1
                        : 0.92
            )

            /* IMPORTANT FIX */
            .style(
                'pointer-events',
                () =>
                    state.drawing.active
                        ? 'none'
                        : 'all'
            )

            .style(
                'cursor',
                () =>
                    state.drawing.active
                        ? 'crosshair'
                        : 'pointer'
            )

            .on('click', (event, feature) => {

                /* BLOCK ALL POLYGON SELECTION
                WHILE DRAWING */
                if (state.drawing.active) {
                    return;
                }

                event.stopPropagation();

                state.selectedZoningId =
                    feature.id;

                state.selectedLandType =
                    ZONING_STYLES[
                        feature.zoneType
                    ].label;

                const center =
                    d3.polygonCentroid(
                        feature.coordinates.map(c =>
                            projection(c)
                        )
                    );

                const lngLat =
                    projection.invert(center);

                const barangay =
                    state.datasets
                        .barangays
                        .features
                        .find(b =>
                            d3.geoContains(
                                b,
                                lngLat
                            )
                        );

                if (barangay) {

                    state.selectedLandType =
                        ZONING_STYLES[
                            feature.zoneType
                        ].label;

                    selectBarangay(
                        barangay,
                        false
                    );

                    renderBarangayPanel(
                        barangay
                    );
                }

                if (
                    !state.drawing.editing
                ) {
                    state.drawing.zoneType =
                        null;
                }

                renderZoningPolygons();
                renderZoningHandles();
                updateDrawingUi();
                updateStatus();

            });
    }

    function updateDrawingUi() {
        zoningDrawButtons.forEach((button) => {
            button.classList.toggle('is-active', button.dataset.zoneDraw === state.drawing.zoneType && state.drawing.active);
        });

        const selectedZoning = getSelectedZoningPolygon();

        if (finishDrawingButton) {
            finishDrawingButton.disabled = !(state.drawing.active && state.drawing.points.length >= 3);
        }

        if (cancelDrawingButton) {
            cancelDrawingButton.disabled = !(state.drawing.active || state.drawing.editing);
        }

        if (deleteZoningButton) {
            deleteZoningButton.disabled = !selectedZoning;
        }

        if (editZoningButton) {
            editZoningButton.disabled = !selectedZoning;
            editZoningButton.classList.toggle('is-active', !!selectedZoning && state.drawing.editing);
        }

        if (zoningToolbarStatus) {
            if (state.drawing.editing && selectedZoning) {
                zoningToolbarStatus.textContent = `Editing ${ZONING_STYLES[selectedZoning.zoneType].label}`;
            } else if (!state.drawing.active) {
                zoningToolbarStatus.textContent = `${state.zoningPolygons.length} saved`;
            } else {
                zoningToolbarStatus.textContent = `${ZONING_STYLES[state.drawing.zoneType].label} | ${state.drawing.points.length} pts`;
            }
        }

        if (zoningToolbarHint) {
            if (state.drawing.editing && selectedZoning) {
                zoningToolbarHint.textContent = 'Selected zone is editable. Drag the white vertex handles to reshape the polygon, then click Cancel to leave edit mode.';
            } else if (!state.drawing.active) {
                zoningToolbarHint.textContent = 'Choose a land-use class, click vertices on the map, then double click or finish to close the polygon. Click an existing zone to select it.';
            } else {
                zoningToolbarHint.textContent = 'Drawing mode active. Click to add vertices. Double click or use Finish Polygon to close the area.';
            }
        }

        mapElement.style.cursor = state.drawing.active ? 'crosshair' : state.drawing.editing ? 'default' : 'grab';
    }
    function openAreaModal() {

        const modal =
            document.getElementById("areaModal");

        if (modal) {

            modal.style.display = "flex";

        }

    }

    function closeAreaModal() {
        const modal = document.getElementById("areaModal");
        if (modal) modal.style.display = "none";

        // ← REMOVED: don't clear clientLotPolygon here
        // The polygon should stay visible after saving
        // Only clear it if explicitly deleted via deleteClientLotBtn
    }

    function confirmArea() {
        const infraName  = document.getElementById("infraName")?.value?.trim();
        const infraType  = document.getElementById("infraType")?.value;
        const infraArea  = document.getElementById("infraArea")?.value;
        const street     = document.getElementById("infraStreet")?.value?.trim();
        const barangay   = document.getElementById("infraBarangay")?.value;
        const city       = 'Pontevedra';

        if (!state.clientLotPolygon) {
            alert("No polygon drawn");
            return;
        }

        // ✅ Snapshot coords immediately — before anything can mutate state
        const savedCoords = state.clientLotPolygon.coordinates.map(c => [c[0], c[1]]);

        const calculatedArea = calculatePolygonArea(savedCoords);
        const finalArea = calculatedArea > 0 ? calculatedArea.toFixed(2) : parseFloat(infraArea) || 0;

        const payload = {
            infra_name:          infraName,
            infra_type:          infraType,
            area:                finalArea,
            street:              street,
            barangay:            barangay,
            city:                city,
            application_id:      window.currentAppId || 0,
            created_by:          window.currentUserId || 0,
            polygon_coordinates: savedCoords
        };

        fetch("save_infrastructure.php", {
            method:  "POST",
            headers: { "Content-Type": "application/json" },
            body:    JSON.stringify(payload)
        })
        .then(res => res.text())
        .then(raw => {
            console.log('SAVE RAW RESPONSE:', raw);
            let data;
            try { data = JSON.parse(raw); }
            catch(e) { alert('PHP error: ' + raw); return; }

            if (!data.success) {
                alert("Failed to save: " + (data.message || 'unknown error'));
                return;
            }

            // ✅ 1. Clear the draft drawing from the zoning layer
            state.clientLotPolygon = null;
            renderClientLotPolygon();   // clears the blue draft shape

            // ✅ 2. Push into live array with correct field names
            infrastructurePolygons.push({
                id:                  data.id,
                name:                infraName,
                infrastructure_type: infraType,
                coordinates:         savedCoords,  // [lng,lat] pairs, already correct
                area_sqm:            parseFloat(finalArea),
                street:              street,
                barangay:            barangay,
                city_municipality:   city,
                application_id:      window.currentAppId || 0,
                building_type:       window.currentBuildingType || infraType,
                permit_number:       null,
                reference_number:    null,
                owner_name:          null,
                engineer_name:       null,
                inspector_name:      null,
                assessment_fee:      null,
                approved_date:       null,
                additional_remarks:  null,
            });

            console.log('Array now has', infrastructurePolygons.length, 'polygons');
            console.log('Saved coords sample:', savedCoords[0]);

            // ✅ 3. Re-render infrastructure layer
            renderInfrastructurePolygons();

            // ✅ 4. Close modal
            closeAreaModal();
        })
        .catch(err => {
            console.error("SAVE INFRA ERROR:", err);
            alert("Network error: " + err.message);
        });
    }
    function startDrawing(zoneType) {
        d3.select('#map').style('cursor', 'crosshair');
        state.selectedZoningId = null;
        state.drawing.active = true;
        state.drawing.editing = false;
        state.drawing.zoneType = zoneType;
        state.drawing.enabled = true;
        state.drawing.mode = zoneType;
        state.drawing.points = [];
        state.drawing.hoverPoint = null;
        hideTooltip();
        updateDrawingUi();
        renderZoningHandles();
        renderDraftPolygon();
        updateStatus();

        // Highlight and zoom into client's barangay if restricted
        if (window.currentBarangay && zoneType === 'clientLot') {
            focusClientBarangay();
        }
    }

    function focusClientBarangay() {
        const features = state.datasets?.barangays?.features;

        // If datasets not ready yet, poll until they are
        if (!features || features.length === 0) {
            let attempts = 0;
            const poll = setInterval(() => {
                attempts++;
                const f = state.datasets?.barangays?.features;
                if ((f && f.length > 0) || attempts > 30) {
                    clearInterval(poll);
                    if (f && f.length > 0) focusClientBarangay();
                }
            }, 100);
            return;
        }

        const targetName = window.currentBarangay.toLowerCase().trim();
        const normalize = s => s.replace(/\s+/g, ' ').replace(/barangay\s+/i, '').trim();

        console.log('Looking for barangay:', targetName);
        console.log('Available barangays:', features.map(f => getBarangayName(f)));

        const matched = features.find(f => {
            const name = getBarangayName(f).toLowerCase().trim();
            return name === targetName
                || normalize(name) === normalize(targetName)
                || name.includes(targetName)
                || targetName.includes(name);
        });

        if (matched) {
            state.selectedBarangay = matched;
            updateBarangayStyles();
            focusBarangay(matched, true);
            console.log('Zoomed to barangay:', getBarangayName(matched));
        } else {
            console.warn('No GeoJSON match found for barangay:', targetName);
        }
    }      


    function addDrawingPoint(event) {
        const coordinate = getGeoPointFromEvent(event);
        if (!coordinate) return;

        // ── Barangay restriction (only on admin_insert) ──
        if (window.currentBarangay && state.drawing.zoneType === 'clientLot') {
            if (!isPointInClientBarangay(coordinate)) {
                // Flash warning on status bar
                if (statusText) {
                    const original = statusText.textContent;
                    statusText.textContent = `⚠ Outside ${window.currentBarangay} — point rejected`;
                    statusText.style.color = 'var(--crimson)';
                    setTimeout(() => {
                        statusText.textContent = original;
                        statusText.style.color = '';
                    }, 2000);
                }
                return; // reject the point
            }
        }

        const firstPoint = state.drawing.points[0];
        if (firstPoint && state.drawing.points.length >= 3) {
            const dx = coordinate[0] - firstPoint[0];
            const dy = coordinate[1] - firstPoint[1];
            const distance = Math.sqrt(dx * dx + dy * dy);
            if (distance < 0.0005) {
                finishDrawing();
                return;
            }
        }

        state.drawing.points.push(coordinate);
        state.drawing.hoverPoint = coordinate;
        renderDraftPolygon();
        updateDrawingUi();
    }

    function finishDrawing() {
        if (state.drawing.zoneType === "clientLot") {

            state.clientLotPolygon = {
                coordinates: state.drawing.points.slice()
            };

            renderClientLotPolygon();

            const polygon  = state.drawing.points.slice();
            const barangay = detectBarangay(polygon);
            const area     = calculatePolygonArea(polygon);

            const areaInput   = document.getElementById("infraArea");
            const areaDisplay = document.getElementById("areaDisplay");
            if (areaInput)   areaInput.value = area.toFixed(2);
            if (areaDisplay) areaDisplay.textContent = `Calculated: ${area.toFixed(2)} sqm`;

            const runDetection = () => {
                let landType = detectLandType(polygon);
                console.log('DETECTED LAND TYPE:', landType);

                // ── Fallback to application building type if unclassified ──
                if (landType === 'Unclassified' && window.currentBuildingType) {
                    const bt = window.currentBuildingType.toLowerCase().trim();
                    landType = bt.charAt(0).toUpperCase() + bt.slice(1);
                    console.log('FALLBACK to building type:', landType);
                }

                const detectedBarangayEl = document.getElementById('detectedBarangay');
                const detectedLandTypeEl = document.getElementById('detectedLandType');
                const detectedAreaEl     = document.getElementById('detectedArea');

                if (detectedBarangayEl) detectedBarangayEl.textContent = barangay;
                if (detectedLandTypeEl) {
                    detectedLandTypeEl.textContent = landType;
                    const colors = {
                        'residential':   '#1e40af',
                        'commercial':    '#ea580c',
                        'agricultural':  '#16a34a',
                        'industrial':    '#6b21a8',
                        'institutional': '#b91c1c',
                        'unclassified':  'var(--crimson)',
                    };
                    detectedLandTypeEl.style.color = colors[landType.toLowerCase()] || 'var(--forest)';
                }
                if (detectedAreaEl) detectedAreaEl.textContent = area.toFixed(2) + ' sqm';

                // ── Auto-fill barangay dropdown ───────────────────────
                const barangaySelect = document.getElementById("infraBarangay");
                if (barangaySelect) {
                    const match = Array.from(barangaySelect.options)
                        .find(o => o.value.toLowerCase() === barangay.toLowerCase());
                    if (match) barangaySelect.value = match.value;
                }

                // ── Update zoningInfo text below map ──────────────────
                const zoningInfo = document.getElementById("zoningInfo");
                if (zoningInfo) {
                    const fromZoning = landType.toLowerCase() !== (window.currentBuildingType || '').toLowerCase();
                    const source = fromZoning ? 'zoning layer' : 'application type';
                    zoningInfo.innerHTML = `
                        <i class="fas fa-map-marker-alt" style="color:var(--forest);"></i>
                        Auto-detected: <strong>${barangay}</strong> — 
                        Land type: <strong style="color:var(--forest);">${landType}</strong>
                        <span style="font-size:10px;color:var(--muted);">(${source})</span> — 
                        Area: <strong>${area.toFixed(2)} sqm</strong>
                    `;
                }

                renderClientLotPolygon();
            };

            if (state.zoningLoaded) {
                runDetection();
            } else {
                // Poll until zoning is ready (max 3 seconds)
                let attempts = 0;
                const poll = setInterval(() => {
                    attempts++;
                    if (state.zoningLoaded || attempts > 30) {
                        clearInterval(poll);
                        runDetection();
                    }
                }, 100);
            }

            openAreaModal();
            cancelDrawing(false);
            return;
        }
        if (!state.drawing.active || state.drawing.points.length < 3 || !state.drawing.zoneType) {
            return;
        }
        
        state.zoningPolygons.push({
            id: `zone-${Date.now()}-${Math.random().toString(16).slice(2, 8)}`,
            zoneType: state.drawing.zoneType,
            coordinates: state.drawing.points.slice(),
        });
        const newPolygon = {

            zone_type: state.drawing.zoneType,

            coordinates: state.drawing.points.slice()
        
        };
        state.drawing.enabled = false;
        state.drawing.mode = null;

        fetch("save_zoning_polygon.php", {

            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify(newPolygon)

        })
        .then(res => res.json())
        .then(data => {

            console.log(
                "POLYGON SAVED:",
                data
            );

        })
        .catch(error => {

            console.error(
                "MAP ERROR:",
                error
            );

            if (statusText) {

                statusText.textContent =
                    "Failed to load GIS map";
            }

        });
        const polygon =
            state.drawing.points.slice();

        const area =
            calculatePolygonArea(polygon);

        const barangay =
            detectBarangay(polygon);

        alert(
            `Land Type: ${state.drawing.zoneType}
        Barangay: ${barangay}
        Area: ${area.toFixed(2)} sq meters`
        );
        renderZoningPolygons();
renderZoningHandles();

if (!state.selectedBarangay) {
    renderOverviewPanel();
}

/* EXIT DRAWING MODE COMPLETELY */
cancelDrawing(false);
    }

    function cancelDrawing(keepMode = false) {
        state.drawing.active = false;
        state.drawing.enabled = false;
        state.drawing.mode = null;
        state.drawing.editing = false;
        state.drawing.points = [];
        state.drawing.hoverPoint = null;
        if (!keepMode) {
            state.drawing.zoneType = null;
        }
        renderDraftPolygon();
        renderZoningHandles();
        updateDrawingUi();
        updateStatus();
    }

    function deleteSelectedZoningPolygon() {

        if (!state.selectedZoningId) {
            return;
        }
        const confirmed = confirm(
            "Are you sure you want to delete this zoning polygon?"
        );

        if (!confirmed) {
            return;
        }
        const polygonId = state.selectedZoningId;

        fetch("delete_zoning_polygon.php", {

            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify({
                id: polygonId
            })

        })

        .then(res => res.json())

        .then(data => {

            if (!data.success) {

                alert("Failed to delete polygon");
                return;

            }

            state.zoningPolygons =
                state.zoningPolygons.filter(
                    feature => feature.id !== polygonId
                );

            state.selectedZoningId = null;

            state.drawing.editing = false;

            renderZoningPolygons();
            renderZoningHandles();

            if (!state.selectedBarangay) {
                renderOverviewPanel();
            }

            updateDrawingUi();
            updateStatus();

            console.log("POLYGON DELETED");

        })

        .catch(error => {

            console.error(
                "DELETE POLYGON ERROR:",
                error
            );

        });
    }

    function toggleEditSelectedZoning() {
        if (!state.selectedZoningId) {
            return;
        }

        state.drawing.active = false;
        state.drawing.points = [];
        state.drawing.hoverPoint = null;
        state.drawing.zoneType = null;
        state.drawing.editing = !state.drawing.editing;
        renderDraftPolygon();
        renderZoningHandles();
        updateDrawingUi();
        updateStatus();
    }

    function getGeoPointFromEvent(event) {

        const point =
            d3.pointer(event, svg.node());

        const inverted =
            state.transform.invert(point);

        const coordinate =
            projection.invert(inverted);

        if (!coordinate) {
            return null;
        }

        return coordinate;
    }

    function calculatePolygonArea(coordinates) {

        if (!coordinates || coordinates.length < 3) {
            return 0;
        }

        const geoPolygon = {
            type: "Polygon",
            coordinates: [[...coordinates, coordinates[0]]]
        };

        return d3.geoArea(geoPolygon)
            * EARTH_RADIUS_METERS
            * EARTH_RADIUS_METERS;
    }

    function detectBarangay(coordinates) {

        const center =
            d3.polygonCentroid(coordinates);

        const barangays =
            state.datasets?.barangays?.features || [];

        for (const feature of barangays) {

            if (d3.geoContains(feature, center)) {

                return getBarangayName(feature);

            }
        }

        return "Unknown Barangay";
    }
    function detectLandType(coordinates) {

        if (!coordinates || coordinates.length < 3) {
            return "Unclassified";
        }

        const infraCoords = [...coordinates];
        if (infraCoords[0][0] !== infraCoords[infraCoords.length-1][0] ||
            infraCoords[0][1] !== infraCoords[infraCoords.length-1][1]) {
            infraCoords.push(infraCoords[0]);
        }

        const infraFeature = {
            type: "Feature",
            geometry: { type: "Polygon", coordinates: [infraCoords] }
        };

        const center = d3.geoCentroid(infraFeature);
        console.log('DRAWN CENTER:', center);
        console.log('ZONING POLYGONS COUNT:', state.zoningPolygons.length);
        console.log('ZONE SAMPLE:', state.zoningPolygons[0]?.coordinates[0], state.zoningPolygons[0]?.zoneType);

        console.log('DRAWN CENTER:', center);

        // Ray casting point-in-polygon — winding-order independent
        function pointInPolygon(point, polygonCoords) {
            const x = point[0];
            const y = point[1];
            let inside = false;

            for (let i = 0, j = polygonCoords.length - 1; i < polygonCoords.length; j = i++) {
                const xi = polygonCoords[i][0], yi = polygonCoords[i][1];
                const xj = polygonCoords[j][0], yj = polygonCoords[j][1];
                const intersect = ((yi > y) !== (yj > y)) &&
                    (x < (xj - xi) * (y - yi) / (yj - yi) + xi);
                if (intersect) inside = !inside;
            }
            return inside;
        }

        for (const polygon of state.zoningPolygons) {

            const zoneCoords = [...polygon.coordinates];
            if (zoneCoords[0][0] !== zoneCoords[zoneCoords.length-1][0] ||
                zoneCoords[0][1] !== zoneCoords[zoneCoords.length-1][1]) {
                zoneCoords.push(zoneCoords[0]);
            }

            const inside = pointInPolygon(center, zoneCoords);
            console.log(`Zone ${polygon.zoneType} inside:${inside} first:`, zoneCoords[0]);

            if (inside) {
                console.log('LAND TYPE DETECTED:', polygon.zoneType);
                return ZONING_STYLES[polygon.zoneType]?.label || polygon.zoneType;
            }
        }

        console.log('NO LAND TYPE FOUND');
        return "Unclassified";
    }
    function getSelectedZoningPolygon() {
        return state.zoningPolygons.find((feature) => feature.id === state.selectedZoningId) || null;
    }
    // =======================
    // LOAD SAVED POLYGONS
    // =======================

    function loadSavedZoningPolygons() {

        fetch("load_zoning_polygons.php")

        .then(res => res.json())

        .then(polygons => {

            state.zoningPolygons = polygons.map(polygon => ({

                id: polygon.id,

                zoneType: polygon.zone_type,

                coordinates: normalizePolygonCoordinates(
                    polygon.polygon_coordinates,
                    'lnglat'
                )

            })).filter((polygon) => polygon.coordinates.length >= 3);
            state.zoningLoaded = true;

            console.log(
                "ZONING POLYGONS:",
                state.zoningPolygons
            );

            renderZoningPolygons();

            console.log(
                "DATABASE ZONING LOADED"
            );

        })

        .catch(error => {

            console.error(
                "LOAD ZONING ERROR:",
                error
            );

        });
    }
    function setLayerButtonState() {
        layerButtons.forEach((button) => {
            const layerName = button.dataset.layerToggle;
            const enabled = !!state.layerState[layerName];
            button.classList.toggle('active', enabled);
            button.classList.toggle('is-off', !enabled);
            button.setAttribute('aria-pressed', enabled ? 'true' : 'false');
        });
    }

    function populateSearch() {
        if (!searchList) {
            return;
        }

        searchList.innerHTML = (state.datasets.barangays.features || [])
            .map((feature) => `<option value="${escapeHtml(getBarangayName(feature))}"></option>`)
            .join('');
    }

    function renderOverviewPanel() {
        // REMOVE the overviewPanel check entirely, write to infoPanel directly
        if (!infoPanel) return;

        const barangayCount = state.datasets?.barangays?.features?.length || 0;
        const namedRoadCount = uniqueLabels(state.namedRoads.map(getRoadLabel)).length;
        const visibleLayers = Object.values(state.layerState).filter(Boolean).length;
        const zoningCount = state.zoningPolygons.length;

        infoPanel.innerHTML = `
            <div class="map-panel-section">
                <div class="map-panel-kicker">Municipality Overview</div>
                <div class="map-panel-title">Pontevedra, Negros Occidental</div>
                <div class="map-panel-subtitle">Custom D3 municipal zoning editor with barangay-anchored projection fitting, engineering-paper cartography, and direct SVG polygon drawing.</div>
            </div>
            <div class="map-panel-grid">
                <div class="map-stat-card">
                    <div class="map-stat-label">Barangays</div>
                    <div class="map-stat-value">${barangayCount}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Active Layers</div>
                    <div class="map-stat-value">${visibleLayers} / 6</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Named Roads</div>
                    <div class="map-stat-value">${namedRoadCount}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Zoning Areas</div>
                    <div class="map-stat-value">${zoningCount}</div>
                </div>
            </div>
            <div class="map-panel-section">
                <div class="map-panel-kicker">Editor Rules</div>
                <ul class="map-feature-list">
                    <li class="map-feature-item"><i class="fas fa-layer-group"></i><span>Projection fitting is anchored to barangay geometry only.</span></li>
                    <li class="map-feature-item"><i class="fas fa-draw-polygon"></i><span>Zoning polygons are drawn directly in the D3 SVG and persisted locally on this browser.</span></li>
                    <li class="map-feature-item"><i class="fas fa-font"></i><span>Facility labels appear only at higher zoom to avoid clutter while editing land-use areas.</span></li>
                </ul>
            </div>
        `;
    }

    function renderBarangayPanel(feature) {
        if (!infoPanel) return; 
        const props = feature.properties || {};
        const areaSqM = d3.geoArea(feature) * EARTH_RADIUS_METERS * EARTH_RADIUS_METERS;
        const areaLabel = formatArea(areaSqM);
        const centroid = projection.invert(path.centroid(feature)) || [null, null];
        const roadMatches = findNamedRoadsInBarangay(feature);
        const buildingMatches = findNamedBuildingsInBarangay(feature);
        const alias = formatAlias(props.VARNAME_3);

        infoPanel.innerHTML = `
            <div class="map-panel-section">
                <div class="map-panel-kicker">Selected Barangay</div>
                <div class="map-panel-title">${escapeHtml(getBarangayName(feature))}</div>
                <div class="map-panel-subtitle">${escapeHtml(props.TYPE_3 || 'Barangay')} in ${escapeHtml(props.NAME_2 || 'Pontevedra')}, ${escapeHtml(props.NAME_1 || 'Negros Occidental')}</div>
            </div>
            <div class="map-panel-grid">
                <div class="map-stat-card">
                    <div class="map-stat-label">Alias</div>
                    <div class="map-stat-value">${escapeHtml(alias)}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Approx. Area</div>
                    <div class="map-stat-value">${escapeHtml(areaLabel)}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Centroid</div>
                    <div class="map-stat-value">${escapeHtml(formatCoordinates(centroid))}</div>
                </div>
                <div class="map-stat-card">
                    <div class="map-stat-label">Named Roads</div>
                    <div class="map-stat-value">${roadMatches.length}</div>
                </div>
                <div class="map-stat-card">
    <div class="map-stat-label">Land Type</div>
    <div class="map-stat-value">
        ${escapeHtml(state.selectedLandType || 'None')}
    </div>
</div>
            </div>
            <div class="map-panel-section">
                <div class="map-panel-kicker">Road Network</div>
                ${renderFeatureList(roadMatches, 'fa-road', 'No named roads matched inside this barangay.')}
            </div>
            <div class="map-panel-section">
                <div class="map-panel-kicker">Visible Facilities</div>
                ${renderFeatureList(buildingMatches, 'fa-building', 'No named building records matched inside this barangay.')}
            </div>
        `;
    }

    function renderFeatureList(items, iconClass, emptyMessage) {
        if (!items.length) {
            return `
                <div class="map-feature-item">
                    <i class="fas ${iconClass}"></i>
                    <span>${escapeHtml(emptyMessage)}</span>
                </div>
            `;
        }

        return `
            <ul class="map-feature-list">
                ${items.map((item) => `
                    <li class="map-feature-item">
                        <i class="fas ${iconClass}"></i>
                        <span>${escapeHtml(item)}</span>
                    </li>
                `).join('')}
            </ul>
        `;
    }

    function findNamedRoadsInBarangay(barangayFeature) {
        return uniqueLabels(state.namedRoads
            .filter((roadFeature) => {
                const point = getRepresentativePoint(roadFeature.geometry);
                return point && d3.geoContains(barangayFeature, point);
            })
            .map(getRoadLabel)).slice(0, 6);
    }

    function findNamedBuildingsInBarangay(barangayFeature) {
        return uniqueLabels(state.namedBuildings
            .filter((buildingFeature) => {
                const point = getRepresentativePoint(buildingFeature.geometry);
                return point && d3.geoContains(barangayFeature, point);
            })
            .map((feature) => feature.properties.name)).slice(0, 6);
    }

    function buildBuildingBuckets(features) {
        return {
            low: sampleBuildings(features, BUILDING_RENDER_TIERS.low.step),
            medium: sampleBuildings(features, BUILDING_RENDER_TIERS.medium.step),
            high: sampleBuildings(features, BUILDING_RENDER_TIERS.high.step),
        };
    }

    function sampleBuildings(features, sampleStep) {
        const selected = [];
        const seen = new Set();

        features.forEach((feature, index) => {
            const key = getFeatureKey(feature, index);
            const name = feature?.properties?.name;
            const includeBySample = index % sampleStep === 0;
            const includeByName = typeof name === 'string' && name.trim() !== '';

            if ((includeBySample || includeByName) && !seen.has(key)) {
                selected.push(feature);
                seen.add(key);
            }
        });

        return selected;
    }

    function getBuildingTier(scale) {
        if (scale >= 10) {
            return 'high';
        }
        if (scale >= 4) {
            return 'medium';
        }
        return 'low';
    }

    function getFeatureKey(feature, fallbackIndex) {
        return feature?.properties?.osm_id || fallbackIndex || JSON.stringify(feature?.geometry?.coordinates?.[0]?.[0] || []);
    }

    function getRepresentativePoint(geometry) {
        if (!geometry || !Array.isArray(geometry.coordinates)) {
            return null;
        }

        return unwrapPoint(geometry.coordinates);
    }

    function unwrapPoint(value) {
        if (!Array.isArray(value)) {
            return null;
        }

        if (value.length >= 2 && typeof value[0] === 'number' && typeof value[1] === 'number') {
            return [value[0], value[1]];
        }

        for (const entry of value) {
            const point = unwrapPoint(entry);
            if (point) {
                return point;
            }
        }

        return null;
    }

    function getBarangayName(feature) {
        return feature?.properties?.NAME_3 || 'Unnamed barangay';
    }

    function getRoadLabel(feature) {
        if (!feature || !feature.properties) {
            return 'Unnamed road';
        }

        const name = typeof feature.properties.name === 'string' ? feature.properties.name.trim() : '';
        const ref = typeof feature.properties.ref === 'string' ? feature.properties.ref.trim() : '';

        if (name && ref) {
            return `${name} (${ref})`;
        }

        if (name) {
            return name;
        }

        if (ref) {
            return `Route ${ref}`;
        }

        return 'Unnamed road';
    }

    function getRoadStrokeWidth(fclass) {
        if (fclass === 'trunk' || fclass === 'primary') {
            return 3;
        }
        if (fclass === 'secondary') {
            return 2;
        }
        if (fclass === 'tertiary') {
            return 1.5;
        }
        return 1;
    }

    function updateStatus(message) {

        // SAFETY CHECK
        if (!statusText) {
            return;
        }

        if (message) {

            statusText.textContent = message;
            return;
        }

        const scale =
            (state.transform?.k || 1).toFixed(1);

        if (
            state.drawing.active &&
            state.drawing.zoneType
        ) {

            statusText.textContent =
                `Drawing ${ZONING_STYLES[state.drawing.zoneType].label}
                | ${state.drawing.points.length} pts
                | ${scale}x zoom`;

            return;
        }

        if (
            state.drawing.editing &&
            state.selectedZoningId
        ) {

            const selectedPolygon =
                getSelectedZoningPolygon();

            if (selectedPolygon) {

                statusText.textContent =
                    `Editing ${ZONING_STYLES[selectedPolygon.zoneType].label}
                    | ${selectedPolygon.coordinates.length} vertices
                    | ${scale}x zoom`;

                return;
            }
        }

        if (state.selectedBarangay) {

            statusText.textContent =
                `${getBarangayName(state.selectedBarangay)}
                selected | ${scale}x zoom`;

            return;
        }

        statusText.textContent =
            `GIS ready | ${scale}x zoom`;
    }

    function showTooltip(event, html) {
        tooltip
            .style('opacity', 1)
            .html(html);
        moveTooltip(event);
    }

    function moveTooltip(event) {
        tooltip
            .style('left', `${event.pageX + 15}px`)
            .style('top', `${event.pageY - 30}px`);
    }

    function hideTooltip() {
        tooltip.style('opacity', 0);
    }

    function formatArea(areaSqM) {
        if (!Number.isFinite(areaSqM) || areaSqM <= 0) {
            return 'Unavailable';
        }

        if (areaSqM >= 1000000) {
            return `${(areaSqM / 1000000).toFixed(2)} sq km`;
        }

        return `${(areaSqM / 10000).toFixed(2)} ha`;
    }

    function formatCoordinates(coords) {
        if (!Array.isArray(coords) || coords.length < 2 || !Number.isFinite(coords[0]) || !Number.isFinite(coords[1])) {
            return 'Unavailable';
        }

        return `${coords[1].toFixed(5)}, ${coords[0].toFixed(5)}`;
    }

    function formatAlias(alias) {
        if (typeof alias !== 'string') {
            return 'None';
        }

        const trimmed = alias.trim();
        return !trimmed || trimmed.toUpperCase() === 'NA' ? 'None' : trimmed;
    }

    function normalizeName(value) {
        return String(value || '').trim().toLowerCase();
    }

    function uniqueLabels(values) {
        return Array.from(new Set(values.filter((value) => typeof value === 'string' && value.trim() !== '')));
    }

    function clamp(min, value, max) {
        return Math.min(max, Math.max(min, value));
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
    function viewInfra(id) {

        console.log(
            "VIEW INFRASTRUCTURE:",
            id
        );

    }
    window.viewInfra = viewInfra;
    window.confirmArea = confirmArea;
    window.renderOverviewPanel = renderOverviewPanel;
    // ← ADD THIS MISSING FUNCTION
    function renderDraftPolygon() {
        const draftPoints = state.drawing.points.slice();
        if (state.drawing.active && state.drawing.hoverPoint) {
            draftPoints.push(state.drawing.hoverPoint);
        }

        const projectedPoints = draftPoints
            .map((coordinate) => projection(coordinate))
            .filter((coordinate) => Array.isArray(coordinate) && Number.isFinite(coordinate[0]) && Number.isFinite(coordinate[1]));

        const previewData = projectedPoints.length >= 2 ? [projectedPoints] : [];
        const previewStyle = state.drawing.zoneType ? ZONING_STYLES[state.drawing.zoneType] : null;

        zoningGroups.draft.selectAll('polyline')
            .data(previewData)
            .join('polyline')
            .attr('points', (coordinates) => coordinates.map((coordinate) => coordinate.join(',')).join(' '))
            .attr('fill', 'none')
            .attr('stroke', previewStyle ? previewStyle.stroke : '#2563eb')
            .attr('stroke-width', 0.2)
            .attr('stroke-dasharray', '2 1');

        zoningGroups.draft.selectAll('circle')
            .data(projectedPoints)
            .join('circle')
            .attr('cx', (coordinate) => coordinate[0])
            .attr('cy', (coordinate) => coordinate[1])
            .attr('r', 0)
            .attr('fill', previewStyle ? previewStyle.stroke : '#2563eb')
            .attr('stroke', '#f5f5f0')
            .attr('stroke-width', 1.1);
    }
    function deleteInfraPolygon(id) {
            if (!confirm("Delete this infrastructure record from the map?")) return;

            fetch("delete_infrastructure.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ id: id })
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) { alert("Failed to delete."); return; }

                const idx = infrastructurePolygons.findIndex(p => p.id == id);
                if (idx !== -1) infrastructurePolygons.splice(idx, 1);

                state.selectedInfraId = null;
                renderInfrastructurePolygons();
                renderOverviewPanel();
            })
            .catch(err => console.error("DELETE INFRA ERROR:", err));
        }  // ← this closing brace was missing

        function isPointInClientBarangay(coordinate) {
            if (!window.currentBarangay) return true;
            if (!state.datasets?.barangays?.features) return true;

            const targetName = window.currentBarangay.toLowerCase().trim();

            const matchedBarangay = state.datasets.barangays.features.find(feature => {
                const name = getBarangayName(feature).toLowerCase().trim();
                return name === targetName || name.includes(targetName) || targetName.includes(name);
            });

            if (!matchedBarangay) return true;
            return d3.geoContains(matchedBarangay, coordinate);
        }

    window.deleteInfraPolygon = deleteInfraPolygon;

        Promise.all([
                d3.json('static/geojson/pontevedra_barangays.geojson'),
                d3.json('static/geojson/pontevedra_roads.geojson'),
                d3.json('static/geojson/pontevedra_waterways.geojson'),
                d3.json('static/geojson/pontevedra_buildings.geojson'),
            ]).then(([barangays, roads, waterways, buildings]) => {
                state.datasets = { barangays, roads, waterways, buildings };
                console.log('BARANGAYS LOADED:', barangays.features?.length); // ← add this
                state.buildingBuckets = buildBuildingBuckets(buildings.features || []);
                state.currentBuildingTier = getBuildingTier(1);
                state.renderedBuildings = state.buildingBuckets[state.currentBuildingTier];
                state.namedBuildings = (buildings.features || []).filter((feature) => {
                    const name = feature?.properties?.name;
                    return typeof name === 'string' && name.trim() !== '';
                });
                state.namedRoads = (roads.features || []).filter((feature) => {
                    const label = getRoadLabel(feature);
                    return label !== 'Unnamed road';
                });
                (barangays.features || []).forEach((feature) => {
                    state.barangayIndex.set(normalizeName(getBarangayName(feature)), feature);
                });
                fitProjection();
                renderMap();
                renderInfrastructurePolygons();
                renderZoningPolygons();
                if (
                    Array.isArray(window.clientLotCoordinates) &&
                    window.clientLotCoordinates.length >= 3
                ) {

                    state.clientLotPolygon = {
                        coordinates: window.clientLotCoordinates
                    };

                }
                renderClientLotPolygon();
                loadSavedZoningPolygons();
                renderDraftPolygon();
                populateSearch();
                bindUi();
                renderOverviewPanel();
                setLayerButtonState();
                updateDrawingUi();
                updateZoomDrivenVisibility(1);
                updateLabelStyles(1);
                updateBuildingLabelVisibility(1);
                applyDefaultView();
                updateStatus();
                attachResizeHandler();
                if (window.currentBarangay) {
                    focusClientBarangay();
}
            }).catch((error) => {
                
                console.error('MAP ERROR:', error);
                if (statusText) statusText.textContent = "Failed to load GIS map";
                if (infoPanel) infoPanel.innerHTML = `
                    <div class="map-panel-empty">
                        <i class="fas fa-triangle-exclamation"></i>
                        <h5>Unable to load GIS layers</h5>
                        <p>${escapeHtml(error?.message || 'Unknown map loading error.')}</p>
                    </div>
                `;
            });

})(); // ← closing IIFE
