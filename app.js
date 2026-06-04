
const width = window.innerWidth;
const height = window.innerHeight;

const svg = d3.select("#map")
    .attr("width", width)
    .attr("height", height);

const g = svg.append("g");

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

    g.selectAll(".barangay")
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
        g.selectAll(".building")
            .data(buildings.features)
            .enter()
            .append("path")
            .attr("class", "building")
            .attr("d", path);

        // Building labels
        g.selectAll(".building-label")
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

        g.selectAll(".road")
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

            // Road size hierarchy
            .attr("stroke-width", d => {

                const type = d.properties.fclass;

                if (type === "primary") return 5;
                if (type === "secondary") return 3;
                if (type === "tertiary") return 2;

                return 1;
            });
    });

    // =======================
    // WATERWAYS
    // =======================

    d3.json("static/geojson/pontevedra_waterways.geojson")
    .then(water => {

        g.selectAll(".waterway")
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