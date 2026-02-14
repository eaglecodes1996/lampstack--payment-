<?php
/**
 * Campaign Application - Project Description Page
 * First step in the application process
 */

session_start();
require_once __DIR__ . '/database/db_connection.php';
require_once __DIR__ . '/includes/respondent_auth.php';
require_once __DIR__ . '/includes/application_workflow.php';

// Require user to be logged in
requireRespondentLogin();

// Get campaign ID from URL
$campaignId = $_GET['id'] ?? null;
if (!$campaignId) {
    header('Location: index.php');
    exit;
}

try {
    $db = getDB();
    
    // Get campaign details
    $stmt = $db->prepare("
        SELECT c.*, COUNT(cq.id) as question_count 
        FROM campaigns c 
        LEFT JOIN campaign_questions cq ON c.id = cq.campaign_id 
        WHERE c.id = ? AND c.status = 'active'
        GROUP BY c.id
    ");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch();
    
    if (!$campaign) {
        header('Location: index.php');
        exit;
    }
    
} catch (Exception $e) {
    error_log('Campaign fetch error: ' . $e->getMessage());
    header('Location: index.php');
    exit;
}

// Store campaign ID in session for the application flow
$_SESSION['application_campaign_id'] = $campaignId;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply - <?php echo htmlspecialchars($campaign['name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php renderApplicationWorkflow(1); ?>
    
    <div class="max-w-4xl mx-auto py-8 px-4">
        <!-- Header -->
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <div class="flex justify-between items-start">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($campaign['name']); ?></h1>
                    <p class="text-gray-600">Client: <?php echo htmlspecialchars($campaign['client_name']); ?></p>
                </div>
                <?php if (!empty($campaign['campaign_type'])): ?>
                    <span class="bg-green-100 text-green-800 text-xs font-semibold px-3 py-1 rounded-full">
                        <?php echo htmlspecialchars($campaign['campaign_type']); ?>
                    </span>
                <?php endif; ?>
            </div>
            
            <!-- Campaign Details -->
            <?php if (!empty($campaign['campaign_date']) || !empty($campaign['duration_minutes']) || !empty($campaign['payment_amount']) || !empty($campaign['location'])): ?>
                <div class="mt-4 pt-4 border-t border-gray-200">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <?php if (!empty($campaign['campaign_date'])): ?>
                            <div class="flex items-center text-sm text-gray-600">
                                <svg class="w-4 h-4 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                </svg>
                                <span><strong>Date:</strong> <?php echo date('d/m/Y', strtotime($campaign['campaign_date'])); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($campaign['duration_minutes'])): ?>
                            <div class="flex items-center text-sm text-gray-600">
                                <svg class="w-4 h-4 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span><strong>Duration:</strong> <?php echo $campaign['duration_minutes']; ?> minutes</span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($campaign['payment_amount'])): ?>
                            <div class="flex items-center text-sm text-green-600">
                                <svg class="w-4 h-4 mr-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                </svg>
                                <span><strong>Payment:</strong> £<?php echo number_format($campaign['payment_amount'], 0); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($campaign['location'])): ?>
                            <div class="flex items-center text-sm text-gray-600">
                                <svg class="w-4 h-4 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <span><strong>Location:</strong> <?php echo htmlspecialchars($campaign['location']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Project Description -->
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Project Description</h2>
            
            <div class="prose max-w-none">
                <?php 
                // Clean and format campaign notes
                $cleanNotes = '';
                if ($campaign['notes']) {
                    $notes = $campaign['notes'];
                    
                    // Check if notes contain JSON-like data or email template data
                    if (strpos($notes, '"email_subject"') !== false || strpos($notes, '"campaign_notes"') !== false) {
                        // Try to extract meaningful content from JSON-like structure
                        if (preg_match('/"campaign_notes":"([^"]*)"/', $notes, $matches)) {
                            $cleanNotes = $matches[1];
                        } else {
                            // If no campaign_notes found, use default description
                            $cleanNotes = '';
                        }
                    } else {
                        // Regular notes - clean up line breaks and formatting
                        $cleanNotes = $notes;
                    }
                    
                    // Clean up the notes
                    $cleanNotes = str_replace(['\\r\\n', '\\n', '\r\n', '\n'], ' ', $cleanNotes);
                    $cleanNotes = str_replace(['\\', '"'], '', $cleanNotes);
                    $cleanNotes = trim($cleanNotes);
                }
                ?>
                
                <?php if (!empty($cleanNotes)): ?>
                    <p class="text-gray-700 leading-relaxed mb-4"><?php echo htmlspecialchars($cleanNotes); ?></p>
                <?php endif; ?>
                
                <!-- Always show default description for better user experience -->
                <p class="text-gray-700 leading-relaxed mb-4">
                    We are conducting market research to better understand consumer preferences and behaviors. 
                    Your participation will help us gather valuable insights that will inform business decisions 
                    and product development.
                </p>
                
                <h3 class="text-lg font-medium text-gray-800 mb-2">What's involved:</h3>
                <ul class="list-disc list-inside text-gray-700 mb-4 space-y-1">
                    <li>Complete a brief screening questionnaire</li>
                    <li>Participate in research activities if selected</li>
                    <li>Receive compensation for your time</li>
                </ul>
                
                <h3 class="text-lg font-medium text-gray-800 mb-2">Time commitment:</h3>
                <p class="text-gray-700 mb-4">
                    The initial application takes approximately 5-10 minutes to complete.
                </p>
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                    <h3 class="text-lg font-medium text-blue-800 mb-2">Study Details</h3>
                    <ul class="text-blue-700 space-y-1">
                        <li><strong>Questions:</strong> <?php echo $campaign['question_count']; ?> screening questions</li>
                        <li><strong>Status:</strong> Currently recruiting participants</li>
                        <li><strong>Compensation:</strong> Details will be provided if selected</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <div class="bg-white rounded-lg shadow-sm p-6">
            <div class="flex justify-between items-center">
                <a href="index.php" class="text-gray-600 hover:text-gray-800 font-medium">
                    ← Back to Studies
                </a>
                
                <a href="apply_eligibility.php" 
                   class="bg-blue-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                    Next
                </a>
            </div>
        </div>
    </div>
</body>
</html>