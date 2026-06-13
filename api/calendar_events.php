<?php
// Calendar Events API - Optimized for FullCalendar
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';

try {
    $stmt = $pdo->prepare(
        "SELECT id, title, description, location, start_date, end_date, capacity, status, 
                image_path, image_url, image1, image2, image3, image4 
         FROM events 
         WHERE archived = 0 AND status != 'cancelled'
         ORDER BY start_date ASC"
    );
    $stmt->execute();
    $events = $stmt->fetchAll();
    
    // Format events for FullCalendar with consistent styling
    $calendarEvents = [];
    foreach($events as $event) {
        // Determine event color based on status
        $eventColor = '#3B82F6'; // Default blue for upcoming
        if ($event['status'] === 'ongoing') {
            $eventColor = '#10B981'; // Green for ongoing
        } elseif ($event['status'] === 'completed') {
            $eventColor = '#64748B'; // Gray for completed
        }
        
        // Collect all available images
        $images = [];
        if (!empty($event['image_path'])) {
            $images[] = ['type' => 'path', 'value' => $event['image_path']];
        }
        if (!empty($event['image_url'])) {
            $images[] = ['type' => 'url', 'value' => $event['image_url']];
        }
        if (!empty($event['image1'])) {
            $images[] = ['type' => 'path', 'value' => $event['image1']];
        }
        if (!empty($event['image2'])) {
            $images[] = ['type' => 'path', 'value' => $event['image2']];
        }
        if (!empty($event['image3'])) {
            $images[] = ['type' => 'path', 'value' => $event['image3']];
        }
        if (!empty($event['image4'])) {
            $images[] = ['type' => 'path', 'value' => $event['image4']];
        }
        
        $calendarEvents[] = [
            'id' => $event['id'],
            'title' => $event['title'],
            'start' => $event['start_date'],
            'end' => $event['end_date'],
            'backgroundColor' => $eventColor,
            'borderColor' => $eventColor,
            'textColor' => '#FFFFFF',
            'description' => $event['description'] ?? '',
            'location' => $event['location'] ?? '',
            'capacity' => $event['capacity'] ?? 0,
            'status' => $event['status'] ?? 'upcoming',
            'images' => $images,
            'image_count' => count($images)
        ];
    }
    
    echo json_encode($calendarEvents);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Database error',
        'message' => $e->getMessage()
    ]);
}
?>
