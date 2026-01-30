<?php
// save_face.php
header('Content-Type: application/json');

// 1. SESSION HANDLING
session_start();

// NOTE: Ensure the user is logged in. 
// If you are testing this without a login system active, uncomment the line below to hardcode a user ID:
// $_SESSION['user_id'] = 1; 

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in. Please log in first.']);
    exit;
}

$user_id = $_SESSION['user_id'];

// 2. DATABASE CONNECTION
// TODO: Replace this block with your actual db connection include
// example: require_once '../config/db.php';
$host = 'localhost';
$db   = 'logistics_db'; // <--- CHANGE THIS to your database name if different
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// 3. RECEIVE & PROCESS DATA
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['face_descriptor']) || !is_array($input['face_descriptor'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid face descriptor data received.']);
    exit;
}

$face_descriptor = $input['face_descriptor'];

// Basic validation: face-api.js default descriptor size is 128
if (count($face_descriptor) !== 128) {
     echo json_encode(['success' => false, 'message' => 'Invalid descriptor length. Expected 128 values.']);
     exit;
}

// 4. UPDATE DATABASE
try {
    // Convert array to JSON string for storage
    $json_descriptor = json_encode($face_descriptor);

    $stmt = $pdo->prepare("UPDATE users SET face_descriptor = ? WHERE id = ?");
    $result = $stmt->execute([$json_descriptor, $user_id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Face registered successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update database.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]);
}
?>
