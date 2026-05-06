<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Engineering Projects Map | MEO GeoSys</title>
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f7f4;
            color: #172016;
        }

        .page-shell {
            width: min(1200px, calc(100% - 32px));
            margin: 24px auto;
        }

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 16px;
        }

        .page-header h1 {
            margin: 0;
            font-size: 24px;
            line-height: 1.2;
        }

        .back-link {
            color: #1a5c2e;
            font-weight: 700;
            text-decoration: none;
        }

        #projectsMap {
            width: 100%;
            height: min(720px, calc(100vh - 130px));
            min-height: 460px;
            border: 1px solid rgba(26, 92, 46, 0.25);
        }

        .project-popup {
            display: grid;
            gap: 8px;
            min-width: 180px;
        }

        .project-popup strong {
            font-size: 14px;
            line-height: 1.3;
        }

        .project-status {
            width: fit-content;
            padding: 4px 8px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: capitalize;
        }

        .project-status.ongoing {
            background: #fff3cd;
            color: #7a4f01;
        }

        .project-status.completed {
            background: #d8f3dc;
            color: #1b5e20;
        }

        .map-error {
            margin: 12px 0 0;
            color: #9b1c1c;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <main class="page-shell">
        <header class="page-header">
            <h1>Engineering Projects Map</h1>
            <a class="back-link" href="admin_home.php">Back to dashboard</a>
        </header>

        <div id="projectsMap" aria-label="Map of engineering projects inside Pontevedra"></div>
    </main>

    <script
        src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    ></script>
    <script src="static/js/projects-map.js"></script>
</body>
</html>
