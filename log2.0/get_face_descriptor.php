<?php
session_start();
header('Content-Type: application/json');

// MOCK SESSION for testing:
// In reality, this session variable is set after the user passes the Username/Password check
// but before the OTP check. 
if (!isset($_SESSION['temp_user_id'])) {
    // For testing purposes, let's assume user ID 1 is trying to login
    // $_SESSION['temp_user_id'] = 1; 
    
    // If not testing, this is an error
    echo json_encode(['success' => false, 'message' => 'No login attempt in progress.']);
    exit;
}

$user_id = $_SESSION['temp_user_id'];

// Database Connection
$host = 'localhost';
$db   = 'logistics_db';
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
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

// Fetch the descriptor
$stmt = $pdo->prepare("SELECT face_descriptor FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch();

if ($user_data && $user_data['face_descriptor']) {
    // Return raw JSON of the face descriptor
    echo json_encode([
        'success' => true, 
        'descriptor' => json_decode($user_data['face_descriptor']) // Decode double-encoding if stored as string
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'No face data found for this user.']);
}
?>
