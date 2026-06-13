<?php
// Sorting Management - Decision Support System
// Uses FEFO (First Expiry, First Out) logic with smart analysis recommendations
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

// Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'get_perishable_donations':
            echo json_encode(getPerishableDonations($pdo));
            exit();
            
        case 'get_ai_recommendations':
            echo json_encode(getSmartRecommendations($pdo));
            exit();
            
        case 'mark_as_used':
            $id = intval($_POST['id'] ?? 0);
            echo json_encode(markDonationAsUsed($pdo, $id));
            exit();
            
        case 'dispose_expired':
            $id = intval($_POST['id'] ?? 0);
            echo json_encode(disposeExpiredDonation($pdo, $id));
            exit();
    }
}

// Get all perishable donations with expiry dates (FEFO sorted)
function getPerishableDonations($pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                d.id,
                d.item_name,
                d.category,
                d.sub_category,
                d.quantity,
                d.unit_of_measurement,
                d.expiry_date,
                d.status,
                d.created_at,
                DATEDIFF(d.expiry_date, CURDATE()) as days_until_expiry,
                CASE 
                    WHEN DATEDIFF(d.expiry_date, CURDATE()) < 0 THEN 'expired'
                    WHEN DATEDIFF(d.expiry_date, CURDATE()) <= 3 THEN 'critical'
                    WHEN DATEDIFF(d.expiry_date, CURDATE()) <= 7 THEN 'warning'
                    WHEN DATEDIFF(d.expiry_date, CURDATE()) <= 14 THEN 'attention'
                    ELSE 'safe'
                END as urgency_level,
                COALESCE(u.name, 'Anonymous') as donor_name
            FROM donations d
            LEFT JOIN users u ON d.user_id = u.id
            WHERE d.archived = 0 
            AND d.expiry_date IS NOT NULL
            AND d.status IN ('pending', 'received')
            ORDER BY d.expiry_date ASC, d.created_at ASC
        ");
        $stmt->execute();
        $donations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group by urgency
        $grouped = [
            'expired' => [],
            'critical' => [],
            'warning' => [],
            'attention' => [],
            'safe' => []
        ];
        
        foreach ($donations as $d) {
            $grouped[$d['urgency_level']][] = $d;
        }
        
        return [
            'success' => true,
            'data' => $donations,
            'grouped' => $grouped,
            'summary' => [
                'total' => count($donations),
                'expired' => count($grouped['expired']),
                'critical' => count($grouped['critical']),
                'warning' => count($grouped['warning']),
                'attention' => count($grouped['attention']),
                'safe' => count($grouped['safe'])
            ]
        ];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// Get smart recommendations using calculation-based analysis
function getSmartRecommendations($pdo) {
    try {
        // Get perishable data
        $result = getPerishableDonations($pdo);
        if (!$result['success']) {
            return $result;
        }
        
        $donations = $result['data'];
        $summary = $result['summary'];
        $grouped = $result['grouped'];
        
        if (empty($donations)) {
            return [
                'success' => true,
                'recommendations' => [
                    [
                        'type' => 'info',
                        'icon' => 'fa-inbox',
                        'title' => 'No Perishable Items',
                        'message' => 'No perishable donations currently in inventory. The system is ready to receive new donations with expiry dates.'
                    ]
                ],
                'summary' => $summary,
                'generated_at' => date('Y-m-d H:i:s')
            ];
        }
        
        $recommendations = [];
        
        // 1. CRITICAL: Expired items - must be disposed
        if ($summary['expired'] > 0) {
            $expiredItems = array_map(function($d) {
                return "{$d['item_name']} ({$d['quantity']} {$d['unit_of_measurement']})";
            }, $grouped['expired']);
            
            $recommendations[] = [
                'type' => 'danger',
                'icon' => 'fa-skull-crossbones',
                'title' => 'URGENT: Dispose Expired Items',
                'message' => "<strong>{$summary['expired']} item(s) have expired</strong> and must be disposed immediately for safety: " . implode(', ', array_slice($expiredItems, 0, 5)) . (count($expiredItems) > 5 ? '...' : '')
            ];
        }
        
        // 2. CRITICAL: Items expiring in 0-3 days
        if ($summary['critical'] > 0) {
            $criticalItems = array_map(function($d) {
                $days = $d['days_until_expiry'] == 0 ? 'TODAY' : "in {$d['days_until_expiry']} day(s)";
                return "{$d['item_name']} expires {$days}";
            }, $grouped['critical']);
            
            $recommendations[] = [
                'type' => 'critical',
                'icon' => 'fa-exclamation-triangle',
                'title' => 'Critical: Distribute Within 3 Days',
                'message' => "<strong>{$summary['critical']} item(s) expiring very soon!</strong> Prioritize immediate distribution: " . implode('; ', array_slice($criticalItems, 0, 3))
            ];
        }
        
        // 3. WARNING: Items expiring in 4-7 days
        if ($summary['warning'] > 0) {
            $warningItems = array_slice($grouped['warning'], 0, 3);
            $itemsList = array_map(function($d) {
                return "{$d['item_name']} ({$d['days_until_expiry']} days)";
            }, $warningItems);
            
            $recommendations[] = [
                'type' => 'warning',
                'icon' => 'fa-clock',
                'title' => 'Schedule Distribution This Week',
                'message' => "<strong>{$summary['warning']} item(s) expiring within a week.</strong> Plan distribution events or coordinate with partner organizations: " . implode(', ', $itemsList)
            ];
        }
        
        // 4. ATTENTION: Items expiring in 8-14 days  
        if ($summary['attention'] > 0) {
            $recommendations[] = [
                'type' => 'attention',
                'icon' => 'fa-calendar-check',
                'title' => 'Plan Ahead for Next 2 Weeks',
                'message' => "<strong>{$summary['attention']} item(s) expiring in 8-14 days.</strong> Consider scheduling these for upcoming events or regular distribution programs."
            ];
        }
        
        // 5. Category-specific recommendations - SMART Analysis
        $categories = [];
        foreach ($donations as $d) {
            if (!isset($categories[$d['category']])) {
                $categories[$d['category']] = [
                    'total' => 0,
                    'expired' => 0,
                    'critical' => 0,
                    'safe' => 0
                ];
            }
            $categories[$d['category']]['total']++;
            
            // Track urgency per category
            if ($d['urgency_level'] === 'expired') {
                $categories[$d['category']]['expired']++;
            } elseif ($d['urgency_level'] === 'critical') {
                $categories[$d['category']]['critical']++;
            } elseif (in_array($d['urgency_level'], ['safe', 'attention'])) {
                $categories[$d['category']]['safe']++;
            }
        }
        
        // Sort by risk level (expired + critical items first)
        uasort($categories, function($a, $b) {
            $riskA = $a['expired'] + $a['critical'];
            $riskB = $b['expired'] + $b['critical'];
            return $riskB - $riskA; // Descending order
        });
        
        $topCategories = array_slice($categories, 0, 3, true);
        $categoryMessages = [];
        foreach ($topCategories as $cat => $stats) {
            if ($stats['expired'] > 0) {
                $categoryMessages[] = "<strong>{$cat}:</strong> {$stats['expired']} expired ❌";
            } elseif ($stats['critical'] > 0) {
                $categoryMessages[] = "<strong>{$cat}:</strong> {$stats['critical']} expiring soon ⚠️";
            } else {
                $categoryMessages[] = "<strong>{$cat}:</strong> {$stats['total']} items ✅";
            }
        }
        
        if (count($categoryMessages) > 0) {
            $hasRisk = array_sum(array_column($categories, 'expired')) > 0 || array_sum(array_column($categories, 'critical')) > 0;
            
            $recommendations[] = [
                'type' => $hasRisk ? 'warning' : 'info',
                'icon' => 'fa-boxes-stacked',
                'title' => 'Category Analysis',
                'message' => 'Current perishable inventory by priority: ' . implode('; ', $categoryMessages) . '. ' . ($hasRisk ? 'Focus distribution efforts on high-risk categories first.' : 'Consider organizing distribution by category type.')
            ];
        }
        
        // 6. FEFO Priority guidance - SMART: Only recommend using items that are NOT expired
        if ($summary['total'] > 0) {
            // Find the first NON-EXPIRED item to recommend
            $nonExpiredItems = array_filter($donations, function($d) {
                return $d['urgency_level'] !== 'expired';
            });
            
            if (!empty($nonExpiredItems)) {
                // Get the first non-expired item (most urgent that's still safe)
                $topPriority = reset($nonExpiredItems);
                
                // Determine urgency message
                $urgencyMsg = '';
                switch($topPriority['urgency_level']) {
                    case 'critical':
                        $urgencyMsg = ' ⚠️ URGENT: Expires in ' . $topPriority['days_until_expiry'] . ' day(s)!';
                        break;
                    case 'warning':
                        $urgencyMsg = ' ⏰ Use within ' . $topPriority['days_until_expiry'] . ' days.';
                        break;
                    case 'attention':
                        $urgencyMsg = ' Plan to use within ' . $topPriority['days_until_expiry'] . ' days.';
                        break;
                    default:
                        $urgencyMsg = ' Safe for ' . $topPriority['days_until_expiry'] . ' more days.';
                }
                
                $recommendations[] = [
                    'type' => $topPriority['urgency_level'] === 'critical' ? 'critical' : 'success',
                    'icon' => 'fa-arrow-up',
                    'title' => 'FEFO Priority',
                    'message' => "<strong>Use first:</strong> {$topPriority['item_name']} ({$topPriority['quantity']} {$topPriority['unit_of_measurement']}) - expires " . date('M j, Y', strtotime($topPriority['expiry_date'])) . ".{$urgencyMsg} Follow the priority list below for optimal inventory management."
                ];
            } else if ($summary['expired'] > 0) {
                // All items are expired - emphasize disposal
                $recommendations[] = [
                    'type' => 'danger',
                    'icon' => 'fa-ban',
                    'title' => 'No Safe Items Available',
                    'message' => '<strong>All perishable items have expired.</strong> Dispose of all expired items immediately. No items are safe for distribution.'
                ];
            }
        }
        
        // 7. Overall status summary - SMART Health Scoring
        // Health calculation:
        // - Expired items = Major negative impact (reduce score significantly)
        // - Critical items = Moderate negative impact
        // - Safe items = Positive impact
        $healthScore = 0;
        if ($summary['total'] > 0) {
            // Calculate weighted score
            $safeScore = ($summary['safe'] * 100) + ($summary['attention'] * 70);
            $riskScore = ($summary['expired'] * -100) + ($summary['critical'] * -50) + ($summary['warning'] * -25);
            
            // Normalize to 0-100 scale
            $maxPossibleScore = $summary['total'] * 100;
            $healthScore = max(0, min(100, round((($safeScore + $riskScore + $maxPossibleScore) / ($maxPossibleScore * 2)) * 100)));
        }
        
        // Determine health status with smarter thresholds
        if ($summary['expired'] > 0) {
            $healthStatus = 'CRITICAL - Expired Items Present';
            $statusType = 'danger';
        } else if ($summary['critical'] > 0) {
            $healthStatus = 'URGENT - Items Expiring Soon';
            $statusType = 'critical';
        } else if ($healthScore >= 70) {
            $healthStatus = 'Healthy';
            $statusType = 'success';
        } else if ($healthScore >= 40) {
            $healthStatus = 'Needs Attention';
            $statusType = 'warning';
        } else {
            $healthStatus = 'Critical';
            $statusType = 'danger';
        }
        
        $recommendations[] = [
            'type' => $statusType,
            'icon' => 'fa-chart-pie',
            'title' => "Inventory Health: {$healthStatus} ({$healthScore}%)",
            'message' => "Total perishable items: {$summary['total']}. Safe items: {$summary['safe']}. Items needing immediate action: " . ($summary['expired'] + $summary['critical']) . ". " . ($summary['expired'] > 0 ? '<strong>⚠️ PRIORITY: Dispose ' . $summary['expired'] . ' expired item(s) immediately!</strong>' : 'Good inventory management practices.')
        ];
        
        return [
            'success' => true,
            'recommendations' => $recommendations,
            'summary' => $summary,
            'generated_at' => date('Y-m-d H:i:s')
        ];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// Mark donation as used
function markDonationAsUsed($pdo, $id) {
    try {
        $stmt = $pdo->prepare("UPDATE donations SET status = 'used' WHERE id = ?");
        $stmt->execute([$id]);
        return ['success' => true, 'message' => 'Donation marked as used'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// Dispose expired donation (automatically removes from inventory)
function disposeExpiredDonation($pdo, $id) {
    try {
        // First, verify the donation is actually expired
        $stmt = $pdo->prepare("
            SELECT item_name, DATEDIFF(expiry_date, CURDATE()) as days_until_expiry
            FROM donations 
            WHERE id = ? AND archived = 0
        ");
        $stmt->execute([$id]);
        $donation = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$donation) {
            return ['success' => false, 'message' => 'Donation not found'];
        }
        
        if ($donation['days_until_expiry'] >= 0) {
            return ['success' => false, 'message' => 'Only expired items can be disposed'];
        }
        
        // Mark as disposed and archive (remove from active inventory)
        $stmt = $pdo->prepare("
            UPDATE donations 
            SET status = 'disposed', archived = 1 
            WHERE id = ?
        ");
        $stmt->execute([$id]);
        
        return [
            'success' => true, 
            'message' => 'Expired item disposed and removed from inventory'
        ];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<div class="p-6">
    <!-- Page Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 mb-2">
                    <i class="fa-solid fa-clock-rotate-left text-accent"></i> Sorting Management
                </h1>
                <p class="text-slate-600">Decision Support System for perishable donation management (FEFO)</p>
            </div>
            <button onclick="refreshData()" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                <i class="fa-solid fa-refresh"></i> Refresh Data
            </button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-md p-4 border-l-4 border-slate-400">
            <div class="text-sm text-slate-600">Total Items</div>
            <div class="text-2xl font-bold text-slate-800" id="total-count">0</div>
        </div>
        <div class="bg-white rounded-xl shadow-md p-4 border-l-4 border-rose-400">
            <div class="text-sm text-slate-600">Expired</div>
            <div class="text-2xl font-bold text-rose-500" id="expired-count">0</div>
        </div>
        <div class="bg-white rounded-xl shadow-md p-4 border-l-4 border-orange-500">
            <div class="text-sm text-slate-600">Critical (0-3 days)</div>
            <div class="text-2xl font-bold text-orange-500" id="critical-count">0</div>
        </div>
        <div class="bg-white rounded-xl shadow-md p-4 border-l-4 border-yellow-500">
            <div class="text-sm text-slate-600">Warning (4-7 days)</div>
            <div class="text-2xl font-bold text-yellow-500" id="warning-count">0</div>
        </div>
        <div class="bg-white rounded-xl shadow-md p-4 border-l-4 border-blue-500">
            <div class="text-sm text-slate-600">Attention (8-14 days)</div>
            <div class="text-2xl font-bold text-blue-500" id="attention-count">0</div>
        </div>
        <div class="bg-white rounded-xl shadow-md p-4 border-l-4 border-green-500">
            <div class="text-sm text-slate-600">Safe (15+ days)</div>
            <div class="text-2xl font-bold text-green-500" id="safe-count">0</div>
        </div>
    </div>

    <!-- Smart Analysis Recommendations Panel -->
    <div class="bg-white rounded-xl shadow-lg border-2 border-primary p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold text-primary flex items-center gap-2">
                <i class="fa-solid fa-lightbulb text-2xl"></i> Smart FEFO Analysis
            </h2>
            <button onclick="getAIRecommendations()" id="ai-refresh-btn" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition text-sm font-medium shadow-sm">
                <i class="fa-solid fa-refresh"></i> Refresh
            </button>
        </div>
        <div id="ai-recommendations" class="hidden">
        </div>
        <div id="ai-loading" class="text-center py-8">
            <i class="fa-solid fa-spinner fa-spin text-4xl text-primary mb-3"></i>
            <p class="text-slate-600 font-medium">Analyzing inventory data...</p>
        </div>
    </div>

    <!-- Priority List -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="bg-slate-50 px-6 py-4 border-b">
            <h2 class="text-lg font-bold text-slate-800">
                <i class="fa-solid fa-list-ol text-primary"></i> FEFO Priority List
            </h2>
            <p class="text-sm text-slate-600">Items sorted by expiry date - use items at the top first</p>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-100">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Priority</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Item</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Category</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Quantity</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Expiry Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Days Left</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">Action</th>
                    </tr>
                </thead>
                <tbody id="priority-list" class="divide-y divide-slate-200">
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-slate-500">
                            <i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i>
                            <p>Loading perishable donations...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
let donationsData = [];

// Load data on page load
document.addEventListener('DOMContentLoaded', function() {
    loadPerishableDonations();
    // Auto-load AI recommendations
    getAIRecommendations();
});

function refreshData() {
    loadPerishableDonations();
    getAIRecommendations();
}

function loadPerishableDonations() {
    fetch('?action=get_perishable_donations')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                donationsData = data.data;
                updateSummaryCards(data.summary);
                renderPriorityList(data.data);
            } else {
                console.error('Error:', data.message);
            }
        })
        .catch(error => console.error('Fetch error:', error));
}

function updateSummaryCards(summary) {
    document.getElementById('total-count').textContent = summary.total;
    document.getElementById('expired-count').textContent = summary.expired;
    document.getElementById('critical-count').textContent = summary.critical;
    document.getElementById('warning-count').textContent = summary.warning;
    document.getElementById('attention-count').textContent = summary.attention;
    document.getElementById('safe-count').textContent = summary.safe;
}

function renderPriorityList(donations) {
    const tbody = document.getElementById('priority-list');
    
    if (donations.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="px-4 py-8 text-center text-slate-500">
                    <i class="fa-solid fa-box-open text-4xl mb-2 opacity-50"></i>
                    <p>No perishable donations with expiry dates found.</p>
                    <p class="text-sm">Donations with expiry dates will appear here.</p>
                </td>
            </tr>
        `;
        return;
    }
    
    let html = '';
    donations.forEach((d, index) => {
        const urgencyColors = {
            'expired': 'bg-rose-50 border-l-4 border-rose-400',
            'critical': 'bg-orange-50 border-l-4 border-orange-500',
            'warning': 'bg-yellow-50 border-l-4 border-yellow-500',
            'attention': 'bg-blue-50 border-l-4 border-blue-500',
            'safe': 'bg-green-50 border-l-4 border-green-500'
        };
        
        const urgencyBadges = {
            'expired': '<span class="px-2 py-1 text-xs rounded-full bg-rose-100 text-rose-700">EXPIRED</span>',
            'critical': '<span class="px-2 py-1 text-xs rounded-full bg-orange-100 text-orange-700">CRITICAL</span>',
            'warning': '<span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-700">WARNING</span>',
            'attention': '<span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-700">ATTENTION</span>',
            'safe': '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">SAFE</span>'
        };
        
        const daysText = d.days_until_expiry < 0 
            ? `<span class="text-rose-600 font-bold">${Math.abs(d.days_until_expiry)} days ago</span>`
            : d.days_until_expiry === 0 
                ? '<span class="text-rose-600 font-bold">TODAY!</span>'
                : `<span class="${d.days_until_expiry <= 3 ? 'text-orange-600 font-bold' : ''}">${d.days_until_expiry} days</span>`;
        
        html += `
            <tr class="${urgencyColors[d.urgency_level]} hover:bg-opacity-80 transition">
                <td class="px-4 py-3">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary text-white font-bold text-sm">
                        ${index + 1}
                    </span>
                </td>
                <td class="px-4 py-3">
                    <div class="font-semibold text-slate-800">${d.item_name}</div>
                    <div class="text-xs text-slate-500">From: ${d.donor_name}</div>
                </td>
                <td class="px-4 py-3">
                    <span class="text-slate-700">${d.category}</span>
                    ${d.sub_category ? `<br><span class="text-xs text-slate-500">${d.sub_category}</span>` : ''}
                </td>
                <td class="px-4 py-3 font-semibold">${d.quantity} ${d.unit_of_measurement}</td>
                <td class="px-4 py-3">${formatDate(d.expiry_date)}</td>
                <td class="px-4 py-3">${daysText}</td>
                <td class="px-4 py-3">${urgencyBadges[d.urgency_level]}</td>
                <td class="px-4 py-3">
                    ${d.urgency_level === 'expired' 
                        ? `<button onclick="disposeExpired(${d.id})" class="bg-rose-400 text-white px-3 py-1 rounded text-sm hover:bg-rose-500 transition">
                            <i class="fa-solid fa-trash"></i> Disposed
                        </button>`
                        : `<button onclick="markAsUsed(${d.id})" class="bg-green-500 text-white px-3 py-1 rounded text-sm hover:bg-green-600 transition">
                            <i class="fa-solid fa-check"></i> Mark Used
                        </button>`
                    }
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
}

function formatDate(dateStr) {
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

function getAIRecommendations() {
    const btn = document.getElementById('ai-refresh-btn');
    const container = document.getElementById('ai-recommendations');
    const loading = document.getElementById('ai-loading');
    
    if (btn) btn.disabled = true;
    container.classList.add('hidden');
    loading.classList.remove('hidden');
    
    fetch('?action=get_ai_recommendations')
        .then(response => response.json())
        .then(data => {
            loading.classList.add('hidden');
            container.classList.remove('hidden');
            if (btn) btn.disabled = false;
            
            if (data.success) {
                // Build recommendation cards with modern, clean design
                const typeStyles = {
                    'danger': {
                        bg: 'bg-rose-50',
                        border: 'border-l-4 border-rose-500',
                        icon: 'text-rose-600',
                        title: 'text-rose-900',
                        text: 'text-rose-800'
                    },
                    'critical': {
                        bg: 'bg-orange-50',
                        border: 'border-l-4 border-orange-500',
                        icon: 'text-orange-600',
                        title: 'text-orange-900',
                        text: 'text-orange-800'
                    },
                    'warning': {
                        bg: 'bg-yellow-50',
                        border: 'border-l-4 border-yellow-500',
                        icon: 'text-yellow-600',
                        title: 'text-yellow-900',
                        text: 'text-yellow-800'
                    },
                    'attention': {
                        bg: 'bg-blue-50',
                        border: 'border-l-4 border-blue-500',
                        icon: 'text-blue-600',
                        title: 'text-blue-900',
                        text: 'text-blue-800'
                    },
                    'info': {
                        bg: 'bg-slate-50',
                        border: 'border-l-4 border-slate-400',
                        icon: 'text-slate-600',
                        title: 'text-slate-900',
                        text: 'text-slate-700'
                    },
                    'success': {
                        bg: 'bg-green-50',
                        border: 'border-l-4 border-green-500',
                        icon: 'text-green-600',
                        title: 'text-green-900',
                        text: 'text-green-800'
                    }
                };
                
                let html = `<div class="text-xs text-slate-500 mb-4 flex items-center gap-2"><i class="fa-solid fa-clock"></i> Last analyzed: ${data.generated_at}</div>`;
                html += '<div class="space-y-3">';
                
                data.recommendations.forEach(rec => {
                    const style = typeStyles[rec.type] || typeStyles['info'];
                    html += `
                        <div class="${style.bg} ${style.border} rounded-lg p-4 shadow-sm hover:shadow-md transition">
                            <div class="flex items-start gap-3">
                                <i class="fa-solid ${rec.icon} text-2xl ${style.icon} mt-0.5"></i>
                                <div class="flex-1">
                                    <div class="font-bold text-base ${style.title} mb-1">${rec.title}</div>
                                    <div class="text-sm ${style.text} leading-relaxed">${rec.message}</div>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                html += '</div>';
                container.innerHTML = html;
            } else {
                container.innerHTML = `<div class="bg-rose-50 border-l-4 border-rose-500 rounded-lg p-4 shadow-sm"><div class="flex items-center gap-3"><i class="fa-solid fa-exclamation-triangle text-2xl text-rose-600"></i><span class="text-rose-800">${data.message}</span></div></div>`;
            }
        })
        .catch(error => {
            loading.classList.add('hidden');
            container.classList.remove('hidden');
            if (btn) btn.disabled = false;
            container.innerHTML = `<div class="bg-rose-50 border-l-4 border-rose-500 rounded-lg p-4 shadow-sm"><div class="flex items-center gap-3"><i class="fa-solid fa-exclamation-triangle text-2xl text-rose-600"></i><span class="text-rose-800">Failed to analyze inventory. Please try again.</span></div></div>`;
        });
}

function markAsUsed(id) {
    if (!confirm('Mark this donation as used?')) return;
    
    fetch('?action=mark_as_used', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            loadPerishableDonations(); // Refresh the list
            getAIRecommendations(); // Refresh recommendations
        } else {
            alert('Error: ' + data.message);
        }
    });
}

function disposeExpired(id) {
    if (!confirm('⚠️ DISPOSE this expired item?\n\nThis will permanently remove it from the inventory.')) return;
    
    fetch('?action=dispose_expired', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('✓ ' + data.message);
            loadPerishableDonations(); // Refresh the list
            getAIRecommendations(); // Refresh recommendations
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('Failed to dispose item. Please try again.');
        console.error(error);
    });
}
</script>

<?php include '../templates/footer_admin.php'; ?>
