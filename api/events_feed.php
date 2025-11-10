<?php
// Events Feed API
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';

try {
    $stmt = $pdo->prepare(
        "SELECT id, title, description, location, start_date, end_date, capacity, status, image_path, image_url 
         FROM events 
         WHERE archived = 0 
         ORDER BY start_date DESC"
    );
    $stmt->execute();
    $events = $stmt->fetchAll();
    
    // Format events for FullCalendar
    $calendarEvents = [];
    foreach($events as $event) {
        $calendarEvents[] = [
            'id' => $event['id'],
            'title' => $event['title'],
            'start' => $event['start_date'],
            'end' => $event['end_date'],
            'extendedProps' => [
                'description' => $event['description'],
                'location' => $event['location'],
                'capacity' => $event['capacity'],
                'status' => $event['status'],
                'image_path' => $event['image_path'],
                'image_url' => $event['image_url']
            ],
            'url' => SITE_URL . '/user/volunteer.php?event_id=' . $event['id']
        ];
    }
    
    echo json_encode($calendarEvents);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error', 'message' => $e->getMessage()]);
}
?>
