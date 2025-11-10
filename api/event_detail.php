<?php
// Event Detail API
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';

$eventId = $_GET['id'] ?? null;

if (!$eventId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Event ID required']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND archived = 0");
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();

    if ($event) {
        echo json_encode(['success' => true, 'data' => $event]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Event not found']);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
?>
