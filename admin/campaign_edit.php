<?php
/**
 * Edit Campaign
 * Allows editing of draft campaigns
 */

$pageTitle = 'Edit Campaign';
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/../database/db_connection.php';

$campaign_id = (int)($_GET['id'] ?? 0);
$success = '';
$error = '';

if ($campaign_id === 0) {
    header('Location: campaigns.php');
    exit;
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
    
    // Only allow editing draft campaigns
    if ($campaign['status'] !== 'draft') {
        header('Location: campaign_view.php?id=' . $campaign_id . '&error=cannot_edit');
        exit;
    }
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $client_name = trim($_POST['client_name'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $campaign_type = trim($_POST['campaign_type'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $campaign_date = trim($_POST['campaign_date'] ?? '');
        $duration_minutes = (int)($_POST['duration_minutes'] ?? 0);
        $payment_amount = floatval($_POST['payment_amount'] ?? 0);
        
        if (empty($name)) {
            $error = 'Campaign name is required';
        } elseif (empty($client_name)) {
            $error = 'Client name is required';
        } else {
            // Check if notes currently contains email template (JSON)
            $current_notes = $campaign['notes'] ?? '';
            $template_data = json_decode($current_notes, true);
            
            // If current notes is an email template, preserve it and merge with new notes
            if ($template_data && isset($template_data['email_subject'])) {
                // Preserve email template, add/update campaign_notes field
                $template_data['campaign_notes'] = $notes;
                $notes = json_encode($template_data);
            }
            // Otherwise, just use the plain notes text
            
            // Update campaign
            $updateStmt = $db->prepare("
                UPDATE campaigns 
                SET name = ?, client_name = ?, notes = ?, campaign_type = ?, location = ?, 
                    campaign_date = ?, duration_minutes = ?, payment_amount = ?, updated_at = NOW()
                WHERE id = ? AND status = 'draft'
            ");
            $updateStmt->execute([
                $name, 
                $client_name, 
                $notes, 
                $campaign_type ?: null, 
                $location ?: null, 
                $campaign_date ?: null, 
                $duration_minutes ?: null, 
                $payment_amount ?: null, 
                $campaign_id
            ]);
            
            if ($updateStmt->rowCount() > 0) {
                $success = 'Campaign updated successfully!';
                
                // Refresh campaign data
                $campaignStmt->execute([$campaign_id]);
                $campaign = $campaignStmt->fetch();
            } else {
                $error = 'Campaign could not be updated. It may have been sent or closed.';
            }
        }
    }
    
    // Handle notes - check if it's JSON (email template) or plain text
    $campaign_notes = '';
    if (!empty($campaign['notes'])) {
        $template_data = json_decode($campaign['notes'], true);
        // If it's valid JSON with email_subject, it's an email template
        if ($template_data && isset($template_data['email_subject'])) {
            // Extract campaign_notes if it exists, otherwise show empty
            $campaign_notes = $template_data['campaign_notes'] ?? '';
        } else {
            // Regular notes text
            $campaign_notes = $campaign['notes'];
        }
    }
    
} catch (Exception $e) {
    $error = 'Error: ' . $e->getMessage();
    error_log('Campaign edit error: ' . $e->getMessage());
    $campaign = null;
}
?>

<div class="max-w-4xl mx-auto space-y-6">
    <!-- Back Button -->
    <div>
        <a href="campaign_view.php?id=<?php echo $campaign_id; ?>" class="text-blue-600 hover:text-blue-800 flex items-center">
            <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Back to Campaign
        </a>
    </div>

    <?php if ($campaign): ?>
        <!-- Header -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-2">Edit Campaign</h2>
            <p class="text-gray-600">Campaign ID: <?php echo $campaign_id; ?> | Status: <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded text-sm"><?php echo ucfirst($campaign['status']); ?></span></p>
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

        <!-- Edit Form -->
        <div class="bg-white rounded-lg shadow-md p-8">
            <form method="POST" action="campaign_edit.php?id=<?php echo $campaign_id; ?>" class="space-y-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Campaign Name *</label>
                    <input type="text" id="name" name="name" required
                           value="<?php echo htmlspecialchars($campaign['name']); ?>"
                           placeholder="e.g., Health Experiences Research Q1 2026"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="client_name" class="block text-sm font-medium text-gray-700 mb-2">Client Name *</label>
                    <input type="text" id="client_name" name="client_name" required
                           value="<?php echo htmlspecialchars($campaign['client_name']); ?>"
                           placeholder="Client or company name"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="campaign_type" class="block text-sm font-medium text-gray-700 mb-2">Group Type</label>
                        <select id="campaign_type" name="campaign_type"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Select type...</option>
                            <option value="Online Groups" <?php echo ($campaign['campaign_type'] ?? '') === 'Online Groups' ? 'selected' : ''; ?>>Online Groups</option>
                            <option value="Focus Groups" <?php echo ($campaign['campaign_type'] ?? '') === 'Focus Groups' ? 'selected' : ''; ?>>Focus Groups</option>
                            <option value="In-Person Interview" <?php echo ($campaign['campaign_type'] ?? '') === 'In-Person Interview' ? 'selected' : ''; ?>>In-Person Interview</option>
                            <option value="Phone Interview" <?php echo ($campaign['campaign_type'] ?? '') === 'Phone Interview' ? 'selected' : ''; ?>>Phone Interview</option>
                            <option value="Product Testing" <?php echo ($campaign['campaign_type'] ?? '') === 'Product Testing' ? 'selected' : ''; ?>>Product Testing</option>
                            <option value="Survey" <?php echo ($campaign['campaign_type'] ?? '') === 'Survey' ? 'selected' : ''; ?>>Survey</option>
                        </select>
                    </div>

                    <div>
                        <label for="location" class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                        <input type="text" id="location" name="location"
                               value="<?php echo htmlspecialchars($campaign['location'] ?? ''); ?>"
                               placeholder="e.g., Nottingham & Derby, Online"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label for="campaign_date" class="block text-sm font-medium text-gray-700 mb-2">Date</label>
                        <input type="date" id="campaign_date" name="campaign_date"
                               value="<?php echo htmlspecialchars($campaign['campaign_date'] ?? ''); ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="duration_minutes" class="block text-sm font-medium text-gray-700 mb-2">Duration (minutes)</label>
                        <input type="number" id="duration_minutes" name="duration_minutes" min="1" max="600"
                               value="<?php echo htmlspecialchars($campaign['duration_minutes'] ?? ''); ?>"
                               placeholder="e.g., 60"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="payment_amount" class="block text-sm font-medium text-gray-700 mb-2">Payment (£)</label>
                        <input type="number" id="payment_amount" name="payment_amount" min="0" max="10000" step="0.01"
                               value="<?php echo htmlspecialchars($campaign['payment_amount'] ?? ''); ?>"
                               placeholder="e.g., 40.00"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea id="notes" name="notes" rows="6"
                              placeholder="Additional notes about this campaign..."
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($campaign_notes); ?></textarea>
                    <?php if (!empty($campaign['notes']) && json_decode($campaign['notes'], true) && isset(json_decode($campaign['notes'], true)['email_subject'])): ?>
                        <p class="text-xs text-blue-600 mt-1">
                            ℹ️ Email template is stored in notes. Edit it in the "Email & Send" section.
                        </p>
                    <?php else: ?>
                        <p class="text-xs text-gray-500 mt-1">General campaign notes. Email templates are managed separately in the Email & Send section.</p>
                    <?php endif; ?>
                </div>

                <!-- Campaign Info (Read-only) -->
                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                    <h3 class="text-sm font-semibold text-gray-700 mb-3">Campaign Information</h3>
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <span class="text-gray-600">Created:</span>
                            <span class="ml-2 text-gray-800"><?php echo date('M j, Y g:i A', strtotime($campaign['created_at'])); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-600">Last Updated:</span>
                            <span class="ml-2 text-gray-800"><?php echo date('M j, Y g:i A', strtotime($campaign['updated_at'])); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-600">Recipients:</span>
                            <span class="ml-2 text-gray-800"><?php echo number_format($campaign['recipient_count']); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-600">Status:</span>
                            <span class="ml-2 px-2 py-1 bg-gray-100 text-gray-800 rounded text-xs"><?php echo ucfirst($campaign['status']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <h3 class="text-sm font-semibold text-blue-800 mb-2">Quick Actions</h3>
                    <div class="flex flex-wrap gap-2">
                        <a href="campaign_create.php?step=2&campaign_id=<?php echo $campaign_id; ?>" 
                           class="text-sm text-blue-600 hover:text-blue-800 underline">
                            Manage Recipients →
                        </a>
                        <span class="text-blue-300">|</span>
                        <a href="campaign_questions.php?id=<?php echo $campaign_id; ?>" 
                           class="text-sm text-blue-600 hover:text-blue-800 underline">
                            Manage Questions →
                        </a>
                        <span class="text-blue-300">|</span>
                        <a href="campaign_email.php?id=<?php echo $campaign_id; ?>" 
                           class="text-sm text-blue-600 hover:text-blue-800 underline">
                            Email Template →
                        </a>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="flex items-center space-x-4 pt-6 border-t border-gray-200">
                    <button type="submit" 
                            class="bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                        Save Changes
                    </button>
                    <a href="campaign_view.php?id=<?php echo $campaign_id; ?>" 
                       class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                        Cancel
                    </a>
                    <a href="campaigns.php" 
                       class="text-gray-600 hover:text-gray-800 text-sm">
                        Back to All Campaigns
                    </a>
                </div>
            </form>
        </div>

        <!-- Warning for sent campaigns -->
        <?php if ($campaign['status'] !== 'draft'): ?>
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                <p class="text-yellow-800">
                    <strong>Note:</strong> This campaign has been sent. Only basic information can be edited. 
                    Recipients and questions cannot be modified after sending.
                </p>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="bg-red-50 border border-red-200 rounded-lg p-4">
            <p class="text-red-800">Campaign not found or cannot be edited.</p>
            <a href="campaigns.php" class="text-blue-600 hover:underline mt-2 inline-block">Back to Campaigns</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
