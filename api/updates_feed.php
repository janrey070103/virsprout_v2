<?php
// Updates Feed API
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';

try {
    $stmt = $pdo->prepare("SELECT * FROM charity_updates WHERE archived = 0 ORDER BY created_at DESC LIMIT 50");
    $stmt->execute();
    $updates = $stmt->fetchAll();

    echo json_encode(['success' => true, 'data' => $updates]);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
?>
