<?php
// api/fetch_messages.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

require_once '../config/db_connect.php';

// Grab the active channel from the request URL parameters
$channel_id = isset($_GET['channel_id']) ? intval($_GET['channel_id']) : 0;

if ($channel_id === 0) {
    echo json_encode([]);
    exit;
}

try {
    // Updated m.created_at to m.sent_at to perfectly match your database structure
    $query = "SELECT m.id, m.channel_id, m.user_id, m.message_text, m.sent_at, 
                     u.first_name, u.last_name, u.role 
              FROM messages m 
              JOIN users u ON m.user_id = u.id 
              WHERE m.channel_id = :channel_id 
              ORDER BY m.sent_at ASC";
              
    $stmt = $pdo->prepare($query);
    $stmt->execute(['channel_id' => $channel_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($messages);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}