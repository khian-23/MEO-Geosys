<?php include 'db.php'; ?>
<?php
$error = $_SESSION['login_error'] ?? '';
$reg_error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';

unset($_SESSION['login_error'], $_SESSION['success'], $_SESSION['old']);

$show_login = !isset($_GET['form']) || $_GET['form'] === 'login' || !empty($error);
$show_register = isset($_GET['form']) && $_GET['form'] === 'register' || !empty($reg_error);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MEO — GeoSys | Municipal Engineering Office</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Outfit:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            /* Logo-derived palette */
            --forest:       #1a5c2e;
            --forest-deep:  #0f3d1e;
            --forest-mid:   #1e6e35;
            --forest-light: #2a8a44;
            --forest-pale:  rgba(26,92,46,0.12);
            --gold:         #d4a017;
            --gold-bright:  #f0bc1e;
            --gold-pale:    rgba(212,160,23,0.15);
            --gold-glow:    rgba(240,188,30,0.25);
            --crimson:      #9b1c1c;
            --crimson-mid:  #b91c1c;
            --crimson-pale: rgba(155,28,28,0.12);
            --ivory:        #faf6ee;
            --ivory-warm:   #f5efe0;
            --cream:        #ede5d0;
            --ink:          #1a1208;
            --ink-soft:     #2d2010;
            --muted:        rgba(26,18,8,0.5);
            --muted-light:  rgba(26,18,8,0.35);
            --border:       rgba(26,92,46,0.18);
            --border-gold:  rgba(212,160,23,0.3);
            --border-strong:rgba(26,92,46,0.32);
            --card-bg:      rgba(255,255,255,0.6);
            --card-hover:   rgba(255,255,255,0.75);

            --font-display: 'Cormorant Garamond', serif;
            --font-body:    'Outfit', sans-serif;
            --font-mono:    'JetBrains Mono', monospace;

            --radius-sm:  6px;
            --radius-md:  10px;
            --radius-lg:  16px;
            --radius-xl:  22px;
        }

        html, body {
            height: 100%;
            font-family: var(--font-body);
            background: var(--ivory);
            color: var(--ink);
            overflow: hidden;
        }

        /* ─── BACKGROUND ─── */
        .bg-layer {
            position: fixed; inset: 0; z-index: 0;
            background:
                radial-gradient(ellipse 80% 70% at 15% 50%, rgba(26,92,46,0.08) 0%, transparent 60%),
                radial-gradient(ellipse 50% 50% at 85% 15%, rgba(212,160,23,0.07) 0%, transparent 55%),
                radial-gradient(ellipse 40% 60% at 75% 85%, rgba(155,28,28,0.05) 0%, transparent 50%),
                linear-gradient(160deg, #faf6ee 0%, #f2ead5 40%, #eee4ca 100%);
        }

        /* Subtle noise texture */
        .bg-texture {
            position: fixed; inset: 0; z-index: 0; opacity: 0.03;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 512 512' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
            background-size: 256px 256px;
        }

        /* Decorative corner ornaments */
        .bg-ornament {
            position: fixed; z-index: 0;
            width: 320px; height: 320px;
            border-radius: 50%;
            pointer-events: none;
        }
        .bg-ornament.tl {
            top: -80px; left: -80px;
            background: radial-gradient(circle, rgba(26,92,46,0.07) 0%, transparent 70%);
        }
        .bg-ornament.br {
            bottom: -80px; right: -80px;
            background: radial-gradient(circle, rgba(212,160,23,0.08) 0%, transparent 70%);
        }
        .bg-ornament.tr {
            top: -60px; right: 280px;
            width: 200px; height: 200px;
            background: radial-gradient(circle, rgba(155,28,28,0.05) 0%, transparent 70%);
        }

        /* Horizontal rule lines */
        .bg-lines {
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background-image: repeating-linear-gradient(
                0deg,
                transparent,
                transparent 79px,
                rgba(26,92,46,0.04) 79px,
                rgba(26,92,46,0.04) 80px
            );
        }

        /* ─── LAYOUT ─── */
        .page {
            position: relative; z-index: 1;
            display: grid;
            grid-template-rows: 68px 1fr 44px;
            height: 100vh;
        }

        /* ─── TOPBAR ─── */
        .topbar {
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 2.5rem;
            border-bottom: 1px solid var(--border-gold);
            background: rgba(250,246,238,0.85);
            backdrop-filter: blur(16px);
            position: relative;
        }
        /* Gold accent line at top */
        .topbar::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 3px;
            background: linear-gradient(90deg, var(--crimson) 0%, var(--gold) 30%, var(--forest) 70%, var(--gold) 100%);
        }

        .topbar-left { display: flex; align-items: center; gap: 14px; }

        .topbar-logo {
            width: 44px; height: 44px; border-radius: 50%;
            overflow: hidden;
            border: 2px solid var(--border-gold);
            box-shadow: 0 2px 12px rgba(212,160,23,0.2), 0 0 0 3px rgba(26,92,46,0.08);
            flex-shrink: 0;
        }
        .topbar-logo img {
            width: 100%; height: 100%; object-fit: cover;
        }

        .brand-divider {
            width: 1px; height: 28px;
            background: var(--border-gold);
        }

        .brand-name {
            font-family: var(--font-display);
            font-size: 18px; font-weight: 600;
            letter-spacing: 0.04em;
            color: var(--forest-deep);
        }
        .brand-tagline {
            font-size: 10px; font-family: var(--font-mono);
            color: var(--muted); margin-top: 1px;
            letter-spacing: 0.08em; text-transform: uppercase;
        }

        .topbar-right { display: flex; align-items: center; gap: 8px; }

        .status-pill {
            display: flex; align-items: center; gap: 6px;
            font-size: 10px; font-family: var(--font-mono);
            color: var(--forest-mid);
            background: rgba(26,92,46,0.08);
            border: 1px solid rgba(26,92,46,0.2);
            padding: 5px 12px; border-radius: 99px;
            letter-spacing: 0.06em;
        }
        .status-dot {
            width: 6px; height: 6px; border-radius: 50%;
            background: var(--forest-light);
            animation: pulse 2.5s infinite;
        }
        @keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:0.5;transform:scale(0.8)} }

        .province-tag {
            font-size: 10px; font-family: var(--font-mono);
            color: var(--muted);
            background: var(--gold-pale);
            border: 1px solid var(--border-gold);
            padding: 5px 12px; border-radius: 99px;
            letter-spacing: 0.06em;
        }

        /* ─── MAIN ─── */
        .main {
            display: grid;
            grid-template-columns: 1fr 440px;
            overflow: hidden;
        }

        /* ─── INFO PANEL ─── */
        .info-panel {
            padding: 2.5rem 3rem 2.5rem 4rem;
            display: flex; flex-direction: column; justify-content: center;
            gap: 2rem; overflow-y: auto; scrollbar-width: none;
        }
        .info-panel::-webkit-scrollbar { display: none; }

        /* Big decorative seal */
        .seal-display {
            position: relative;
            display: flex; align-items: center; gap: 2rem;
        }
        .seal-large {
            width: 100px; height: 100px; border-radius: 50%;
            overflow: hidden; flex-shrink: 0;
            border: 3px solid var(--gold);
            box-shadow:
                0 0 0 6px rgba(212,160,23,0.12),
                0 0 0 12px rgba(26,92,46,0.06),
                0 8px 32px rgba(26,92,46,0.15);
            animation: sealFloat 4s ease-in-out infinite;
        }
        @keyframes sealFloat {
            0%,100%{transform:translateY(0)} 50%{transform:translateY(-5px)}
        }
        .seal-large img { width: 100%; height: 100%; object-fit: cover; }

        .seal-text {}
        .section-tag {
            display: inline-flex; align-items: center; gap: 8px;
            font-size: 10px; font-family: var(--font-mono); font-weight: 500;
            color: var(--crimson);
            background: var(--crimson-pale);
            border: 1px solid rgba(155,28,28,0.22);
            padding: 5px 12px; border-radius: 99px; width: fit-content;
            letter-spacing: 0.1em; text-transform: uppercase;
            margin-bottom: 10px;
        }
        .section-tag::before {
            content: ''; width: 5px; height: 5px; border-radius: 50%;
            background: var(--crimson);
        }

        .info-title {
            font-family: var(--font-display);
            font-size: 38px; font-weight: 700; line-height: 1.1;
            color: var(--forest-deep); letter-spacing: -0.01em;
        }
        .info-title em {
            font-style: normal;
            color: var(--gold);
            -webkit-text-stroke: 0.5px var(--gold);
        }

        .info-body {
            font-size: 13.5px; line-height: 1.85; color: var(--muted);
            max-width: 460px; font-weight: 400;
        }

        /* Gold divider ornament */
        .ornament-divider {
            display: flex; align-items: center; gap: 12px;
        }
        .ornament-divider::before,
        .ornament-divider::after {
            content: ''; flex: 1; height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-gold));
        }
        .ornament-divider::after {
            background: linear-gradient(90deg, var(--border-gold), transparent);
        }
        .ornament-center {
            font-size: 14px; color: var(--gold);
        }

        .stat-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 10px; }
        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-lg);
            padding: 18px 16px;
            transition: all 0.25s;
            position: relative; overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 2px;
            background: linear-gradient(90deg, var(--forest), var(--gold));
            transform: scaleX(0); transform-origin: left;
            transition: transform 0.3s;
        }
        .stat-card:hover::before { transform: scaleX(1); }
        .stat-card:hover {
            border-color: var(--gold);
            background: var(--card-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(212,160,23,0.15);
        }
        .stat-num {
            font-family: var(--font-display);
            font-size: 30px; font-weight: 700;
            color: var(--forest-deep);
            margin-bottom: 3px;
        }
        .stat-label { font-size: 10px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.08em; font-family: var(--font-mono); }

        .feature-list { display: flex; flex-direction: column; gap: 10px; }
        .feature-item {
            display: flex; align-items: flex-start; gap: 12px;
            font-size: 13px; color: var(--muted); line-height: 1.65;
        }
        .feature-icon {
            width: 30px; height: 30px; flex-shrink: 0;
            background: rgba(26,92,46,0.08);
            border: 1px solid rgba(26,92,46,0.18);
            border-radius: var(--radius-sm);
            display: flex; align-items: center; justify-content: center;
        }
        .feature-icon svg {
            width: 13px; height: 13px;
            stroke: var(--forest-mid); fill: none;
            stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
        }

        /* ─── FORM PANEL ─── */
        .form-panel {
            display: flex; flex-direction: column; justify-content: center;
            padding: 2rem;
            border-left: 1px solid var(--border-gold);
            background: rgba(250,246,238,0.5);
            backdrop-filter: blur(20px);
            overflow-y: auto; scrollbar-width: none;
        }
        .form-panel::-webkit-scrollbar { display: none; }

        .form-card {
            background: rgba(255,255,255,0.75);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            padding: 2rem;
            box-shadow:
                0 4px 24px rgba(26,92,46,0.08),
                0 1px 0 rgba(255,255,255,0.9) inset;
        }

        /* Header in form card */
        .form-card-header {
            display: flex; align-items: center; gap: 12px;
            margin-bottom: 1.5rem;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid var(--border-gold);
        }
        .form-seal-mini {
            width: 40px; height: 40px; border-radius: 50%;
            overflow: hidden;
            border: 1.5px solid var(--gold);
            box-shadow: 0 2px 8px rgba(212,160,23,0.2);
            flex-shrink: 0;
        }
        .form-seal-mini img { width: 100%; height: 100%; object-fit: cover; }
        .form-card-title {
            font-family: var(--font-display);
            font-size: 14px; font-weight: 600;
            color: var(--forest-deep); line-height: 1.3;
        }
        .form-card-sub {
            font-size: 10px; font-family: var(--font-mono);
            color: var(--muted); margin-top: 2px; letter-spacing: 0.06em;
        }

        /* Tabs */
        .tabs {
            display: flex; gap: 2px;
            background: rgba(26,92,46,0.06);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 3px;
            margin-bottom: 1.5rem;
        }
        .tab-btn {
            flex: 1; padding: 8px 0; font-size: 12px; font-weight: 500;
            border: none; border-radius: 7px; cursor: pointer;
            background: transparent; color: var(--muted);
            font-family: var(--font-body);
            transition: all 0.2s; letter-spacing: 0.02em;
        }
        .tab-btn.active {
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            color: #fff;
            box-shadow: 0 2px 8px rgba(26,92,46,0.3);
        }
        .tab-btn:not(.active):hover { color: var(--forest); background: rgba(26,92,46,0.06); }

        .form-section { display: none; }
        .form-section.active { display: block; }

        .form-heading {
            font-family: var(--font-display);
            font-size: 22px; font-weight: 700;
            color: var(--forest-deep); margin-bottom: 2px;
        }
        .form-sub {
            font-size: 11px; color: var(--muted);
            margin-bottom: 1.25rem;
            font-family: var(--font-mono); letter-spacing: 0.04em;
        }

        /* Fields */
        .field { margin-bottom: 11px; }
        .field-label {
            font-size: 10px; color: var(--muted);
            margin-bottom: 5px; display: block;
            letter-spacing: 0.08em; text-transform: uppercase;
            font-family: var(--font-mono);
        }
        .field-input {
            width: 100%; padding: 10px 13px;
            font-size: 13px; font-family: var(--font-body);
            background: rgba(255,255,255,0.8);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            color: var(--ink);
            outline: none;
            transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
        }
        .field-input::placeholder { color: rgba(26,18,8,0.22); }
        .field-input:focus {
            border-color: var(--forest-light);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(26,92,46,0.1);
        }
        .field-input option { background: #fff; color: var(--ink); }
        .row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .row3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 6px; }

        /* Alert */
        .alert {
            padding: 10px 13px; border-radius: var(--radius-md);
            font-size: 11px; margin-bottom: 12px;
            font-family: var(--font-mono); letter-spacing: 0.03em;
        }
        .alert-error {
            background: var(--crimson-pale);
            border: 1px solid rgba(155,28,28,0.25);
            color: var(--crimson);
        }
        .alert-success {
            background: rgba(26,92,46,0.08);
            border: 1px solid rgba(26,92,46,0.25);
            color: var(--forest-mid);
        }

        /* Checkbox */
        .checkbox-field {
            display: flex; align-items: center; gap: 10px;
            margin: 14px 0;
        }
        .checkbox-field input {
            width: 16px; height: 16px;
            cursor: pointer; accent-color: var(--forest);
            border-radius: 4px;
        }
        .checkbox-field label { font-size: 12px; color: var(--muted); cursor: pointer; }
        .checkbox-field a { color: var(--forest-mid); text-decoration: none; }
        .checkbox-field a:hover { text-decoration: underline; }

        /* Submit button */
        .btn-primary {
            width: 100%; padding: 12px; margin-top: 4px;
            font-size: 13px; font-weight: 600; letter-spacing: 0.06em;
            text-transform: uppercase;
            font-family: var(--font-body);
            background: linear-gradient(135deg, var(--forest-deep), var(--forest-mid));
            color: #fff; border: none; border-radius: var(--radius-md);
            cursor: pointer;
            box-shadow:
                0 4px 18px rgba(26,92,46,0.3),
                0 1px 0 rgba(255,255,255,0.1) inset;
            transition: transform 0.15s, box-shadow 0.15s, opacity 0.15s;
            position: relative; overflow: hidden;
        }
        .btn-primary::before {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(90deg, transparent 0%, rgba(212,160,23,0.15) 50%, transparent 100%);
            transform: translateX(-100%);
            transition: transform 0.5s;
        }
        .btn-primary:hover::before { transform: translateX(100%); }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 24px rgba(26,92,46,0.4);
        }
        .btn-primary:active { transform: scale(0.98); }
        .btn-primary:disabled { opacity: 0.55; cursor: not-allowed; }

        .form-footer {
            margin-top: 1rem; text-align: center;
            font-size: 12px; color: var(--muted);
        }
        .form-footer button {
            background: none; border: none; cursor: pointer;
            color: var(--forest-mid); font-size: 12px;
            font-family: var(--font-body); padding: 0; font-weight: 500;
        }
        .form-footer button:hover { text-decoration: underline; }

        /* ─── FOOTER ─── */
        .footer {
            display: flex; align-items: center; justify-content: center;
            font-size: 10px; color: var(--muted-light);
            font-family: var(--font-mono); letter-spacing: 0.06em;
            border-top: 1px solid var(--border-gold);
            background: rgba(250,246,238,0.8);
            backdrop-filter: blur(12px);
            gap: 10px;
        }
        .footer-sep { color: var(--gold); opacity: 0.5; }
        .footer-seal { width: 18px; height: 18px; border-radius: 50%; overflow: hidden; opacity: 0.6; }
        .footer-seal img { width: 100%; height: 100%; object-fit: cover; }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 940px) {
            html, body { overflow: auto; }
            .page { grid-template-rows: 68px auto 44px; height: auto; }
            .main { grid-template-columns: 1fr; }
            .info-panel { padding: 2rem 1.75rem; border-bottom: 1px solid var(--border-gold); }
            .form-panel { border-left: none; }
            .info-title { font-size: 30px; }
            .seal-large { width: 80px; height: 80px; }
        }
        @media (max-width: 560px) {
            .stat-grid { grid-template-columns: 1fr 1fr; }
            .row3 { grid-template-columns: 1fr; }
            .row2 { grid-template-columns: 1fr; }
            .topbar { padding: 0 1.25rem; }
            .brand-divider, .province-tag { display: none; }
        }
    </style>
</head>
<body>

<div class="bg-layer"></div>
<div class="bg-texture"></div>
<div class="bg-lines"></div>
<div class="bg-ornament tl"></div>
<div class="bg-ornament br"></div>
<div class="bg-ornament tr"></div>

<div class="page">

    <!-- TOPBAR -->
    <header class="topbar">
        <div class="topbar-left">
            <div class="topbar-logo">
                <img src="download1.jpg" alt="Municipality of Pontevedra Seal">
            </div>
            <div class="brand-divider"></div>
            <div>
                <div class="brand-name">MEO — GeoSys</div>
                <div class="brand-tagline">Municipal Engineering Office · Pontevedra</div>
            </div>
        </div>
        <div class="topbar-right">
            <div class="status-pill">
                <div class="status-dot"></div>
                System Online
            </div>
            <div class="province-tag">Negros Occidental</div>
        </div>
    </header>

    <!-- MAIN -->
    <main class="main">

        <!-- INFO PANEL -->
        <section class="info-panel">

            <div class="seal-display">
                <div class="seal-large">
                    <img src="download1.jpg" alt="Official Seal of Pontevedra">
                </div>
                <div class="seal-text">
                    <div class="section-tag">Infrastructure Management Portal</div>
                    <h1 class="info-title">Municipal<br>Engineering<br><em>Office Portal</em></h1>
                </div>
            </div>

            <p class="info-body">
                Access infrastructure records, project tracking, and technical documentation
                for public works within the Municipality of Pontevedra. Serving our community
                with safe, sustainable, and modern engineering practices since establishment.
            </p>

            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-num">48</div>
                    <div class="stat-label">Active Projects</div>
                </div>
                <div class="stat-card">
                    <div class="stat-num">132<small style="font-size:14px;color:var(--muted);font-family:var(--font-body)">km</small></div>
                    <div class="stat-label">Roads Managed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-num">210</div>
                    <div class="stat-label">Structures</div>
                </div>
            </div>

            <div class="ornament-divider">
                <span class="ornament-center">✦</span>
            </div>

            <div class="feature-list">
                <div class="feature-item">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    </div>
                    Roads, bridges, drainage systems &amp; government building oversight
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </div>
                    Technical assistance with national standards &amp; compliance monitoring
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
                    </div>
                    Disaster risk reduction &amp; sustainable engineering initiatives
                </div>
            </div>

        </section>

        <!-- FORM PANEL -->
        <aside class="form-panel">
            <div class="form-card">

                <div class="form-card-header">
                    <div class="form-seal-mini">
                        <img src="download1.jpg" alt="Seal">
                    </div>
                    <div>
                        <div class="form-card-title">Municipality of Pontevedra</div>
                        <div class="form-card-sub">// Official Staff Portal Access</div>
                    </div>
                </div>

                <div class="tabs">
                    <button class="tab-btn <?php echo $show_login ? 'active' : ''; ?>" onclick="switchTab('login', this)">Sign In</button>
                    <button class="tab-btn <?php echo $show_register ? 'active' : ''; ?>" onclick="switchTab('register', this)">Register</button>
                </div>

                <!-- LOGIN -->
                <div id="loginForm" class="form-section <?php echo $show_login ? 'active' : ''; ?>">
                    <?php if($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <div class="form-heading">Welcome Back</div>
                    <div class="form-sub">// authenticate your MEO account</div>

                    <form method="POST" action="login.php">
                        <div class="field">
                            <label class="field-label">Email address</label>
                            <input class="field-input" type="email" name="login_input" placeholder="you@example.com" required>
                        </div>
                        <div class="field">
                            <label class="field-label">Password</label>
                            <input class="field-input" type="password" name="password" placeholder="••••••••" required>
                        </div>
                        <button class="btn-primary" type="submit">Sign In to Portal</button>
                    </form>

                    <div class="form-footer">
                        No account yet? <button onclick="switchTabByName('register')">Register here</button>
                    </div>
                </div>

                <!-- REGISTER -->
                <div id="registerForm" class="form-section <?php echo $show_register ? 'active' : ''; ?>">
                    <?php if($reg_error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($reg_error); ?></div>
                    <?php endif; ?>

                    <div class="form-heading">Create Account</div>
                    <div class="form-sub">// register as MEO staff member</div>

                    <form id="registerFormElement" method="POST" action="register.php">
                        <div class="field">
                            <label class="field-label">Full name</label>
                            <div class="row3">
                                <input class="field-input" type="text" name="first_name" placeholder="First" value="<?php echo htmlspecialchars($old['first_name'] ?? ''); ?>" required>
                                <input class="field-input" type="text" name="middle_name" placeholder="Middle" value="<?php echo htmlspecialchars($old['middle_name'] ?? ''); ?>">
                                <input class="field-input" type="text" name="last_name" placeholder="Last" value="<?php echo htmlspecialchars($old['last_name'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="field">
                            <label class="field-label">Email address</label>
                            <input class="field-input" type="email" name="email" placeholder="you@example.com" value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>" required>
                        </div>
                        <div class="field">
                            <label class="field-label">Phone number</label>
                            <input class="field-input" type="text" name="phone" placeholder="+63XXXXXXXXXX" value="<?php echo htmlspecialchars($old['phone'] ?? ''); ?>" required>
                        </div>
                        <div class="field">
                            <label class="field-label">Address</label>
                            <div class="row3">
                                <select class="field-input" name="barangay" required>
                                    <option value="" disabled selected>Barangay</option>
                                    <option value="Antipolo" <?php echo ($old['barangay'] ?? '') === 'Antipolo' ? 'selected' : ''; ?>>Antipolo</option>
                                    <option value="Barangay I" <?php echo ($old['barangay'] ?? '') === 'Barangay I' ? 'selected' : ''; ?>>Barangay I</option>
                                    <option value="Barangay II" <?php echo ($old['barangay'] ?? '') === 'Barangay II' ? 'selected' : ''; ?>>Barangay II</option>
                                    <option value="Barangay III" <?php echo ($old['barangay'] ?? '') === 'Barangay III' ? 'selected' : ''; ?>>Barangay III</option>
                                    <option value="Buenavista Gibong" <?php echo ($old['barangay'] ?? '') === 'Buenavista Gibong' ? 'selected' : ''; ?>>Buenavista Gibong</option>
                                    <option value="Buenavista Rizal" <?php echo ($old['barangay'] ?? '') === 'Buenavista Rizal' ? 'selected' : ''; ?>>Buenavista Rizal</option>
                                    <option value="Burgos" <?php echo ($old['barangay'] ?? '') === 'Burgos' ? 'selected' : ''; ?>>Burgos</option>
                                    <option value="Cambarus" <?php echo ($old['barangay'] ?? '') === 'Cambarus' ? 'selected' : ''; ?>>Cambarus</option>
                                    <option value="Canroma" <?php echo ($old['barangay'] ?? '') === 'Canroma' ? 'selected' : ''; ?>>Canroma</option>
                                    <option value="Don Salvador Benedicto" <?php echo ($old['barangay'] ?? '') === 'Don Salvador Benedicto' ? 'selected' : ''; ?>>Don Salvador Benedicto</option>
                                    <option value="General Malvar" <?php echo ($old['barangay'] ?? '') === 'General Malvar' ? 'selected' : ''; ?>>General Malvar</option>
                                    <option value="Gomez" <?php echo ($old['barangay'] ?? '') === 'Gomez' ? 'selected' : ''; ?>>Gomez</option>
                                    <option value="M. H. del Pilar" <?php echo ($old['barangay'] ?? '') === 'M. H. del Pilar' ? 'selected' : ''; ?>>M. H. del Pilar</option>
                                    <option value="Mabini" <?php echo ($old['barangay'] ?? '') === 'Mabini' ? 'selected' : ''; ?>>Mabini</option>
                                    <option value="Miranda" <?php echo ($old['barangay'] ?? '') === 'Miranda' ? 'selected' : ''; ?>>Miranda</option>
                                    <option value="Pandan" <?php echo ($old['barangay'] ?? '') === 'Pandan' ? 'selected' : ''; ?>>Pandan</option>
                                    <option value="Recreo" <?php echo ($old['barangay'] ?? '') === 'Recreo' ? 'selected' : ''; ?>>Recreo</option>
                                    <option value="San Isidro" <?php echo ($old['barangay'] ?? '') === 'San Isidro' ? 'selected' : ''; ?>>San Isidro</option>
                                    <option value="San Juan" <?php echo ($old['barangay'] ?? '') === 'San Juan' ? 'selected' : ''; ?>>San Juan</option>
                                    <option value="Zamora" <?php echo ($old['barangay'] ?? '') === 'Zamora' ? 'selected' : ''; ?>>Zamora</option>
                                </select>
                                <input class="field-input" type="text" name="municipality" value="Pontevedra" readonly>
                                <input class="field-input" type="text" name="province" value="Negros Occidental" readonly>
                            </div>
                        </div>
                        <div class="field">
                            <label class="field-label">Password</label>
                            <div class="row2">
                                <input class="field-input" type="password" name="password" placeholder="Password" required>
                                <input class="field-input" type="password" name="confirm_password" placeholder="Confirm" required>
                            </div>
                        </div>

                        <div class="checkbox-field">
                            <input type="checkbox" id="termsCheckbox" required>
                            <label for="termsCheckbox">
                                I agree to the <a href="#" target="_blank">Terms and Policies</a>
                            </label>
                        </div>

                        <button class="btn-primary" type="submit" id="registerBtn">Create Account</button>
                    </form>

                    <div class="form-footer">
                        Already registered? <button onclick="switchTabByName('login')">Sign in here</button>
                    </div>
                </div>

            </div>
        </aside>

    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-seal">
            <img src="download1.jpg" alt="Seal">
        </div>
        © 2026 Municipal Engineering Office — Pontevedra
        <span class="footer-sep">✦</span>
        All rights reserved
    </footer>

</div>

<script>
function switchTab(name, btn) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.form-section').forEach(s => s.classList.remove('active'));
    document.getElementById(name + 'Form').classList.add('active');
}

function switchTabByName(name) {
    const idx = name === 'login' ? 0 : 1;
    const btn = document.querySelectorAll('.tab-btn')[idx];
    switchTab(name, btn);
}

const regForm = document.getElementById('registerFormElement');
const termsCheckbox = document.getElementById('termsCheckbox');
const registerBtn = document.getElementById('registerBtn');

termsCheckbox.addEventListener('change', function() {
    registerBtn.disabled = !this.checked;
});
registerBtn.disabled = !termsCheckbox.checked;

regForm.addEventListener('submit', function(e) {
    const password = regForm.password.value;
    const confirm = regForm.confirm_password.value;

    if (password !== confirm) {
        e.preventDefault();
        alert('Passwords do not match!');
        regForm.confirm_password.focus();
        return false;
    }

    const phoneRegex = /^\+63\d{10}$/;
    if (!phoneRegex.test(regForm.phone.value)) {
        e.preventDefault();
        alert('Phone number must be in +63XXXXXXXXXX format.');
        regForm.phone.focus();
        return false;
    }

    if (!termsCheckbox.checked) {
        e.preventDefault();
        alert('You must agree to the Terms and Policies.');
        return false;
    }
});

const inputs = Array.from(regForm.querySelectorAll('input'));
inputs.forEach((input, index) => {
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const next = inputs[index + 1];
            if (next) next.focus();
            else regForm.submit();
        }
    });
});
</script>

</body>
</html>