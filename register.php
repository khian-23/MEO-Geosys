<?php
include 'db.php';

session_start(); // start session to store error messages

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Build address from form fields (barangay + municipality + province)
    $barangay = mysqli_real_escape_string($conn, $_POST['barangay'] ?? '');
    $municipality = mysqli_real_escape_string($conn, $_POST['municipality'] ?? 'Pontevedra');
    $province = mysqli_real_escape_string($conn, $_POST['province'] ?? 'Negros Occidental');
    $address_parts = array_filter([$barangay, $municipality, $province]);
    $full_address = implode(', ', $address_parts);
    
    // Extract and escape other fields
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $middle_name = mysqli_real_escape_string($conn, $_POST['middle_name']);
    $last_name = mysqli_real_escape_string($conn, $_POST['last_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $confirm_password = mysqli_real_escape_string($conn, $_POST['confirm_password']);

    // Validate barangay
    if (empty($barangay)) {
        $_SESSION['error'] = "Please select a barangay.";
        header("Location: index.php#registerForm");
        exit();
    }

    // Confirm password
    if($password !== $confirm_password){
        $_SESSION['error'] = "Passwords do not match!";
        header("Location: index.php#registerForm");
        exit();
    }

    // Phone format check
    if(!preg_match("/^\+63\d{10}$/", $phone)){
        $_SESSION['error'] = "Phone number must be in +63XXXXXXXXXX format.";
        header("Location: index.php#registerForm");
        exit();
    }

    // Duplicate email check
    $email_check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
    if(mysqli_num_rows($email_check) > 0){
        $_SESSION['error'] = "Email already exists! Please use a different email.";
        header("Location: index.php#registerForm");
        exit();
    }

    // Duplicate phone check
    $phone_check = mysqli_query($conn, "SELECT id FROM users WHERE phone='$phone'");
    if(mysqli_num_rows($phone_check) > 0){
        $_SESSION['error'] = "Phone number already exists! Please use a different phone number.";
        header("Location: index.php#registerForm");
        exit();
    }

    // Hash the password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Insert into database - include barangay and full address
    $insert = mysqli_query($conn, "INSERT INTO users (first_name, middle_name, last_name, email, phone, address, barangay, password) 
                                   VALUES ('$first_name','$middle_name','$last_name','$email','$phone','$full_address','$barangay','$password_hash')");

    if($insert){
        $_SESSION['success'] = "Registration successful! Please login.";
        header("Location: index.php#loginForm");
        exit();
    } else {
        $_SESSION['error'] = "Error: ".mysqli_error($conn);
        header("Location: index.php#registerForm");
        exit();
    }
}
?>
