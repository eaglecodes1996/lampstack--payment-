<?php
/**
 * Campaign Responses & Shortlisting
 * Day 12: View responses and manage shortlisted respondents
 */

$pageTitle = 'Campaign Responses';
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/../database/db_connection.php';

$campaign_id = (int)($_GET['id'] ?? 0);
$filter_opted_in = $_GET['opted_in'] ?? '';
$export = $_GET['export'] ?? '';
$success = $_GET['success'] ?? '';
$error = '';

if ($campaign_id === 0) {
    header('Location: campaigns.php');
    exit;
}

// Handle CSV export
if ($export === 'shortlisted') {
    try {
        $db = getDB();
        
        // Get campaign name for filename
        $campaignStmt = $db->prepare("SELECT name FROM campaigns WHERE id = ?");
        $campaignStmt->execute([$campaign_id]);
        $campaign = $campaignStmt->fetch();
        $campaign_name = $campaign ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $campaign['name']) : 'campaign';
        
        // Get shortlisted recipients with responses
        $exportStmt = $db->prepare("
            SELECT 
                r.first_name,
                r.last_name,
                r.email,
                r.phone,
                r.region,
                r.postcode,
                r.county,
                YEAR(CURDATE()) - r.year_of_birth as age,
                r.gender,
                r.occupation,
                cr.opted_in,
                cr.responded_at,
                GROUP_CONCAT(
                    CONCAT(cq.question_text, ': ', JSON_UNQUOTE(JSON_EXTRACT(cr2.response_value, '$.value')))
                    ORDER BY cq.display_order
                    SEPARATOR ' | '
                ) as responses
            FROM campaign_recipients cr
            JOIN respondents r ON cr.respondent_id = r.id
            LEFT JOIN campaign_responses cr2 ON cr2.campaign_recipient_id = cr.id
            LEFT JOIN campaign_questions cq ON cq.id = cr2.question_id
            WHERE cr.campaign_id = ? AND cr.is_shortlisted = 1
            GROUP BY cr.id, r.id
            ORDER BY r.last_name, r.first_name
        ");
        $exportStmt->execute([$campaign_id]);
        $shortlisted = $exportStmt->fetchAll();
        
        // Output CSV
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="shortlisted_' . $campaign_name . '_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Add BOM for Excel UTF-8 support
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // CSV headers
        fputcsv($output, [
            'First Name', 'Last Name', 'Email', 'Phone', 'Region', 'Postcode', 'County',
            'Age', 'Gender', 'Occupation', 'Opted In', 'Responded Date', 'Question Responses'
        ]);
        
        // CSV data
        foreach ($shortlisted as $row) {
            fputcsv($output, [
                $row['first_name'],
                $row['last_name'],
                $row['email'],
                $row['phone'],
                $row['region'],
                $row['postcode'],
                $row['county'] ?? '',
                $row['age'],
                $row['gender'],
                $row['occupation'],
                $row['opted_in'] === 1 ? 'Yes' : ($row['opted_in'] === 0 ? 'No' : 'Not Responded'),
                $row['responded_at'] ? date('Y-m-d H:i:s', strtotime($row['responded_at'])) : '',
                $row['responses'] ?? ''
            ]);
        }
        
        fclose($output);
        exit;
        
    } catch (Exception $e) {
        $error = 'Export failed: ' . $e->getMessage();
        error_log('CSV export error: ' . $e->getMessage());
    }
}

try {
    $db = getDB();
    
    // Get campaign info
    $campaignStmt = $db->prepare("SELECT * FROM campaigns WHERE id = ?");
    $campaignStmt->execute([$campaign_id]);
    $campaign = $campaignStmt->fetch();
    
    if (!$campaign) {
        header('Location: campaigns.php');
        exit;
    }
    
    // Get campaign questions
    $questionsStmt = $db->prepare("SELECT * FROM campaign_questions WHERE campaign_id = ? ORDER BY display_order ASC");
    $questionsStmt->execute([$campaign_id]);
    $questions = $questionsStmt->fetchAll();
    
    // Parse question options
    foreach ($questions as &$q) {
        if (!empty($q['options'])) {
            $q['options_array'] = json_decode($q['options'], true);
        }
    }
    unset($q);
    
    // Handle shortlist toggle (GET request for simplicity)
    if (isset($_GET['toggle_shortlist'])) {
        $recipient_id = (int)$_GET['toggle_shortlist'];
        $is_shortlisted = (int)($_GET['value'] ?? 0);
        
        $updateStmt = $db->prepare("UPDATE campaign_recipients SET is_shortlisted = ? WHERE id = ? AND campaign_id = ?");
        $updateStmt->execute([$is_shortlisted, $recipient_id, $campaign_id]);
        
        header("Location: campaign_responses.php?id=$campaign_id&success=" . urlencode($is_shortlisted ? 'Respondent added to shortlist' : 'Respondent removed from shortlist'));
        exit;
    }
    
    // Handle bulk shortlist
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_shortlist') {
        $recipient_ids = $_POST['recipient_ids'] ?? [];
        $shortlist_value = (int)$_POST['shortlist_value'];
        
        if (!empty($recipient_ids)) {
            $placeholders = implode(',', array_fill(0, count($recipient_ids), '?'));
            $updateStmt = $db->prepare("UPDATE campaign_recipients SET is_shortlisted = ? WHERE id IN ($placeholders) AND campaign_id = ?");
            $params = array_merge([$shortlist_value], array_map('intval', $recipient_ids), [$campaign_id]);
            $updateStmt->execute($params);
            
            $success = count($recipient_ids) . ' respondent(s) ' . ($shortlist_value ? 'added to' : 'removed from') . ' shortlist';
        }
    }
    
    // Build WHERE clause for recipients
    $where = ["cr.campaign_id = ?"];
    $params = [$campaign_id];
    
    if ($filter_opted_in === 'yes') {
        $where[] = "cr.opted_in = 1";
    } elseif ($filter_opted_in === 'no') {
        $where[] = "cr.opted_in = 0";
    } elseif ($filter_opted_in === 'null') {
        $where[] = "cr.opted_in IS NULL";
    }
    
    $whereClause = implode(' AND ', $where);
    
    // Get recipients with responses
    $recipientsStmt = $db->prepare("
        SELECT cr.*, r.first_name, r.last_name, r.email, r.phone, r.region, r.postcode,
               r.year_of_birth, r.gender, r.occupation
        FROM campaign_recipients cr
        JOIN respondents r ON cr.respondent_id = r.id
        WHERE $whereClause
        ORDER BY cr.responded_at DESC, cr.created_at DESC
    ");
    $recipientsStmt->execute($params);
    $recipients = $recipientsStmt->fetchAll();
    
    // Get responses for each recipient
    foreach ($recipients as &$recipient) {
        $responseStmt = $db->prepare("
            SELECT cr.question_id, cr.response_value, cq.question_text, cq.question_type
            FROM campaign_responses cr
            JOIN campaign_questions cq ON cr.question_id = cq.id
            WHERE cr.campaign_recipient_id = ?
            ORDER BY cq.display_order
        ");
        $responseStmt->execute([$recipient['id']]);
        $recipient['responses'] = $responseStmt->fetchAll();
        
        // Parse response values
        foreach ($recipient['responses'] as &$resp) {
            $resp_data = json_decode($resp['response_value'], true);
            $recipient['response_values'][$resp['question_id']] = $resp_data['value'] ?? '';
        }
        unset($resp);
    }
    unset($recipient);
    
    // Get statistics
    $statsStmt = $db->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN responded = 1 THEN 1 ELSE 0 END) as responded,
            SUM(CASE WHEN opted_in = 1 THEN 1 ELSE 0 END) as opted_in,
            SUM(CASE WHEN is_shortlisted = 1 THEN 1 ELSE 0 END) as shortlisted
        FROM campaign_recipients
        WHERE campaign_id = ?
    ");
    $statsStmt->execute([$campaign_id]);
    $stats = $statsStmt->fetch();
    
} catch (Exception $e) {
    $error = 'Error: ' . $e->getMessage();
    error_log('Campaign responses error: ' . $e->getMessage());
    $recipients = [];
    $questions = [];
    $stats = [];
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <a href="campaign_view.php?id=<?php echo $campaign_id; ?>" class="text-blue-600 hover:text-blue-800 flex items-center mb-2">
                <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Back to Campaign
            </a>
            <h2 class="text-2xl font-bold text-gray-800">Campaign Responses</h2>
            <p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars($campaign['name']); ?></p>
        </div>
        <div class="flex space-x-3">
            <a href="campaign_responses.php?id=<?php echo $campaign_id; ?>&export=shortlisted" 
               class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                Export Shortlisted CSV
            </a>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
            <strong>Success!</strong> <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow-md p-4 border-l-4 border-blue-500">
            <p class="text-sm text-gray-600">Total Recipients</p>
            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['total'] ?? 0); ?></p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-4 border-l-4 border-green-500">
            <p class="text-sm text-gray-600">Responded</p>
            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['responded'] ?? 0); ?></p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-4 border-l-4 border-purple-500">
            <p class="text-sm text-gray-600">Opted In</p>
            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['opted_in'] ?? 0); ?></p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-4 border-l-4 border-orange-500">
            <p class="text-sm text-gray-600">Shortlisted</p>
            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['shortlisted'] ?? 0); ?></p>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-md p-4">
        <form method="GET" action="campaign_responses.php" class="flex items-center space-x-4">
            <input type="hidden" name="id" value="<?php echo $campaign_id; ?>">
            <label class="text-sm font-medium text-gray-700">Filter by Status:</label>
            <select name="opted_in" onchange="this.form.submit()" 
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <option value="">All Recipients</option>
                <option value="yes" <?php echo $filter_opted_in === 'yes' ? 'selected' : ''; ?>>Opted In</option>
                <option value="no" <?php echo $filter_opted_in === 'no' ? 'selected' : ''; ?>>Declined</option>
                <option value="null" <?php echo $filter_opted_in === 'null' ? 'selected' : ''; ?>>Not Responded</option>
            </select>
            <a href="campaign_responses.php?id=<?php echo $campaign_id; ?>" 
               class="text-sm text-gray-600 hover:text-blue-600">Clear Filter</a>
        </form>
    </div>

    <!-- Bulk Actions -->
    <?php if (!empty($recipients)): ?>
        <div class="bg-white rounded-lg shadow-md p-4">
            <div class="flex items-center space-x-4">
                <span class="text-sm text-gray-700">Bulk Actions:</span>
                <select id="bulk_action" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">Select action...</option>
                    <option value="1">Add to Shortlist</option>
                    <option value="0">Remove from Shortlist</option>
                </select>
                <button type="button" onclick="applyBulkAction()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                    Apply to Selected
                </button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Responses List -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <?php if (empty($recipients)): ?>
            <div class="p-8 text-center text-gray-500">
                No recipients found. <?php if ($filter_opted_in): ?>Try adjusting your filter.<?php endif; ?>
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-200">
                <?php foreach ($recipients as $recipient): 
                    $age = (int)date('Y') - (int)$recipient['year_of_birth'];
                ?>
                    <div class="p-6 <?php echo $recipient['is_shortlisted'] ? 'bg-yellow-50' : ''; ?>">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3 mb-2">
                                    <h3 class="text-lg font-semibold text-gray-800">
                                        <?php echo htmlspecialchars($recipient['first_name'] . ' ' . $recipient['last_name']); ?>
                                    </h3>
                                    <?php if ($recipient['is_shortlisted']): ?>
                                        <span class="px-2 py-1 bg-yellow-200 text-yellow-800 rounded text-xs font-semibold">★ Shortlisted</span>
                                    <?php endif; ?>
                                    <?php if ($recipient['opted_in'] === 1): ?>
                                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs">Opted In</span>
                                    <?php elseif ($recipient['opted_in'] === 0): ?>
                                        <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs">Declined</span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded text-xs">Not Responded</span>
                                    <?php endif; ?>
                                </div>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm text-gray-600">
                                    <div>
                                        <span class="font-medium">Email:</span> <?php echo htmlspecialchars($recipient['email']); ?>
                                    </div>
                                    <div>
                                        <span class="font-medium">Phone:</span> <?php echo htmlspecialchars($recipient['phone']); ?>
                                    </div>
                                    <div>
                                        <span class="font-medium">Age:</span> <?php echo $age; ?> years
                                    </div>
                                    <div>
                                        <span class="font-medium">Region:</span> <?php echo htmlspecialchars($recipient['region']); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex items-center space-x-2">
                                <input type="checkbox" name="recipient_ids[]" value="<?php echo $recipient['id']; ?>" 
                                       class="bulk-select-checkbox">
                                <a href="campaign_responses.php?id=<?php echo $campaign_id; ?>&toggle_shortlist=<?php echo $recipient['id']; ?>&value=<?php echo $recipient['is_shortlisted'] ? 0 : 1; ?>" 
                                   onclick="return confirm('<?php echo $recipient['is_shortlisted'] ? 'Remove from' : 'Add to'; ?> shortlist?');"
                                   class="px-3 py-1 text-sm rounded <?php echo $recipient['is_shortlisted'] ? 'bg-gray-200 text-gray-700' : 'bg-yellow-200 text-yellow-800'; ?> hover:opacity-80 transition">
                                    <?php echo $recipient['is_shortlisted'] ? 'Remove from' : 'Add to'; ?> Shortlist
                                </a>
                            </div>
                        </div>

                        <!-- Responses -->
                        <?php if (!empty($recipient['responses'])): ?>
                            <div class="mt-4 pt-4 border-t border-gray-200">
                                <h4 class="font-semibold text-gray-700 mb-3">Question Responses:</h4>
                                <div class="space-y-3">
                                    <?php foreach ($recipient['responses'] as $response): ?>
                                        <div class="bg-gray-50 rounded p-3">
                                            <p class="text-sm font-medium text-gray-700 mb-1">
                                                <?php echo htmlspecialchars($response['question_text']); ?>
                                            </p>
                                            <p class="text-sm text-gray-800">
                                                <strong>Answer:</strong> 
                                                <?php 
                                                $answer = $recipient['response_values'][$response['question_id']] ?? '';
                                                echo htmlspecialchars($answer); 
                                                ?>
                                            </p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php elseif ($recipient['responded']): ?>
                            <div class="mt-4 pt-4 border-t border-gray-200 text-sm text-gray-500 italic">
                                No question responses recorded.
                            </div>
                        <?php endif; ?>

                        <?php if ($recipient['responded_at']): ?>
                            <div class="mt-3 text-xs text-gray-500">
                                Responded: <?php echo date('M j, Y g:i A', strtotime($recipient['responded_at'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
</div>

<script>
// Select all checkbox
document.addEventListener('DOMContentLoaded', function() {
    const selectAllBtn = document.createElement('button');
    selectAllBtn.type = 'button';
    selectAllBtn.className = 'text-sm text-blue-600 hover:text-blue-800';
    selectAllBtn.textContent = 'Select All';
    selectAllBtn.onclick = function() {
        document.querySelectorAll('.bulk-select-checkbox').forEach(cb => cb.checked = true);
    };
    
    const bulkActionsDiv = document.querySelector('.bg-white.rounded-lg.shadow-md.p-4');
    if (bulkActionsDiv) {
        bulkActionsDiv.querySelector('.flex').prepend(selectAllBtn);
    }
});

function applyBulkAction() {
    const action = document.getElementById('bulk_action').value;
    if (!action) {
        alert('Please select an action');
        return;
    }
    
    const checked = document.querySelectorAll('.bulk-select-checkbox:checked');
    if (checked.length === 0) {
        alert('Please select at least one respondent');
        return;
    }
    
    if (!confirm(`Apply this action to ${checked.length} selected respondent(s)?`)) {
        return;
    }
    
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'campaign_responses.php?id=<?php echo $campaign_id; ?>';
    
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'bulk_shortlist';
    form.appendChild(actionInput);
    
    const valueInput = document.createElement('input');
    valueInput.type = 'hidden';
    valueInput.name = 'shortlist_value';
    valueInput.value = action;
    form.appendChild(valueInput);
    
    checked.forEach(cb => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'recipient_ids[]';
        input.value = cb.value;
        form.appendChild(input);
    });
    
    document.body.appendChild(form);
    form.submit();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
