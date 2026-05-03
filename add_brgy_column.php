<?php
include 'db.php';

// Add brgy column if it doesn't exist
$sql = "ALTER TABLE users ADD COLUMN brgy VARCHAR(255) AFTER address";
if ($conn->query($sql) === TRUE) {
    echo "Column brgy added successfully";
} else {
    // Check if it's a duplicate column error
    if (strpos($conn->error, 'Duplicate column name') !== false) {
        echo "Column brgy already exists";
    } else {
        echo "Error adding column: " . $conn->error;
    }
}

$conn->close();
?>