<?php
// auth/get_face_descriptor.php
session_start();
header('Content-Type: application/json');

// Check for temporary login session (set during login before OTP)
// Note: In login.php, you set $_SESSION['verification_user_id']. Let's use that.
if (!isset($_SESSION['verification_user_id'])) {
    echo json_encode(['success' => false, 'message' => 'No login attempt found.']);
    exit;
}

require_once '../config/db_connect.php';

$user_id = $_SESSION['verification_user_id'];

$sql = "SELECT face_descriptor FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($face_descriptor_json);
    
    if ($stmt->fetch()) {
        if ($face_descriptor_json) {
            echo json_encode([
                'success' => true, 
                'descriptor' => json_decode($face_descriptor_json)
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No face registered for this user.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}

$conn->close();
?>
