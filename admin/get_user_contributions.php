<?php
// Get User Contributions API
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

header('Content-Type: application/json');

$user_id = intval($_GET['user_id'] ?? 0);

if ($user_id <= 0) {
    echo json_encode(['error' => 'Invalid user ID']);
    exit();
}

try {
    // Fetch donations
    $stmt = $pdo->prepare(
        "SELECT id, donation_type, item_name, category, quantity, unit_of_measurement, status, created_at
         FROM donations
         WHERE user_id = ? AND archived = 0
         ORDER BY created_at DESC"
    );
    $stmt->execute([$user_id]);
    $donations = $stmt->fetchAll();
    
    // Fetch volunteer activities
    $stmt = $pdo->prepare(
        "SELECT v.id, v.event_id, v.status, v.applied_at, e.title as event_title
         FROM volunteers v
         LEFT JOIN events e ON v.event_id = e.id
         WHERE v.user_id = ?
         ORDER BY v.applied_at DESC"
    );
    $stmt->execute([$user_id]);
    $volunteers = $stmt->fetchAll();
    
    echo json_encode([
        'donations' => $donations,
        'volunteers' => $volunteers
    ]);
    
} catch (PDOException $e) {
    error_log("User contributions API error: " . $e->getMessage());
    echo json_encode([
        'error' => 'Failed to fetch contributions',
        'donations' => [],
        'volunteers' => []
    ]);
}
?>
