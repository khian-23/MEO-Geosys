<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

$email = trim($_POST['login_input'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    $_SESSION['login_error'] = "Please fill in all fields!";
    header("Location: index.php?form=login");
    exit();
}

$sql = "SELECT * FROM users WHERE email = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result && mysqli_num_rows($result) === 1) {

    $user = mysqli_fetch_assoc($result);

    if (!password_verify($password, $user['password'])) {
        $_SESSION['login_error'] = "Incorrect password!";
        header("Location: index.php?form=login");
        exit();
    }

    $role = strtolower(trim($user['role']));

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['name'] = $user['first_name'];
    $_SESSION['role'] = $role;

    // Clear login error on successful login
    unset($_SESSION['login_error']);

    if ($role === 'admin') {
        header("Location: admin_home.php");
    } else {
        header("Location: user_home.php");
    }
    exit();

} else {
    $_SESSION['login_error'] = "Account not found!";
    header("Location: index.php?form=login");
    exit();
}
?>