<?php
require 'db.php';

// Generate truly unique test data
$timestamp = time();
$first_name = "Test";
$middle_name = "";
$last_name = "User";
$email = "test.$timestamp@example.com";
$phone = "+639" . rand(1000000000, 9999999999);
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

if ($conn->query($sql)) {
    echo "✓ SUCCESS! User inserted with ID: " . $conn->insert_id . "\n";
    
    // Verify the inserted data
    $result = $conn->query("SELECT * FROM users WHERE id = " . $conn->insert_id);
    $row = $result->fetch_assoc();
    echo "\nVerification:\n";
    echo " - Name: {$row['first_name']} {$row['last_name']}\n";
    echo " - Address: {$row['address']}\n";
    echo " - Barangay: {$row['barangay']}\n";
    echo " - Street: '{$row['street']}'\n";
    
    // Clean up
    $conn->query("DELETE FROM users WHERE id = " . $conn->insert_id);
    echo "\n✓ Test user cleaned up.\n";
} else {
    echo "✗ ERROR: " . $conn->error . "\n";
}

$conn->close();
?>
