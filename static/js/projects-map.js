(function () {
  'use strict';

  const DEFAULT_CENTER = [10.3678, 122.8703];
  const DEFAULT_ZOOM = 13;

  const config = {
    mapId: 'projectsMap',
    boundaryUrl: 'static/geojson/pontevedra_boundary.geojson',
    projectsUrl: 'api/projects.php',
  };

  let map;
  let boundaryLayer;
  let projectLayer;
  let boundaryGeojson;

  document.addEventListener('DOMContentLoaded', initProjectsMap);

  async function initProjectsMap() {
    const mapElement = document.getElementById(config.mapId);
    if (!mapElement) {
      return;
    }

    map = L.map(config.mapId, {
      center: DEFAULT_CENTER,
      zoom: DEFAULT_ZOOM,
      minZoom: 12,
      maxZoom: 19,
      maxBoundsViscosity: 1.0,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    projectLayer = L.layerGroup().addTo(map);
    setTimeout(() => map.invalidateSize(), 0);

    try {
      await loadBoundary();
      await loadProjects();
    } catch (error) {
      showMapError(error.message || 'Unable to initialize map.');
    }
  }

  async function loadBoundary() {
    boundaryGeojson = await fetchJson(config.boundaryUrl);

    boundaryLayer = L.geoJSON(boundaryGeojson, {
      style: {
        color: '#1a5c2e',
        weight: 2,
        opacity: 0.9,
        fillColor: '#2a8a44',
        fillOpacity: 0.08,
      },
    }).addTo(map);

    const bounds = boundaryLayer.getBounds();
    if (!bounds.isValid()) {
      throw new Error('Boundary GeoJSON has no valid coordinates.');
    }

    map.fitBounds(bounds, { padding: [24, 24] });
    map.setMaxBounds(bounds.pad(0.08));
  }

  async function loadProjects() {
    const response = await fetchJson(config.projectsUrl);

    if (!response.success || !Array.isArray(response.data)) {
      throw new Error(response.error || 'Invalid project response.');
    }

    projectLayer.clearLayers();

    response.data
      .filter(isValidProject)
      .filter((project) => isInsideBoundary(project.longitude, project.latitude))
      .forEach(addProjectMarker);
  }

  async function fetchJson(url) {
    const response = await fetch(url, {
      headers: {
        Accept: 'application/json',
      },
      credentials: 'same-origin',
    });

    if (!response.ok) {
      throw new Error(`Request failed: ${response.status}`);
    }

    return response.json();
  }

  function addProjectMarker(project) {
    const marker = L.marker([project.latitude, project.longitude], {
      title: project.project_name,
    });

    marker.bindPopup(buildPopup(project), {
      maxWidth: 260,
    });

    marker.addTo(projectLayer);
  }

  function buildPopup(project) {
    const statusClass = project.status === 'completed' ? 'completed' : 'ongoing';

    return `
      <div class="project-popup">
        <strong>${escapeHtml(project.project_name)}</strong>
        <span class="project-status ${statusClass}">${escapeHtml(project.status)}</span>
      </div>
    `;
  }

  function isValidProject(project) {
    return (
      project &&
      Number.isFinite(Number(project.latitude)) &&
      Number.isFinite(Number(project.longitude)) &&
      typeof project.project_name === 'string' &&
      ['ongoing', 'completed'].includes(project.status)
    );
  }

  function isInsideBoundary(longitude, latitude) {
    if (!boundaryGeojson) {
      return true;
    }

    return boundaryGeojson.features.some((feature) => {
      if (!feature.geometry) {
        return false;
      }

      if (feature.geometry.type === 'Polygon') {
        return polygonContainsPoint(feature.geometry.coordinates, longitude, latitude);
      }

      if (feature.geometry.type === 'MultiPolygon') {
        return feature.geometry.coordinates.some((polygon) => polygonContainsPoint(polygon, longitude, latitude));
      }

      return false;
    });
  }

  function polygonContainsPoint(rings, longitude, latitude) {
    if (!Array.isArray(rings) || rings.length === 0) {
      return false;
    }

    const insideOuterRing = ringContainsPoint(rings[0], longitude, latitude);
    const insideHole = rings.slice(1).some((ring) => ringContainsPoint(ring, longitude, latitude));

    return insideOuterRing && !insideHole;
  }

  function ringContainsPoint(ring, longitude, latitude) {
    let inside = false;

    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
      const xi = Number(ring[i][0]);
      const yi = Number(ring[i][1]);
      const xj = Number(ring[j][0]);
      const yj = Number(ring[j][1]);

      const intersects = yi > latitude !== yj > latitude
        && longitude < ((xj - xi) * (latitude - yi)) / (yj - yi) + xi;

      if (intersects) {
        inside = !inside;
      }
    }

    return inside;
  }

  function escapeHtml(value) {
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function showMapError(message) {
    const mapElement = document.getElementById(config.mapId);
    if (!mapElement) {
      return;
    }

    mapElement.insertAdjacentHTML(
      'afterend',
      `<p class="map-error">${escapeHtml(message)}</p>`
    );
  }
})();
