const tooltip = d3.select("#tooltip");
const width = window.innerWidth;
const height = window.innerHeight;

const svg = d3.select("#map")
    .append("svg")
    .attr("width", width)
    .attr("height", height);

const g = svg.append("g");

// LAYER ORDER
const barangayLayer = g.append("g");
const roadLayer = g.append("g");
const waterLayer = g.append("g");
const buildingLayer = g.append("g");
const zoningLayer = g.append("g");
// =======================
// ZOOM + PAN
// =======================

svg.call(
    d3.zoom()
        .scaleExtent([0.5, 50])

        .on("zoom", (event) => {

            g.attr("transform", event.transform);

            // Show building labels only on deep zoom
            if (event.transform.k > 10) {

                d3.selectAll(".building-label")
                    .style("display", "block");

            } else {

                d3.selectAll(".building-label")
                    .style("display", "none");
            }
        })
);

// =======================
// PROJECTION
// =======================

const projection = d3.geoMercator();

const path = d3.geoPath()
    .projection(projection);

// =======================
// LOAD BARANGAYS
// =======================

d3.json("static/geojson/pontevedra_barangays.geojson")
.then(data => {

    projection.fitSize([width, height], data);

    // =======================
    // BARANGAYS
    // =======================

    barangayLayer.selectAll(".barangay")
        .data(data.features)
        .enter()
        .append("path")
        .attr("class", "barangay")
        .attr("d", path)

        .on("mouseover", function() {

            d3.select(this)
                .attr("fill", "#ff9800");
        })

        .on("mouseout", function() {

            d3.select(this)
                .attr("fill", "#f7f9fb");
        })

        .on("click", function(event, d) {

        document.getElementById("info").innerHTML = `
            <h2>${d.properties.NAME_3}</h2>

            <p>
                Municipality: Pontevedra
            </p>
        `;
        });

    // =======================
    // BUILDINGS
    // =======================

    d3.json("static/geojson/pontevedra_buildings.geojson")
    .then(buildings => {

        // Building polygons
        buildingLayer.selectAll(".building")
            .data(buildings.features)
            .enter()
            .append("path")
            .attr("class", "building")
            .attr("d", path);

        // Building labels
        buildingLayer.selectAll(".building-label")
            .data(
                buildings.features.filter(d =>
                    d.properties.name
                )
            )
            .enter()
            .append("text")
            .attr("class", "building-label")
            .attr("x", d => path.centroid(d)[0])
            .attr("y", d => path.centroid(d)[1])
            .text(d => d.properties.name);
    });

    // =======================
    // ROADS
    // =======================

    d3.json("static/geojson/pontevedra_roads.geojson")
    .then(roads => {

        roadLayer.selectAll(".road")
            .data(roads.features)
            .enter()
            .append("path")
            .attr("class", "road")
            .attr("d", path)

            // Road color hierarchy
            .attr("stroke", d => {

                const type = d.properties.fclass;

                if (type === "primary") return "#ffffff";
                if (type === "secondary") return "#f1f1f1";
                if (type === "tertiary") return "#d8d8d8";

                return "#bdbdbd";
            })

            .attr("stroke-width", d => {

                const type = d.properties.fclass;

                if (type === "primary") return 2.5;
                if (type === "secondary") return 1.8;
                if (type === "tertiary") return 1.2;

                return 0.6;
            })

    });

    // =======================
    // WATERWAYS
    // =======================

    d3.json("static/geojson/pontevedra_waterways.geojson")
    .then(water => {

        waterLayer.selectAll(".waterway")
            .data(water.features)
            .enter()
            .append("path")
            .attr("class", "waterway")
            .attr("d", path);
    });

    // =======================
    // BARANGAY LABELS
    // =======================

    g.selectAll(".label")
        .data(data.features)
        .enter()
        .append("text")
        .attr("class", "label")
        .attr("x", d => path.centroid(d)[0])
        .attr("y", d => path.centroid(d)[1])
        .text(d => d.properties.NAME_3);

});
// =======================
// LOAD SAVED ZONING
// =======================


fetch("load_zoning_polygons.php")

.then(res => res.json())

.then(polygons => {

    polygons.forEach(poly => {
        console.log(
            "PROJECTED:",
            poly.polygon_coordinates.map(d => projection(d))
        );
        let fillColor = "rgba(120,120,120,0.3)";
        let strokeColor = "#666";

        // RESIDENTIAL
        if (poly.zone_type === "residential") {

            fillColor = "rgba(59,130,246,0.45)";
            strokeColor = "#2563eb";
        }

        // COMMERCIAL
        if (poly.zone_type === "commercial") {

            fillColor = "rgba(251,146,60,0.45)";
            strokeColor = "#ea580c";
        }

        // AGRICULTURAL
        if (poly.zone_type === "agricultural") {

            fillColor = "rgba(34,197,94,0.45)";
            strokeColor = "#15803d";
        }

        zoningLayer.append("polygon")

            .attr(
                "points",

                poly.polygon_coordinates
                    .map(d => projection(d))
                    .map(d => d.join(","))
                    .join(" ")
            )

            .attr("fill", fillColor)

            .attr("stroke", strokeColor)

            .attr("stroke-width", 2)

            .attr("opacity", 1)
            .attr("fill", "red")
            .attr("stroke", "yellow")
            .attr("stroke-width", 6);
    });

    console.log("ZONING DISPLAYED");

})
.catch(error => {

    console.error(
        "ZONING LOAD ERROR:",
        error
    );

});