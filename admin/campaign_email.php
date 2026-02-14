<?php
/**
 * Campaign Email Templates & Sending
 * Day 10: Email templates and bulk sending
 */

$pageTitle = 'Campaign Email';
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
    
    // Get recipients count
    $recipientStmt = $db->prepare("SELECT COUNT(*) as count FROM campaign_recipients WHERE campaign_id = ?");
    $recipientStmt->execute([$campaign_id]);
    $recipient_count = $recipientStmt->fetch()['count'];
    
    // Get email template (stored in campaign notes or separate field - using notes for now)
    $email_subject = '';
    $email_body = '';
    
    // Handle template save
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_template') {
        $email_subject = trim($_POST['email_subject'] ?? '');
        $email_body = trim($_POST['email_body'] ?? '');
        
        if (empty($email_subject)) {
            $error = 'Email subject is required';
        } elseif (empty($email_body)) {
            $error = 'Email body is required';
        } else {
            // Store template in campaign notes as JSON
            // Preserve existing campaign_notes if they exist
            $current_notes = $campaign['notes'] ?? '';
            $existing_data = json_decode($current_notes, true);
            
            $template_data = [
                'email_subject' => $email_subject,
                'email_body' => $email_body
            ];
            
            // Preserve campaign_notes if it exists
            if ($existing_data && isset($existing_data['campaign_notes'])) {
                $template_data['campaign_notes'] = $existing_data['campaign_notes'];
            }
            
            $notes = json_encode($template_data);
            
            $updateStmt = $db->prepare("UPDATE campaigns SET notes = ? WHERE id = ?");
            $updateStmt->execute([$notes, $campaign_id]);
            
            $success = 'Email template saved successfully!';
            
            // Refresh campaign
            $campaignStmt->execute([$campaign_id]);
            $campaign = $campaignStmt->fetch();
        }
    }
    
    // Handle email sending
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_emails') {
        // Get template
        $template_data = json_decode($campaign['notes'], true);
        if (!$template_data || empty($template_data['email_subject']) || empty($template_data['email_body'])) {
            $error = 'Please save email template first before sending';
        } else {
            // Get recipients who haven't been sent email yet
            $recipientsStmt = $db->prepare("
                SELECT cr.id, cr.token, r.email, r.first_name, r.last_name
                FROM campaign_recipients cr
                JOIN respondents r ON cr.respondent_id = r.id
                WHERE cr.campaign_id = ? AND cr.email_sent = 0
                LIMIT 50
            ");
            $recipientsStmt->execute([$campaign_id]);
            $recipients = $recipientsStmt->fetchAll();
            
            if (empty($recipients)) {
                $error = 'No recipients to send to (all emails already sent)';
            } else {
                $sent_count = 0;
                $failed_count = 0;
                
                foreach ($recipients as $recipient) {
                    try {
                        // Personalize email
                        $subject = str_replace(['{name}', '{first_name}'], [$recipient['first_name'], $recipient['first_name']], $template_data['email_subject']);
                        $body = str_replace(['{name}', '{first_name}'], [$recipient['first_name'], $recipient['first_name']], $template_data['email_body']);
                        
                        // Generate campaign link
                        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
                        $host = $_SERVER['HTTP_HOST'];
                        $base_path = dirname(dirname($_SERVER['SCRIPT_NAME']));
                        $campaign_link = $protocol . '://' . $host . $base_path . '/campaign.php?token=' . $recipient['token'];
                        $body = str_replace('{campaign_link}', $campaign_link, $body);
                        
                        // Send email using EmailSender class
                        require_once __DIR__ . '/../includes/email.php';
                        $emailSender = new EmailSender('mail', [
                            'from_email' => 'noreply@sparrowresearchlimited.co.uk',
                            'from_name' => 'Sparrow Research Limited'
                        ]);
                        
                        $mail_sent = $emailSender->send($recipient['email'], $subject, $body);
                        
                        if ($mail_sent) {
                            // Update recipient record
                            $updateStmt = $db->prepare("
                                UPDATE campaign_recipients 
                                SET email_sent = 1, email_sent_at = NOW() 
                                WHERE id = ?
                            ");
                            $updateStmt->execute([$recipient['id']]);
                            $sent_count++;
                        } else {
                            $failed_count++;
                        }
                        
                        // Rate limiting - wait 1 second between emails
                        sleep(1);
                        
                    } catch (Exception $e) {
                        error_log('Email send error: ' . $e->getMessage());
                        $failed_count++;
                    }
                }
                
                // Update campaign status
                if ($sent_count > 0) {
                    $updateCampaignStmt = $db->prepare("
                        UPDATE campaigns 
                        SET status = 'sent', sent_at = NOW() 
                        WHERE id = ?
                    ");
                    $updateCampaignStmt->execute([$campaign_id]);
                }
                
                $success = "Sent $sent_count email(s). " . ($failed_count > 0 ? "$failed_count failed." : "");
            }
        }
    }
    
    // Parse template from notes if exists
    if (!empty($campaign['notes'])) {
        $template_data = json_decode($campaign['notes'], true);
        if ($template_data && isset($template_data['email_subject'])) {
            $email_subject = $template_data['email_subject'];
            $email_body = $template_data['email_body'];
        }
    }
    
    // Default template if none exists
    if (empty($email_subject)) {
        $email_subject = 'Invitation to participate in ' . htmlspecialchars($campaign['name']);
    }
    if (empty($email_body)) {
        $email_body = "Dear {first_name},\n\n";
        $email_body .= "You have been invited to participate in a market research study.\n\n";
        $email_body .= "Campaign: " . htmlspecialchars($campaign['name']) . "\n";
        $email_body .= "Client: " . htmlspecialchars($campaign['client_name']) . "\n\n";
        $email_body .= "To participate, please click the link below:\n";
        $email_body .= "{campaign_link}\n\n";
        $email_body .= "Thank you for your interest!\n\n";
        $email_body .= "Sparrow Research Limited";
    }
    
    // Get sending statistics
    $statsStmt = $db->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(email_sent) as sent,
            SUM(responded) as responded
        FROM campaign_recipients
        WHERE campaign_id = ?
    ");
    $statsStmt->execute([$campaign_id]);
    $stats = $statsStmt->fetch();
    
} catch (Exception $e) {
    $error = 'Error: ' . $e->getMessage();
    error_log('Campaign email error: ' . $e->getMessage());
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

    <!-- Header -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-2">Email Template & Sending</h2>
        <p class="text-gray-600">Campaign: <?php echo htmlspecialchars($campaign['name']); ?></p>
        <div class="mt-4 grid grid-cols-3 gap-4 text-sm">
            <div>
                <span class="text-gray-600">Total Recipients:</span>
                <span class="font-semibold ml-2"><?php echo number_format($stats['total'] ?? 0); ?></span>
            </div>
            <div>
                <span class="text-gray-600">Emails Sent:</span>
                <span class="font-semibold ml-2 text-green-600"><?php echo number_format($stats['sent'] ?? 0); ?></span>
            </div>
            <div>
                <span class="text-gray-600">Responses:</span>
                <span class="font-semibold ml-2 text-blue-600"><?php echo number_format($stats['responded'] ?? 0); ?></span>
            </div>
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

    <!-- Email Template Form -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Email Template</h3>
        
        <form method="POST" action="campaign_email.php?id=<?php echo $campaign_id; ?>" class="space-y-6">
            <input type="hidden" name="action" value="save_template">
            
            <div>
                <label for="email_subject" class="block text-sm font-medium text-gray-700 mb-2">Email Subject *</label>
                <input type="text" id="email_subject" name="email_subject" required
                       value="<?php echo htmlspecialchars($email_subject); ?>"
                       placeholder="e.g., Invitation to participate in {campaign_name}"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <p class="text-xs text-gray-500 mt-1">Available variables: {name}, {first_name}</p>
            </div>
            
            <div>
                <label for="email_body" class="block text-sm font-medium text-gray-700 mb-2">Email Body *</label>
                <textarea id="email_body" name="email_body" required rows="12"
                          placeholder="Enter your email message here. HTML is supported."
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($email_body); ?></textarea>
                <p class="text-xs text-gray-500 mt-1">
                    Available variables: {name}, {first_name}, {campaign_link}. HTML formatting is supported.
                </p>
            </div>
            
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <h4 class="font-semibold text-blue-800 mb-2">Template Variables:</h4>
                <ul class="text-sm text-blue-700 space-y-1 list-disc list-inside">
                    <li><code>{name}</code> or <code>{first_name}</code> - Respondent's first name</li>
                    <li><code>{campaign_link}</code> - Unique link to campaign page (automatically generated)</li>
                </ul>
            </div>
            
            <button type="submit" 
                    class="bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                Save Template
            </button>
        </form>
    </div>

    <!-- Preview -->
    <?php if (!empty($email_subject) && !empty($email_body)): ?>
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Preview</h3>
            <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                <div class="mb-2">
                    <strong>Subject:</strong> 
                    <span class="text-gray-700"><?php echo htmlspecialchars(str_replace(['{name}', '{first_name}'], 'John', $email_subject)); ?></span>
                </div>
                <div class="border-t border-gray-300 pt-4 mt-4">
                    <strong>Body:</strong>
                    <div class="mt-2 text-gray-700 whitespace-pre-wrap border border-gray-200 bg-white p-4 rounded">
                        <?php 
                        $preview_body = str_replace(['{name}', '{first_name}'], 'John', $email_body);
                        $preview_body = str_replace('{campaign_link}', 'https://example.com/campaign.php?token=abc123', $preview_body);
                        // Support HTML in preview
                        echo nl2br(htmlspecialchars($preview_body)); 
                        ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Send Emails -->
    <?php if (!empty($email_subject) && !empty($email_body) && $recipient_count > 0): ?>
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Send Campaign Emails</h3>
            
            <?php
            $pendingStmt = $db->prepare("SELECT COUNT(*) as count FROM campaign_recipients WHERE campaign_id = ? AND email_sent = 0");
            $pendingStmt->execute([$campaign_id]);
            $pending_count = $pendingStmt->fetch()['count'];
            ?>
            
            <div class="mb-6">
                <p class="text-gray-700 mb-2">
                    <strong>Pending:</strong> <?php echo number_format($pending_count); ?> email(s) to send
                </p>
                <p class="text-sm text-gray-600">
                    Emails will be sent in batches of 50 with 1 second delay between each email to prevent rate limiting.
                </p>
            </div>
            
            <?php if ($pending_count > 0): ?>
                <form method="POST" action="campaign_email.php?id=<?php echo $campaign_id; ?>" 
                      onsubmit="return confirm('Send emails to <?php echo $pending_count; ?> recipient(s)? This action cannot be undone.');">
                    <input type="hidden" name="action" value="send_emails">
                    <button type="submit" 
                            class="bg-green-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-green-700 transition">
                        Send Emails (<?php echo min(50, $pending_count); ?> in this batch)
                    </button>
                </form>
            <?php else: ?>
                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <p class="text-green-800">
                        <strong>✓ All emails sent!</strong> All recipients have been sent campaign invitations.
                    </p>
                </div>
            <?php endif; ?>
        </div>
    <?php elseif ($recipient_count === 0): ?>
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
            <p class="text-yellow-800">
                <strong>No recipients:</strong> Add recipients to the campaign before sending emails.
            </p>
            <a href="campaign_create.php?step=2&campaign_id=<?php echo $campaign_id; ?>" 
               class="text-blue-600 hover:underline mt-2 inline-block">
                Add Recipients →
            </a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
