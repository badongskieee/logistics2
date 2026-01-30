<?php
// auth/save_face.php
header('Content-Type: application/json');
session_start();

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit;
}

require_once '../config/db_connect.php';

$user_id = $_SESSION['user_id'];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['face_descriptor']) || !is_array($input['face_descriptor'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data.']);
    exit;
}

$face_descriptor = $input['face_descriptor'];

if (count($face_descriptor) !== 128) {
     echo json_encode(['success' => false, 'message' => 'Invalid descriptor length.']);
     exit;
}

$json_descriptor = json_encode($face_descriptor);

// Update using MySQLi
$sql = "UPDATE users SET face_descriptor = ? WHERE id = ?";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("si", $json_descriptor, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Face registered successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database update failed: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
}

$conn->close();
?>
