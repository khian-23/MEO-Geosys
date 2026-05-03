<?php
/**
 * Manage Applications
 * Admin interface for application management
 */

require_once 'includes/helpers.php';

session_start();

if (!isset($_SESSION['user_id']) || strtolower(trim($_SESSION['role'])) !== 'admin') {
    header("Location: index.php");
    exit();
}

$db = getDbConnection();
$applications = $db->query("SELECT a.*, u.first_name, u.last_name, u.email FROM applications a JOIN users u ON a.user_id = u.id ORDER BY a.submitted_at DESC")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $appId = (int)$_POST['app_id'];
    $newStatus = sanitizeInput($_POST['status'] ?? '');
    
    if (in_array($newStatus, ['pending', 'approved', 'rejected'])) {
        $stmt = $db->prepare("UPDATE applications SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $newStatus, $appId);
        $stmt->execute();
        
        if ($newStatus === 'approved') {
            $stmt = $db->prepare("INSERT INTO approved_applications (application_id, user_id, approved_by) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $appId, $_POST['user_id'], $_SESSION['user_id']);
            $stmt->execute();
        } elseif ($newStatus === 'rejected') {
            $stmt = $db->prepare("INSERT INTO rejected_applications (application_id, user_id, rejection_reason) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $appId, $_POST['user_id'], sanitizeInput($_POST['reason'] ?? 'Rejected by admin'));
            $stmt->execute();
        }
        
        setFlashMessage('success', 'Application status updated successfully.');
    }
    redirect('manage_applications.php');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Applications — MEO GeoSys</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #f5f0e6; margin: 0; padding: 0; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .card { background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 20px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: var(--forest); color: white; }
        select { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-success { background: #10b981; color: white; }
        .back-link { display: inline-block; margin-bottom: 20px; color: var(--forest); text-decoration: none; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 500; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-approved { background: #dcfce7; color: #15803d; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <div class="card">
            <h2 style="font-family:var(--font-display); color:var(--forest-deep);">Manage Applications</h2>
            <table>
                <thead><tr><th>ID</th><th>Project</th><th>User</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                    <tr>
                        <td>#<?php echo str_pad($app['id'], 6, '0', STR_PAD_LEFT); ?></td>
                        <td><?php echo htmlspecialchars($app['project_name']); ?></td>
                        <td><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name'] . ' (' . $app['email'] . ')'); ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                <input type="hidden" name="user_id" value="<?php echo $app['user_id']; ?>">
                                <select name="status" onchange="this.form.submit()">
                                    <option value="pending" <?php echo $app['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="approved" <?php echo $app['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo $app['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </form>
                        </td>
                        <td>
                            <a href="view_application.php?id=<?php echo $app['id']; ?>" class="btn btn-success">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
