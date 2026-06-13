2<?php
// Export CSV Report - Professional Export Functionality
require_once '../includes/config.php';
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id'])) {
    die('Unauthorized');
}

$reportType = $_GET['type'] ?? 'donations';
$filename = SITE_NAME . '_' . $reportType . '_report_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// Add BOM for Excel UTF-8 compatibility
fputs($output, "\xEF\xBB\xBF");

switch ($reportType) {
    case 'donations':
        // Header row
        fputcsv($output, ['DONATIONS REPORT - ' . SITE_NAME]);
        fputcsv($output, ['Generated: ' . date('F d, Y g:i A')]);
        fputcsv($output, []); // Empty row
        
        // Column headers
        fputcsv($output, [
            'ID', 'Date', 'Donor Name', 'Email', 'Type', 'Category', 
            'Item Name', 'Quantity', 'Unit', 'Amount', 'Status'
        ]);
        
        // Fetch data
        $stmt = $pdo->prepare("
            SELECT 
                d.id,
                DATE_FORMAT(d.created_at, '%Y-%m-%d %H:%i') as date,
                COALESCE(u.name, 'Anonymous') as donor_name,
                COALESCE(u.email, '-') as email,
                d.donation_type,
                COALESCE(d.category, '-') as category,
                COALESCE(d.item_name, '-') as item_name,
                COALESCE(d.quantity, '-') as quantity,
                COALESCE(d.unit_of_measurement, '-') as unit,
                COALESCE(d.amount, 0) as amount,
                d.status
            FROM donations d
            LEFT JOIN users u ON d.user_id = u.id
            WHERE d.archived = 0
            ORDER BY d.created_at DESC
        ");
        $stmt->execute();
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
        break;
        
    case 'volunteers':
        // Header row
        fputcsv($output, ['VOLUNTEERS REPORT - ' . SITE_NAME]);
        fputcsv($output, ['Generated: ' . date('F d, Y g:i A')]);
        fputcsv($output, []); // Empty row
        
        // Column headers
        fputcsv($output, [
            'ID', 'Date', 'Type', 'Full Name', 'Email', 'Phone',
            'Organization', 'Org Type', 'Members', 'Status'
        ]);
        
        // Fetch data
        $stmt = $pdo->prepare("
            SELECT 
                v.id,
                DATE_FORMAT(v.created_at, '%Y-%m-%d %H:%i') as date,
                v.volunteer_type,
                COALESCE(v.full_name, u.name, '-') as full_name,
                COALESCE(v.email, u.email, '-') as email,
                COALESCE(v.phone, '-') as phone,
                COALESCE(v.organization_name, '-') as organization,
                COALESCE(v.organization_type, '-') as org_type,
                CASE WHEN v.volunteer_type = 'organization' THEN COALESCE(v.num_members, 1) ELSE 1 END as members,
                v.status
            FROM volunteers v
            LEFT JOIN users u ON v.user_id = u.id
            ORDER BY v.created_at DESC
        ");
        $stmt->execute();
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
        break;
        
    case 'events':
        // Header row
        fputcsv($output, ['EVENTS REPORT - ' . SITE_NAME]);
        fputcsv($output, ['Generated: ' . date('F d, Y g:i A')]);
        fputcsv($output, []); // Empty row
        
        // Column headers
        fputcsv($output, [
            'ID', 'Title', 'Start Date', 'End Date', 'Location',
            'Capacity', 'Registered', 'Status'
        ]);
        
        // Fetch data
        $stmt = $pdo->prepare("
            SELECT 
                e.id,
                e.title,
                DATE_FORMAT(e.start_date, '%Y-%m-%d %H:%i') as start_date,
                DATE_FORMAT(e.end_date, '%Y-%m-%d %H:%i') as end_date,
                COALESCE(e.location, '-') as location,
                COALESCE(e.capacity, 0) as capacity,
                (SELECT COUNT(*) FROM volunteers WHERE event_id = e.id AND status = 'approved') as registered,
                e.status
            FROM events e
            WHERE e.archived = 0
            ORDER BY e.start_date DESC
        ");
        $stmt->execute();
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
        break;
        
    case 'users':
        // Header row
        fputcsv($output, ['USERS REPORT - ' . SITE_NAME]);
        fputcsv($output, ['Generated: ' . date('F d, Y g:i A')]);
        fputcsv($output, []); // Empty row
        
        // Column headers
        fputcsv($output, [
            'ID', 'Name', 'First Name', 'Last Name', 'Email', 
            'Province', 'City', 'Verified', 'Joined Date'
        ]);
        
        // Fetch data
        $stmt = $pdo->prepare("
            SELECT 
                id,
                name,
                COALESCE(first_name, '-') as first_name,
                COALESCE(last_name, '-') as last_name,
                email,
                COALESCE(province, '-') as province,
                COALESCE(city, '-') as city,
                CASE WHEN email_verified = 1 THEN 'Yes' ELSE 'No' END as verified,
                DATE_FORMAT(created_at, '%Y-%m-%d') as joined_date
            FROM users
            WHERE archived = 0
            ORDER BY created_at DESC
        ");
        $stmt->execute();
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
        break;
        
    default:
        fputcsv($output, ['Invalid report type']);
}

fclose($output);
exit();
?>
