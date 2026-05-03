<?php
include 'db.php';

// Check if brgy column exists
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'brgy'");
if ($result->num_rows > 0) {
    echo "brgy column exists<br>";
    while ($row = $result->fetch_assoc()) {
        print_r($row);
        echo "<br>";
    }
} else {
    echo "brgy column does not exist<br>";
}

// Check if address column exists
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'address'");
if ($result->num_rows > 0) {
    echo "address column exists<br>";
    while ($row = $result->fetch_assoc()) {
        psrint_r($row);
        echo "<br>";
    }
} else {
    echo "address column does not exist<br>";
}

// Show all columns for reference
$result = $conn->query("SHOW COLUMNS FROM users");
echo "<h3>All columns:</h3><pre>";
while ($row = $result->fetch_assoc()) {
    print_r($row);
}
echo "</pre>";
?>