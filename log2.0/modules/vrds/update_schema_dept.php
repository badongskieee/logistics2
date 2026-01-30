<?php
require_once '../../config/db_connect.php';

// Add 'department' column to reservations table if it doesn't exist
$check = $conn->query("SHOW COLUMNS FROM reservations LIKE 'department'");
if ($check->num_rows == 0) {
    if ($conn->query("ALTER TABLE reservations ADD COLUMN department VARCHAR(100) AFTER client_name")) {
        echo "Successfully added 'department' column to reservations table.<br>";
    } else {
        echo "Error adding column: " . $conn->error . "<br>";
    }
} else {
    echo "'department' column already exists.<br>";
}
echo "Database update completed.";
?>