<?php
// Export CSV Report
require_once '../includes/config.php';
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id'])) {
    die('Unauthorized');
}

$reportType = $_GET['type'] ?? 'donations';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $reportType . '_report_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// Sample CSV export
fputcsv($output, ['ID', 'Date', 'Amount', 'Status']);

$stmt = $pdo->prepare("SELECT * FROM donations ORDER BY created_at DESC");
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, $row);
}

fclose($output);
?>
