<?php
/**
 * Manage Users
 * Admin interface for user management
 * With logout modal identical to admin_settings.php
 */

require_once 'includes/helpers.php';

session_start();

if (!isset($_SESSION['user_id']) || strtolower(trim($_SESSION['role'])) !== 'admin') {
    header("Location: index.php");
    exit();
}

$db = getDbConnection();

// Handle role update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id']) && isset($_POST['role'])) {
    $userId = (int)$_POST['user_id'];
    $newRole = sanitizeInput($_POST['role']);
    
    if (in_array($newRole, ['admin', 'user'])) {
        $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->bind_param("si", $newRole, $userId);
        if ($stmt->execute()) {
            setFlashMessage('success', 'User role updated successfully.');
        } else {
            setFlashMessage('error', 'Failed to update user role.');
        }
    } else {
        setFlashMessage('error', 'Invalid role selected.');
    }
    redirect('manage_user.php');
}

// Fetch users
$users = $db->query("SELECT id, first_name, last_name, email, role, created_at FROM users ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$flashMessage = getFlashMessage();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — Manage Users</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Outfit:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --forest:       #1a5c2e;
            --forest-deep:  #0f3d1e;
            --forest-mid:   #1e6e35;
            --forest-light: #2a8a44;
            --forest-pale:  rgba(26,92,46,0.12);
            --gold:         #d4a017;
            --gold-bright:  #f0bc1e;
            --gold-pale:    rgba(212,160,23,0.15);
            --crimson:      #9b1c1c;
            --crimson-mid:  #b91c1c;
            --ivory:        #faf6ee;
            --ivory-warm:   #f5efe0;
            --ink:          #1a1208;
            --ink-soft:     #2d2010;
            --muted:        rgba(26,18,8,0.5);
            --border:       rgba(26,92,46,0.18);
            --border-gold:  rgba(212,160,23,0.3);
            --card-bg:      rgba(255,255,255,0.6);
            --card-hover:   rgba(255,255,255,0.75);
            --font-display: 'Cormorant Garamond', serif;
            --font-body:    'Outfit', sans-serif;
            --font-mono:    'JetBrains Mono', monospace;
            --radius-sm:    6px;
            --radius-md:    10px;
            --radius-lg:    16px;
            --radius-xl:    22px;
        }

        body {
            font-family: var(--font-body);
            background: var(--ivory);
            color: var(--ink);
            overflow-x: hidden;
            position: relative;
            min-height: 100vh;
        }

        .bg-layer {
            position: fixed; inset: 0; z-index: 0;
            background:
                radial-gradient(ellipse 80% 70% at 15% 50%, rgba(26,92,46,0.08) 0%, transparent 60%),
                radial-gradient(ellipse 50% 50% at 85% 15%, rgba(212,160,23,0.07) 0%, transparent 55%),
                linear-gradient(160deg, #faf6ee 0%, #f2ead5 40%, #eee4ca 100%);
        }
        .bg-texture {
            position: fixed; inset: 0; z-index: 0; opacity: 0.03;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 512 512' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
            background-size: 256px 256px;
        }
        .bg-lines {
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background-image: repeating-linear-gradient(0deg, transparent, transparent 79px, rgba(26,92,46,0.04) 79px, rgba(26,92,46,0.04) 80px);
        }

        .app-wrapper {
            position: relative;
            z-index: 2;
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px 28px;
        }

        /* Top bar with logout button */
        .top-manage-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 28px;
            background: rgba(250,246,238,0.7);
            backdrop-filter: blur(8px);
            padding: 12px 20px;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-gold);
        }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--forest-deep);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            transition: 0.2s;
            background: rgba(255,255,255,0.5);
            padding: 6px 14px;
            border-radius: 40px;
            border: 1px solid var(--border);
        }
        .back-link i { font-size: 12px; }
        .back-link:hover {
            background: var(--forest-pale);
            border-color: var(--forest);
        }
        .logout-btn {
            background: linear-gradient(135deg, var(--crimson), var(--crimson-mid));
            border: none;
            padding: 8px 20px;
            border-radius: var(--radius-md);
            color: white;
            font-weight: 500;
            cursor: pointer;
            transition: 0.2s;
            font-size: 12px;
            font-family: var(--font-body);
            letter-spacing: 0.04em;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .logout-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(155,28,28,0.3);
        }

        /* Card style */
        .card {
            background: var(--card-bg);
            backdrop-filter: blur(8px);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            padding: 28px;
            transition: all 0.25s;
            box-shadow: 0 8px 20px rgba(0,0,0,0.02);
        }
        .card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
        }
        .card h2 {
            font-family: var(--font-display);
            font-size: 26px;
            font-weight: 700;
            color: var(--forest-deep);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-left: 4px solid var(--gold);
            padding-left: 18px;
        }
        .card h2 i {
            color: var(--gold);
            font-size: 24px;
        }

        /* Alert messages */
        .alert {
            padding: 12px 18px;
            border-radius: var(--radius-md);
            margin-bottom: 24px;
            font-size: 12px;
            font-family: var(--font-mono);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success {
            background: rgba(26,92,46,0.12);
            border: 1px solid rgba(26,92,46,0.3);
            color: var(--forest-deep);
        }
        .alert-error {
            background: rgba(155,28,28,0.12);
            border: 1px solid rgba(155,28,28,0.3);
            color: var(--crimson);
        }

        /* Table styling */
        .user-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .user-table th {
            text-align: left;
            padding: 14px 10px;
            background: rgba(26,92,46,0.08);
            font-weight: 600;
            color: var(--forest-deep);
            border-bottom: 2px solid var(--border-gold);
            font-family: var(--font-mono);
            letter-spacing: 0.05em;
        }
        .user-table td {
            padding: 12px 10px;
            border-bottom: 1px solid var(--border);
            color: var(--ink-soft);
        }
        .user-table tr:hover td {
            background: rgba(212,160,23,0.05);
        }
        select {
            padding: 6px 10px;
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            background: rgba(255,255,255,0.7);
            font-family: var(--font-body);
            font-size: 12px;
            cursor: pointer;
        }
        select:focus {
            outline: none;
            border-color: var(--forest);
        }
        .btn-danger {
            background: transparent;
            border: 1px solid var(--crimson);
            color: var(--crimson);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
            cursor: not-allowed;
            text-decoration: none;
            transition: 0.2s;
        }
        .btn-danger i { font-size: 10px; }
        .btn-danger:hover {
            background: rgba(155,28,28,0.1);
        }

        /* MODAL - EXACTLY AS IN admin_settings.php */
        .modal {
            display: none;
            position: fixed; top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(26,18,8,0.6);
            backdrop-filter: blur(8px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: var(--ivory);
            border: 2px solid var(--border-gold);
            border-radius: var(--radius-xl);
            max-width: 380px; width: 90%;
            padding: 28px;
            text-align: center;
            backdrop-filter: blur(16px);
            animation: slideDown 0.2s ease;
            box-shadow: 0 20px 60px rgba(26,92,46,0.2);
        }
        @keyframes slideDown {
            from { transform: translateY(-30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-content i {
            font-size: 42px;
            color: var(--crimson);
            margin-bottom: 14px;
        }
        .modal-content h3 {
            font-family: var(--font-display);
            font-size: 22px;
            margin-bottom: 10px;
            color: var(--forest-deep);
            font-weight: 700;
        }
        .modal-content p {
            color: var(--muted);
            margin-bottom: 22px;
            font-size: 13px;
            line-height: 1.6;
        }
        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        .modal-btn {
            padding: 8px 22px;
            border-radius: var(--radius-md);
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: 0.2s;
            font-family: var(--font-body);
            font-size: 12px;
        }
        .modal-btn-confirm {
            background: linear-gradient(135deg, var(--crimson), var(--crimson-mid));
            color: white;
        }
        .modal-btn-confirm:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(155,28,28,0.3);
        }
        .modal-btn-cancel {
            background: var(--card-bg);
            border: 1px solid var(--border);
            color: var(--forest-deep);
        }
        .modal-btn-cancel:hover {
            background: var(--forest-pale);
        }

        @media (max-width: 700px) {
            .app-wrapper { padding: 16px; }
            .card { padding: 20px; }
            .user-table th, .user-table td { padding: 8px 6px; }
            .top-manage-bar { flex-direction: column; align-items: stretch; }
        }
    </style>
</head>
<body>
<div class="bg-layer"></div>
<div class="bg-texture"></div>
<div class="bg-lines"></div>

<div class="app-wrapper">
    <!-- Top bar with back link and logout button -->
    <div class="top-manage-bar">
        <a href="dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <button class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</button>
    </div>

    <!-- Flash messages -->
    <?php if ($flashMessage && isset($flashMessage['type'])): ?>
        <div class="alert alert-<?= $flashMessage['type'] === 'success' ? 'success' : 'error' ?>">
            <i class="fas <?= $flashMessage['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
            <?= htmlspecialchars($flashMessage['message']) ?>
        </div>
    <?php endif; ?>

    <!-- Manage Users Card -->
    <div class="card">
        <h2><i class="fas fa-users-cog"></i> Manage Users</h2>
        <table class="user-table">
            <thead>
                <tr>
                    <th>ID</th><th>Full Name</th><th>Email</th><th>Role</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr>
                    <td>#<?= (int)$user['id'] ?></td>
                    <td><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                            <select name="role" onchange="this.form.submit()">
                                <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                        </form>
                    </td>
                    <td>
                        <span class="btn-danger" style="pointer-events: none;"><i class="fas fa-trash-alt"></i> Delete</span>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($users)): ?>
                <tr><td colspan="5" style="text-align:center; padding:32px;">No users found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- LOGOUT MODAL - EXACTLY AS IN admin_settings.php -->
<div class="modal" id="logoutModal">
    <div class="modal-content">
        <i class="fas fa-sign-out-alt"></i>
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to log out of your account?</p>
        <div class="modal-buttons">
            <button class="modal-btn modal-btn-confirm" id="confirmLogout">Yes, Logout</button>
            <button class="modal-btn modal-btn-cancel" id="cancelLogout">Cancel</button>
        </div>
    </div>
</div>

<script>
    // Logout modal logic (identical to admin_settings.php)
    const logoutBtn = document.getElementById('logoutBtn');
    const logoutModal = document.getElementById('logoutModal');
    const confirmLogout = document.getElementById('confirmLogout');
    const cancelLogout = document.getElementById('cancelLogout');

    if (logoutBtn) {
        logoutBtn.addEventListener('click', () => {
            logoutModal.style.display = 'flex';
        });
    }

    if (confirmLogout) {
        confirmLogout.addEventListener('click', () => {
            window.location.href = 'logout.php';
        });
    }

    if (cancelLogout) {
        cancelLogout.addEventListener('click', () => {
            logoutModal.style.display = 'none';
        });
    }

    // Close modal if clicked outside
    window.addEventListener('click', (e) => {
        if (e.target === logoutModal) logoutModal.style.display = 'none';
    });
</script>
</body>
</html>