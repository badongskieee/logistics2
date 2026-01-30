<?php
require_once '../../config/db_connect.php';
$sql = "SHOW COLUMNS FROM trips";
$result = $conn->query($sql);
if ($result) {
    while($row = $result->fetch_assoc()) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
}
?>
