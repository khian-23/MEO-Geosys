<?php
include 'db.php';

$result = $conn->query("SELECT id, first_name, last_name, address FROM users LIMIT 5");
echo "<h2>Users in database:</h2>";
if ($result->num_rows > 0) {
    echo "<table border='1'><tr><th>ID</th><th>First Name</th><th>Last Name</th><th>Address</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id'] ?? 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars($row['first_name'] ?? 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars($row['last_name'] ?? 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars($row['address'] ?? 'NULL/Empty') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No users found in database.";
}
?>