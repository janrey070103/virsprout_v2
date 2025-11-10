<?php
// Quick upload configuration check
echo "<h2>PHP Upload Configuration</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Setting</th><th>Value</th><th>Status</th></tr>";

$settings = [
    'file_uploads' => ini_get('file_uploads'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_file_uploads' => ini_get('max_file_uploads'),
    'upload_tmp_dir' => ini_get('upload_tmp_dir') ?: sys_get_temp_dir(),
    'memory_limit' => ini_get('memory_limit')
];

foreach ($settings as $key => $value) {
    $status = '✓';
    if ($key === 'file_uploads' && !$value) {
        $status = '✗ DISABLED';
    }
    echo "<tr><td>$key</td><td>$value</td><td>$status</td></tr>";
}

echo "</table>";

echo "<h2>Upload Directory Check</h2>";
$upload_dir = __DIR__ . '/../uploads/events/';
echo "<p><strong>Path:</strong> $upload_dir</p>";
echo "<p><strong>Exists:</strong> " . (file_exists($upload_dir) ? 'YES ✓' : 'NO ✗') . "</p>";
echo "<p><strong>Writable:</strong> " . (is_writable($upload_dir) ? 'YES ✓' : 'NO ✗') . "</p>";
echo "<p><strong>Permissions:</strong> " . substr(sprintf('%o', fileperms($upload_dir)), -4) . "</p>";

// Test write
$test_file = $upload_dir . 'test_' . time() . '.txt';
if (file_put_contents($test_file, 'test')) {
    echo "<p><strong>Write Test:</strong> SUCCESS ✓</p>";
    unlink($test_file);
} else {
    echo "<p><strong>Write Test:</strong> FAILED ✗</p>";
}
?>
