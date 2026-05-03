<?php
require 'db.php';

// Simulate a registration POST request
$first_name = "Test";
$middle_name = "";
$last_name = "User";
$email = "test." . time() . "@example.com";
$phone = "+639123456789";
$barangay = "Barangay I";
$municipality = "Pontevedra";
$province = "Negros Occidental";
$address = "$barangay, $municipality, $province";
$password = "password123";
$password_hash = password_hash($password, PASSWORD_DEFAULT);

echo "Testing registration with:\n";
echo "Name: $first_name $last_name\n";
echo "Email: $email\n";
echo "Phone: $phone\n";
echo "Barangay: $barangay\n";
echo "Full Address: $address\n\n";

$sql = "INSERT INTO users (first_name, middle_name, last_name, email, phone, address, barangay, password) 
        VALUES ('$first_name', '$middle_name', '$last_name', '$email', '$phone', '$address', '$barangay', '$password_hash')";

echo "Running query:\n$sql\n\n";

if ($conn->query($sql)) {
    echo "✓ SUCCESS! User inserted. ID: " . $conn->insert_id . "\n";
} else {
    echo "✗ ERROR: " . $conn->error . "\n";
}

$conn->close();
?>
