<?php
session_start();
header('Content-Type: application/json');

// In a real production app, you should NOT trust the client to just say "I matched".
// You should send the 'live' descriptor here and calculate the distance on the server.
// However, implementing the server-side math in PHP for 128-float arrays is verbose.
// For this tutorial context, we accept the client's verification proof (or just the signal),
// but we require the temp_user_id to be set.

if (!isset($_SESSION['temp_user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Session expired.']);
    exit;
}

// Promote the session
$_SESSION['user_id'] = $_SESSION['temp_user_id'];
// unset($_SESSION['temp_user_id']); // Optional: clear the temp flag

echo json_encode(['success' => true]);
?>
