<?php
/**
 * Campaign Application - Consent Page
 * Step 5: Data protection and consent
 */

session_start();
require_once __DIR__ . '/includes/respondent_auth.php';
require_once __DIR__ . '/includes/application_workflow.php';

// Require user to be logged in
requireRespondentLogin();

// Check if user completed source
if (!isset($_SESSION['application_source'])) {
    header('Location: apply_source.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $consents = $_POST['consent'] ?? [];
    
    // Check if at least one consent is given (instead of requiring all)
    if (empty($consents)) {
        $error = 'Please check at least one consent box to continue.';
    } else {
        // Store consents and proceed to final step
        $_SESSION['application_consents'] = $consents;
        header('Location: apply_submit.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consent - Application</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php renderApplicationWorkflow(5); ?>
    
    <div class="max-w-3xl mx-auto py-8 px-4">
        <!-- Consent Form -->
        <div class="bg-white rounded-lg shadow-sm p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">I consent to...</h1>
            
            <p class="text-blue-600 text-sm mb-6">* Please select at least one option that applies to your participation</p>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div class="space-y-4">
                    <label class="flex items-start space-x-3 p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="checkbox" name="consent[]" value="participate" 
                               class="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="text-gray-700">Participate in a 90-minute online focus group</span>
                    </label>
                    
                    <label class="flex items-start space-x-3 p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="checkbox" name="consent[]" value="payment_terms" 
                               class="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="text-gray-700">My incentive payment being based on full satisfactory completion of the research, and this may be subject to change if I do not fulfill the study requirements</span>
                    </label>
                    
                    <label class="flex items-start space-x-3 p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="checkbox" name="consent[]" value="data_sharing" 
                               class="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="text-gray-700">My details being shared with the research team for the purpose of the research</span>
                    </label>
                    
                    <label class="flex items-start space-x-3 p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="checkbox" name="consent[]" value="recordings" 
                               class="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="text-gray-700">Audio and/or video recordings from the research being shared internally with the sponsoring client/s for market research analysis purposes</span>
                    </label>
                    
                    <label class="flex items-start space-x-3 p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="checkbox" name="consent[]" value="observation" 
                               class="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="text-gray-700">Representative from the research agency and/or sponsoring client observing my session in real time</span>
                    </label>
                    
                    <label class="flex items-start space-x-3 p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="checkbox" name="consent[]" value="recontact" 
                               class="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="text-gray-700">Being re-contacted about this research should any follow up questions or research phases arise, and understand that I would be fairly reimbursed for any additional opportunities I may participate in</span>
                    </label>
                    
                    <label class="flex items-start space-x-3 p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="checkbox" name="consent[]" value="ai_analysis" 
                               class="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="text-gray-700">AI being used for the analysis of this research (including but not limited to quotes, transcripts, audio etc.)</span>
                    </label>
                </div>

                <!-- Navigation -->
                <div class="flex justify-between items-center pt-6 border-t">
                    <a href="apply_source.php" class="text-gray-600 hover:text-gray-800 font-medium">
                        ← Back
                    </a>
                    
                    <button type="submit" 
                            class="bg-blue-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                        Next
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>