<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Allow other systems to access
require_once '../config/db_connect.php';

// API to allow other Department Systems to fetch their reservations
// Usage: /api/reservations.php?dept=CORE 1

$dept = isset($_GET['dept']) ? $_GET['dept'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

$sql = "SELECT r.reservation_code, r.client_name, r.department, r.reservation_date, r.purpose, r.status, 
               r.destination_address, r.load_capacity_needed,
               v.plate_no, v.type as vehicle_type, v.model as vehicle_model 
        FROM reservations r 
        LEFT JOIN vehicles v ON r.vehicle_id = v.id
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($dept)) {
    $sql .= " AND r.department = ?";
    $params[] = $dept;
    $types .= "s";
}

if (!empty($status)) {
    $sql .= " AND r.status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY r.reservation_date DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

if ($stmt->execute()) {
    $result = $stmt->get_result();
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode([
        'success' => true,
        'source' => 'VRDS System',
        'query_dept' => $dept,
        'count' => count($data),
        'data' => $data,
        'timestamp' => date('c')
    ], JSON_PRETTY_PRINT);
} else {
    echo json_encode([
        'success' => false,
        'error' => $conn->error
    ]);
}
?>