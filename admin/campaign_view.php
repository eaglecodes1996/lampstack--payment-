<?php
/**
 * View Campaign
 * Shows campaign details and recipients
 */

// Handle form processing FIRST before any output
session_start();
require_once __DIR__ . '/../database/db_connection.php';

$id = (int)($_GET['id'] ?? 0);

if ($id === 0) {
    header('Location: campaigns.php');
    exit;
}

// Handle status change BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['new_status'])) {
    $new_status = $_POST['new_status'];
    $allowed_statuses = ['draft', 'active', 'sent', 'closed'];
    
    if (in_array($new_status, $allowed_statuses)) {
        try {
            $db = getDB();
            $updateStmt = $db->prepare("UPDATE campaigns SET status = ?, updated_at = NOW() WHERE id = ?");
            $updateStmt->execute([$new_status, $id]);
            
            if ($updateStmt->rowCount() > 0) {
                header("Location: campaign_view.php?id=$id&success=status_updated");
                exit;
            }
        } catch (Exception $e) {
            error_log("Status update failed: " . $e->getMessage());
            header("Location: campaign_view.php?id=$id&error=status_update_failed");
            exit;
        }
    }
    
    // If we get here, redirect back without changes
    header("Location: campaign_view.php?id=$id");
    exit;
}

// Now include header after all processing is done
$pageTitle = 'Campaign Details';
require_once __DIR__ . '/includes/header.php';

$success = $_GET['success'] ?? '';

try {
    $db = getDB();
    
    // Get campaign
    $stmt = $db->prepare("SELECT * FROM campaigns WHERE id = ?");
    $stmt->execute([$id]);
    $campaign = $stmt->fetch();
    
    if (!$campaign) {
        header('Location: campaigns.php');
        exit;
    }
    
    // Get recipients
    $recipientsStmt = $db->prepare("
        SELECT cr.*, r.first_name, r.last_name, r.email, r.phone, r.region
        FROM campaign_recipients cr
        JOIN respondents r ON cr.respondent_id = r.id
        WHERE cr.campaign_id = ?
        ORDER BY cr.created_at DESC
    ");
    $recipientsStmt->execute([$id]);
    $recipients = $recipientsStmt->fetchAll();
    
    // Get statistics
    $stats = [
        'total' => count($recipients),
        'email_sent' => 0,
        'responded' => 0,
        'opted_in' => 0,
        'shortlisted' => 0
    ];
    
    foreach ($recipients as $r) {
        if ($r['email_sent']) $stats['email_sent']++;
        if ($r['responded']) $stats['responded']++;
        if ($r['opted_in'] === 1) $stats['opted_in']++;
        if ($r['is_shortlisted']) $stats['shortlisted']++;
    }
    
} catch (Exception $e) {
    $error = 'Error loading campaign: ' . $e->getMessage();
    $campaign = null;
    $recipients = [];
    $stats = [];
}
?>

<div class="max-w-6xl mx-auto space-y-6">
    <!-- Back Button -->
    <div>
        <a href="campaigns.php" class="text-blue-600 hover:text-blue-800 flex items-center">
            <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Back to Campaigns
        </a>
    </div>

    <?php if ($success === 'recipients_added'): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
            <strong>Success!</strong> Recipients added to campaign.
        </div>
    <?php elseif ($success === 'status_updated'): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
            <strong>Success!</strong> Campaign status updated.
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['error']) && $_GET['error'] === 'status_update_failed'): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <strong>Error!</strong> Failed to update campaign status.
        </div>
    <?php endif; ?>

    <?php if ($campaign): ?>
        <!-- Campaign Info -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-start justify-between mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($campaign['name']); ?></h2>
                    <p class="text-gray-600 mt-1">Client: <?php echo htmlspecialchars($campaign['client_name']); ?></p>
                </div>
                <span class="px-3 py-1 text-sm font-semibold rounded-full 
                    <?php 
                    echo $campaign['status'] === 'draft' ? 'bg-gray-100 text-gray-800' : 
                         ($campaign['status'] === 'active' ? 'bg-blue-100 text-blue-800' : 
                         ($campaign['status'] === 'sent' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800')); 
                    ?>">
                    <?php echo ucfirst($campaign['status']); ?>
                </span>
            </div>

            <!-- Campaign Details Grid -->
            <?php if (!empty($campaign['campaign_type']) || !empty($campaign['location']) || !empty($campaign['campaign_date']) || !empty($campaign['duration_minutes']) || !empty($campaign['payment_amount'])): ?>
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6 p-4 bg-gray-50 rounded-lg">
                    <?php if (!empty($campaign['campaign_type'])): ?>
                        <div>
                            <p class="text-sm text-gray-600">Type</p>
                            <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($campaign['campaign_type']); ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($campaign['location'])): ?>
                        <div>
                            <p class="text-sm text-gray-600">Location</p>
                            <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($campaign['location']); ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($campaign['campaign_date'])): ?>
                        <div>
                            <p class="text-sm text-gray-600">Date</p>
                            <p class="font-semibold text-gray-800"><?php echo date('d/m/Y', strtotime($campaign['campaign_date'])); ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($campaign['duration_minutes'])): ?>
                        <div>
                            <p class="text-sm text-gray-600">Duration</p>
                            <p class="font-semibold text-gray-800"><?php echo $campaign['duration_minutes']; ?> min</p>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($campaign['payment_amount'])): ?>
                        <div>
                            <p class="text-sm text-gray-600">Payment</p>
                            <p class="font-semibold text-green-600">£<?php echo number_format($campaign['payment_amount'], 0); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($campaign['notes'])): ?>
                <div class="mb-6">
                    <?php
                    // Check if notes is JSON (email template) or plain text
                    $notes_data = json_decode($campaign['notes'], true);
                    $is_email_template = ($notes_data && isset($notes_data['email_subject']));
                    
                    if ($is_email_template):
                        // Display email template nicely
                        $email_subject = htmlspecialchars($notes_data['email_subject'] ?? '');
                        $email_body = $notes_data['email_body'] ?? '';
                        $campaign_notes = $notes_data['campaign_notes'] ?? '';
                        
                        // Convert \r\n and \n to actual line breaks
                        $email_body = str_replace(['\r\n', '\n', '\r'], "\n", $email_body);
                        $email_body = htmlspecialchars($email_body);
                        $email_body = nl2br($email_body);
                    ?>
                        <!-- Email Template Display -->
                        <div class="mb-4">
                            <h3 class="text-sm font-medium text-gray-700 mb-2">Email Template</h3>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                <div class="mb-3">
                                    <span class="text-xs font-semibold text-gray-600 uppercase">Subject:</span>
                                    <p class="text-gray-800 font-medium mt-1"><?php echo $email_subject; ?></p>
                                </div>
                                <div>
                                    <span class="text-xs font-semibold text-gray-600 uppercase">Body:</span>
                                    <div class="text-gray-700 mt-1 whitespace-pre-wrap bg-white p-3 rounded border border-gray-200">
                                        <?php echo $email_body; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Campaign Notes (if exists) -->
                        <?php if (!empty($campaign_notes)): ?>
                            <div>
                                <h3 class="text-sm font-medium text-gray-700 mb-2">Campaign Notes</h3>
                                <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($campaign_notes)); ?></p>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- Regular Notes Display -->
                        <h3 class="text-sm font-medium text-gray-700 mb-2">Notes</h3>
                        <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($campaign['notes'])); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 pt-6 border-t border-gray-200">
                <div>
                    <p class="text-sm text-gray-600">Total Recipients</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total']; ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Emails Sent</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo $stats['email_sent']; ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Responded</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo $stats['responded']; ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Opted In</p>
                    <p class="text-2xl font-bold text-green-600"><?php echo $stats['opted_in']; ?></p>
                </div>
            </div>

            <div class="mt-6 flex space-x-3 flex-wrap gap-2">
                <!-- Status Change Dropdown -->
                <div class="relative">
                    <form method="POST" action="campaign_view.php?id=<?php echo $id; ?>" class="inline">
                        <select name="new_status" onchange="this.form.submit()" 
                                class="bg-gray-100 border border-gray-300 text-gray-700 py-2 px-4 rounded-lg text-sm">
                            <option value="">Change Status...</option>
                            <?php if ($campaign['status'] !== 'draft'): ?>
                                <option value="draft">Set to Draft</option>
                            <?php endif; ?>
                            <?php if ($campaign['status'] !== 'active'): ?>
                                <option value="active">Set to Active</option>
                            <?php endif; ?>
                            <?php if ($campaign['status'] !== 'sent'): ?>
                                <option value="sent">Set to Sent</option>
                            <?php endif; ?>
                            <?php if ($campaign['status'] !== 'closed'): ?>
                                <option value="closed">Set to Closed</option>
                            <?php endif; ?>
                        </select>
                    </form>
                </div>
                
                <?php if ($campaign['status'] === 'draft'): ?>
                    <a href="campaign_edit.php?id=<?php echo $id; ?>" 
                       class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                        Edit Campaign
                    </a>
                    <a href="campaign_create.php?step=2&campaign_id=<?php echo $id; ?>" 
                       class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                        Add More Recipients
                    </a>
                    <a href="campaign_questions.php?id=<?php echo $id; ?>" 
                       class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                        Add Questions
                    </a>
                    <a href="campaign_email.php?id=<?php echo $id; ?>" 
                       class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition">
                        Email & Send
                    </a>
                <?php else: ?>
                    <a href="campaign_email.php?id=<?php echo $id; ?>" 
                       class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition">
                        View Email Status
                    </a>
                <?php endif; ?>
                <a href="campaign_responses.php?id=<?php echo $id; ?>" 
                   class="bg-orange-600 text-white px-4 py-2 rounded-lg hover:bg-orange-700 transition">
                    View Responses
                </a>
            </div>
        </div>

        <!-- Recipients List -->
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800">Recipients (<?php echo $stats['total']; ?>)</h3>
            </div>

            <?php if (empty($recipients)): ?>
                <div class="p-8 text-center text-gray-500">
                    No recipients added yet. 
                    <a href="campaign_create.php?step=2&campaign_id=<?php echo $id; ?>" class="text-blue-600 hover:underline">
                        Add recipients
                    </a>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Region</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email Sent</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Responded</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($recipients as $r): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars($r['email']); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars($r['region']); ?></td>
                                    <td class="px-6 py-4 text-sm">
                                        <?php if ($r['email_sent']): ?>
                                            <span class="text-green-600">✓ <?php echo date('M j', strtotime($r['email_sent_at'])); ?></span>
                                        <?php else: ?>
                                            <span class="text-gray-400">Not sent</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <?php if ($r['responded']): ?>
                                            <span class="text-green-600">✓ Yes</span>
                                        <?php else: ?>
                                            <span class="text-gray-400">No</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <?php if ($r['opted_in'] === 1): ?>
                                            <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs">Opted In</span>
                                        <?php elseif ($r['opted_in'] === 0): ?>
                                            <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs">Declined</span>
                                        <?php else: ?>
                                            <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded text-xs">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
