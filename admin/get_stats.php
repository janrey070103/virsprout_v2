<?php
// Admin Dashboard Statistics API
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

header('Content-Type: application/json');

try {
    // 1. In-Kind Donations by Category (ALL categories)
    $stmt = $pdo->query(
        "SELECT category, SUM(quantity) as total
         FROM donations 
         WHERE donation_type = 'in-kind' AND archived = 0 AND category IS NOT NULL
         GROUP BY category"
    );
    $inKindData = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // 2. Resource Needs by Category (using same categories as in-kind)
    $stmt = $pdo->query(
        "SELECT category, SUM(target_qty - current_qty) as needed
         FROM resource_needs 
         WHERE archived = 0 AND status = 'active' AND category IS NOT NULL AND (target_qty - current_qty) > 0
         GROUP BY category"
    );
    $resourceNeedsData = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // 3. Volunteer Count by Event (count actual people including org members)
    $stmt = $pdo->query(
        "SELECT e.title, 
                COALESCE(SUM(CASE 
                    WHEN v.id IS NOT NULL AND v.volunteer_type = 'organization' THEN COALESCE(v.num_members, 1)
                    WHEN v.id IS NOT NULL AND v.volunteer_type = 'individual' THEN 1
                    ELSE 0
                END), 0) as volunteer_count
         FROM events e
         LEFT JOIN volunteers v ON e.id = v.event_id AND v.status = 'approved'
         WHERE e.archived = 0 AND e.status != 'cancelled'
         GROUP BY e.id, e.title
         ORDER BY volunteer_count DESC
         LIMIT 10"
    );
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert to key-pair array and ensure we only include events with volunteers
    $volunteersByEvent = [];
    foreach ($result as $row) {
        if ($row['volunteer_count'] > 0) {
            $volunteersByEvent[$row['title']] = (int)$row['volunteer_count'];
        }
    }
    
    // 4. Event Status Overview
    $stmt = $pdo->query(
        "SELECT 
            SUM(CASE WHEN status = 'upcoming' THEN 1 ELSE 0 END) as upcoming,
            SUM(CASE WHEN status = 'ongoing' THEN 1 ELSE 0 END) as ongoing,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
         FROM events
         WHERE archived = 0"
    );
    $eventStatus = $stmt->fetch();
    
    // 5. Donation Type Distribution
    $stmt = $pdo->query(
        "SELECT 
            SUM(CASE WHEN donation_type = 'in-kind' AND user_id IS NOT NULL THEN 1 ELSE 0 END) as in_kind,
            SUM(CASE WHEN donation_type = 'resource' THEN 1 ELSE 0 END) as resource,
            SUM(CASE WHEN donation_type = 'financial' AND user_id IS NOT NULL THEN 1 ELSE 0 END) as financial,
            SUM(CASE WHEN user_id IS NULL THEN 1 ELSE 0 END) as anonymous
         FROM donations
         WHERE archived = 0"
    );
    $donationTypes = $stmt->fetch();
    
    // Return data
    echo json_encode([
        'success' => true,
        'inKind' => $inKindData,
        'resourceNeeds' => $resourceNeedsData,
        'volunteersByEvent' => $volunteersByEvent,
        'eventStatus' => [
            'upcoming' => (int)$eventStatus['upcoming'],
            'ongoing' => (int)$eventStatus['ongoing'],
            'completed' => (int)$eventStatus['completed'],
            'cancelled' => (int)$eventStatus['cancelled']
        ],
        'donationTypes' => [
            'in_kind' => (int)$donationTypes['in_kind'],
            'resource' => (int)$donationTypes['resource'],
            'financial' => (int)$donationTypes['financial'],
            'anonymous' => (int)$donationTypes['anonymous']
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Stats API error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch statistics',
        'inKind' => [],
        'resourceNeeds' => [],
        'volunteersByEvent' => [],
        'eventStatus' => ['upcoming' => 0, 'ongoing' => 0, 'completed' => 0, 'cancelled' => 0],
        'donationTypes' => ['in_kind' => 0, 'resource' => 0, 'financial' => 0, 'anonymous' => 0]
    ]);
}
?>
