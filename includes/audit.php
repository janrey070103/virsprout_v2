<?php
// Audit Trail System

function logAudit($userId, $action, $details = '', $userType = 'user') {
    global $pdo;
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, user_type, action, details, ip_address, user_agent, created_at) 
                           VALUES (?, ?, ?, ?, ?, ?, NOW())");
    
    return $stmt->execute([$userId, $userType, $action, $details, $ipAddress, $userAgent]);
}

function getAuditLogs($userId = null, $limit = 100) {
    global $pdo;
    
    if ($userId) {
        $stmt = $pdo->prepare("SELECT * FROM audit_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
        $stmt->execute([$userId, $limit]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT ?");
        $stmt->execute([$limit]);
    }
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
