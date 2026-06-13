<?php
// Export Chart Data as CSV
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

$chartType = $_GET['chart'] ?? '';

if (empty($chartType)) {
    die('Invalid chart type');
}

// Set CSV headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $chartType . '_' . date('Y-m-d_His') . '.csv"');

$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

try {
    switch ($chartType) {
        case 'in_kind_donations':
            // In-Kind Donations by Category
            fputcsv($output, ['Category', 'Quantity Donated']);
            
            $stmt = $pdo->query(
                "SELECT category, SUM(quantity) as total
                 FROM donations 
                 WHERE donation_type = 'in-kind' AND archived = 0 AND category IS NOT NULL
                 GROUP BY category
                 ORDER BY total DESC"
            );
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, [$row['category'], $row['total']]);
            }
            break;
            
        case 'resource_needs':
            // Resource Needs by Category
            fputcsv($output, ['Category', 'Items Still Needed']);
            
            $stmt = $pdo->query(
                "SELECT category, SUM(target_qty - current_qty) as needed
                 FROM resource_needs 
                 WHERE archived = 0 AND status = 'active' AND (target_qty - current_qty) > 0
                 GROUP BY category
                 ORDER BY needed DESC"
            );
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, [$row['category'], $row['needed']]);
            }
            break;
            
        case 'donation_types':
            // Donation Type Distribution
            fputcsv($output, ['Donation Type', 'Count']);
            
            $stmt = $pdo->query(
                "SELECT 
                    SUM(CASE WHEN donation_type = 'in-kind' AND user_id IS NOT NULL THEN 1 ELSE 0 END) as in_kind,
                    SUM(CASE WHEN donation_type = 'resource' THEN 1 ELSE 0 END) as resource,
                    SUM(CASE WHEN donation_type = 'financial' AND user_id IS NOT NULL THEN 1 ELSE 0 END) as financial,
                    SUM(CASE WHEN user_id IS NULL THEN 1 ELSE 0 END) as anonymous
                 FROM donations
                 WHERE archived = 0"
            );
            
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            fputcsv($output, ['In-Kind', $data['in_kind']]);
            fputcsv($output, ['Resource Needs', $data['resource']]);
            fputcsv($output, ['Financial', $data['financial']]);
            fputcsv($output, ['Anonymous', $data['anonymous']]);
            break;
            
        case 'volunteers_by_event':
            // Volunteer Count by Event
            fputcsv($output, ['Event Title', 'Volunteer Count']);
            
            $stmt = $pdo->query(
                "SELECT e.title, 
                        SUM(CASE 
                            WHEN v.volunteer_type = 'organization' THEN COALESCE(v.num_members, 1)
                            ELSE 1
                        END) as count
                 FROM events e
                 LEFT JOIN volunteers v ON e.id = v.event_id AND v.status = 'approved'
                 WHERE e.archived = 0 AND e.status != 'cancelled'
                 GROUP BY e.id, e.title
                 HAVING count > 0
                 ORDER BY count DESC"
            );
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, [$row['title'], $row['count']]);
            }
            break;
            
        default:
            fputcsv($output, ['Error', 'Invalid chart type']);
            break;
    }
    
} catch (PDOException $e) {
    error_log("Export error: " . $e->getMessage());
    fputcsv($output, ['Error', 'Failed to export data']);
}

fclose($output);
exit();
?>
