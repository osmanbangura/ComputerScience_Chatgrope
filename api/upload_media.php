<?php
// api/upload_media.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized session']);
    exit;
}

require_once '../config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

// Check if a file was actually uploaded
if (!isset($_FILES['chat_file']) || $_FILES['chat_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error occurred']);
    exit;
}

$channel_id = isset($_POST['channel_id']) ? intval($_POST['channel_id']) : 0;
$user_id = $_SESSION['user_id'];

if ($channel_id === 0) {
    echo json_encode(['success' => false, 'error' => 'Target channel missing']);
    exit;
}

$file = $_FILES['chat_file'];
$fileName = $file['name'];
$fileTmpName = $file['tmp_name'];
$fileSize = $file['size'];

// Extract extension securely
$fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

// Define allowed extensions for security
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip'];

if (!in_array($fileExt, $allowedExtensions)) {
    echo json_encode(['success' => false, 'error' => 'File type not allowed. Please upload images, documents, or zip files.']);
    exit;
}

// Limit file size to 10MB (10 * 1024 * 1024 bytes)
if ($fileSize > 10485760) {
    echo json_encode(['success' => false, 'error' => 'File size exceeds the 10MB maximum limit']);
    exit;
}

// Generate a completely unique name to prevent collisions (e.g., 664b3a2e12f4a.jpg)
$uniqueFileName = uniqid('', true) . '.' . $fileExt;
$uploadDirectory = '../uploads/';
$targetFilePath = $uploadDirectory . $uniqueFileName;

if (move_uploaded_file($fileTmpName, $targetFilePath)) {
    try {
        // We will store a special marker tag inside the text field: [FILE:filename|originalname]
        // This keeps your database layout exactly the same without needing to alter columns yet!
        $fileMarkerText = "[FILE:" . $uniqueFileName . "|" . $fileName . "]";

        $query = "INSERT INTO messages (channel_id, user_id, message_text) 
                  VALUES (:channel_id, :user_id, :message_text)";
                  
        $stmt = $pdo->prepare($query);
        $result = $stmt->execute([
            'channel_id'   => $channel_id,
            'user_id'      => $user_id,
            'message_text' => $fileMarkerText
        ]);

        if ($result) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to save file entry to database']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to move uploaded file to destination directory']);
}