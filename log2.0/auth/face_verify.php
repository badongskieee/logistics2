<?php
session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

// Check if user is authenticated for the second step
if (!isset($_SESSION['verification_user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated. Please log in again.']);
    exit;
}

$user_id = $_SESSION['verification_user_id'];

// NOTE: In a production environment, you should send the face descriptor here 
// and perform the server-side comparison using a PHP library or Python bridge
// to ensure the request is legitimate.
// For this implementation, we trust the client-side matching as requested.

// Fetch user details
$sql = "SELECT id, username, role FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($user = $result->fetch_assoc()) {
    // Clear all verification session data
    unset($_SESSION['verification_user_id']);
    unset($_SESSION['verification_role']);
    unset($_SESSION['totp_code']);
    unset($_SESSION['totp_code_time']);
    unset($_SESSION['totp_code_slot']);
    
    session_regenerate_id(true);
    
    // Set full login session
    $_SESSION["loggedin"] = true;
    $_SESSION["id"] = $user['id'];
    $_SESSION["user_id"] = $user['id'];
    $_SESSION["username"] = $user['username'];
    $_SESSION["role"] = $user['role'];
    
    echo json_encode(['status' => 'success', 'role' => $user['role']]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'User not found.']);
}

$stmt->close();
$conn->close();
?>
