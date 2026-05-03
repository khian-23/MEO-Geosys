<?php
require 'db.php';

echo "Checking for application_documents table...\n";
$result = $conn->query("SHOW TABLES LIKE 'application_documents'");
if ($result->num_rows > 0) {
    echo "EXISTS - dropping...\n";
    $conn->query("DROP TABLE application_documents");
    echo "Dropped.\n";
} else {
    echo "Not found - already removed.\n";
}

echo "\nAll tables in database:\n";
$tables = $conn->query("SHOW TABLES");
while ($row = $tables->fetch_row()) {
    echo " - " . $row[0] . "\n";
}

$conn->close();
?>
