<?php
/**
 * Update User Settings
 * Handle profile and account settings updates
 */

require_once 'includes/helpers.php';

session_start();

if (!isset($_SESSION['user_id'])) {
    redirect('index.php?form=login');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlashMessage('error', 'Invalid request method.');
    redirect('profile.php');
}

$userId = $_SESSION['user_id'];
$db = getDbConnection();

// Update password if provided
if (!empty($_POST['new_password'])) {
    if (strlen($_POST['new_password']) < 8) {
        setFlashMessage('error', 'Password must be at least 8 characters.');
        redirect('profile.php');
    }
    
    if ($_POST['new_password'] !== $_POST['confirm_password']) {
        setFlashMessage('error', 'Passwords do not match.');
        redirect('profile.php');
    }
    
    $hashedPassword = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $hashedPassword, $userId);
    
    if (!$stmt->execute()) {
        setFlashMessage('error', 'Failed to update password.');
        redirect('profile.php');
    }
}

// Update email
if (!empty($_POST['email'])) {
    $email = sanitizeInput($_POST['email']);
    $stmt = $db->prepare("UPDATE users SET email = ? WHERE id = ?");
    $stmt->bind_param("si", $email, $userId);
    $stmt->execute();
}

// Update notification preferences
$notifyEmail = sanitizeInput($_POST['notify_email'] ?? 'yes');
$stmt = $db->prepare("UPDATE users SET notify_email = ? WHERE id = ?");
$stmt->bind_param("si", $notifyEmail, $userId);
$stmt->execute();

setFlashMessage('success', 'Settings updated successfully!');
redirect('profile.php');

?>
