<?php
// api/send_message.php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized session']);
    exit;
}

require_once '../config/db_connect.php';

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

// Read the incoming JSON data from the JavaScript request
$inputData = json_decode(file_get_contents('php://input'), true);

$channel_id   = isset($inputData['channel_id']) ? intval($inputData['channel_id']) : 0;
$message_text = isset($inputData['message_text']) ? trim($inputData['message_text']) : '';
$user_id      = $_SESSION['user_id'];

// Data Validation
if ($channel_id === 0 || $message_text === '') {
    echo json_encode(['success' => false, 'error' => 'Message text or channel target missing']);
    exit;
}

try {
    // Perfect column alignment: id (AI), channel_id, user_id, message_text, sent_at (defaults to current time)
    $query = "INSERT INTO messages (channel_id, user_id, message_text) 
              VALUES (:channel_id, :user_id, :message_text)";
              
    $stmt = $pdo->prepare($query);
    $result = $stmt->execute([
        'channel_id'   => $channel_id,
        'user_id'      => $user_id,
        'message_text' => $message_text
    ]);

    if ($result) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to save record']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}