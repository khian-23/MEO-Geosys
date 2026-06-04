console.log("INFRASTRUCTURE GIS LOADED");

const mapElement = document.getElementById("map");

const width = mapElement.clientWidth;
const height = 700;

const svg = d3.select("#map")
    .append("svg")
    .attr("width", width)
    .attr("height", height);

const g = svg.append("g");

// =======================
// ZOOM
// =======================

svg.call(
    d3.zoom()
        .scaleExtent([0.5, 20])
        .on("zoom", (event) => {
            g.attr("transform", event.transform);
        })
);

// =======================
// PROJECTION
// =======================

const projection = d3.geoMercator();

const path = d3.geoPath()
    .projection(projection);

// =======================
// LOAD MAP DATA
// =======================

Promise.all([

    d3.json("static/geojson/pontevedra_barangays.geojson"),
    d3.json("static/geojson/pontevedra_roads.geojson"),
    d3.json("static/geojson/pontevedra_waterways.geojson"),
    d3.json("static/geojson/pontevedra_buildings.geojson")

]).then(([barangays, roads, waterways, buildings]) => {

    // PERFECT FIT
    projection.fitExtent(
        [
            [40, 40],
            [width - 40, height - 40]
        ],
        barangays
    );

    // =======================
    // BARANGAYS
    // =======================

    g.selectAll(".barangay")
        .data(barangays.features)
        .enter()
        .append("path")
        .attr("class", "barangay")
        .attr("d", path)
        .attr("fill", "#f5f1e8")
        .attr("stroke", "#8b887f")
        .attr("stroke-width", 0.8);

    // =======================
    // ROADS
    // =======================

    g.selectAll(".road")
        .data(roads.features)
        .enter()
        .append("path")
        .attr("class", "road")
        .attr("d", path)
        .attr("fill", "none")
        .attr("stroke", "#7b6f63")
        .attr("stroke-width", 0.6);

    // =======================
    // WATERWAYS
    // =======================

    g.selectAll(".waterway")
        .data(waterways.features)
        .enter()
        .append("path")
        .attr("class", "waterway")
        .attr("d", path)
        .attr("fill", "none")
        .attr("stroke", "#8bb8e8")
        .attr("stroke-width", 1);

    // =======================
    // BUILDINGS
    // =======================

    g.selectAll(".building")
        .data(buildings.features)
        .enter()
        .append("path")
        .attr("class", "building")
        .attr("d", path)
        .attr("fill", "#8d4b46")
        .attr("stroke", "none");

});