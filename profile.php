<?php
session_start();
include 'db.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* ===== FETCH USER INFO ===== */
$stmt = $conn->prepare("SELECT first_name, middle_name, last_name, email, phone, address, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

/* ===== FORMAT DATA ===== */
$fullname = $user['first_name'] . ' ' . $user['middle_name'] . ' ' . $user['last_name'];
$joinDate = date("F d, Y", strtotime($user['created_at']));
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Profile</title>

    <style>
        body {
            margin: 0;
            font-family: "Segoe UI", sans-serif;
            background: #eef2f7;
        }

        /* HEADER */
        .header {
            background: linear-gradient(90deg, #0a0f3c, #1a2a6c);
            color: #fff;
            padding: 18px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-title {
            font-size: 20px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            background: linear-gradient(45deg, #000080, #1a1aff);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            cursor: pointer;
            color: #fff;
            font-size: 24px;
            transition: 0.3s;
            margin-bottom: 15px;
        }

        .back-btn:hover {
             background: linear-gradient(45deg, #1a1aff, #0000cc);
            transform: scale(1.1);
        }

        /* CONTENT */
        .container {
            padding: 50px;
            display: flex;
            justify-content: center;
        }

        .profile-card {
            background: #fff;
            padding: 35px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            width: 400px;
            text-align: center;
        }

        /* AVATAR */
        .avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(45deg, #1a2a6c, #0a0f3c);
            color: #fff;
            font-size: 40px;
            line-height: 100px;
            border-radius: 50%;
            margin: 0 auto 20px;
        }

        .name {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .info {
            text-align: left;
            margin-top: 20px;
        }

        .info p {
            margin: 10px 0;
            font-size: 14px;
            color: #444;
        }

        .label {
            font-weight: bold;
            color: #000;
        }

    </style>
</head>

<body>

<!-- HEADER -->
<div class="header">
    <div class="header-title">My Profile</div>
</div>

<!-- CONTENT -->
<div class="container">

    <div class="profile-card">
        <a href="user_home.php" class="back-btn">←</a>

        <div class="avatar">
            👤
        </div>

        <div class="name">
            <?php echo htmlspecialchars($fullname); ?>
        </div>

        <div class="info">
            <p><span class="label">First Name:</span> <?php echo htmlspecialchars($user['first_name']); ?></p>
            <p><span class="label">Middle Name:</span> <?php echo htmlspecialchars($user['middle_name']); ?></p>
            <p><span class="label">Last Name:</span> <?php echo htmlspecialchars($user['last_name']); ?></p>
            <p><span class="label">Email:</span> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><span class="label">Phone:</span> <?php echo htmlspecialchars($user['phone']); ?></p>
            <p><span class="label">Address:</span> <?php echo htmlspecialchars($user['address']); ?></p>
            <p><span class="label">Member Since:</span> <?php echo $joinDate; ?></p>
        </div>

    </div>

</div>

</body>
</html>
