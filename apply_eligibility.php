<?php
/**
 * Campaign Application - Eligibility Check
 * Step 2: Basic eligibility confirmation
 */

session_start();
require_once __DIR__ . '/database/db_connection.php';
require_once __DIR__ . '/includes/respondent_auth.php';
require_once __DIR__ . '/includes/application_workflow.php';

// Require user to be logged in
requireRespondentLogin();

// Check if campaign ID is in session
if (!isset($_SESSION['application_campaign_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $eligible = isset($_POST['eligible']) && $_POST['eligible'] === 'yes';
    
    if (!$eligible) {
        $error = 'You must confirm your eligibility to continue.';
    } else {
        // Store eligibility confirmation and proceed
        $_SESSION['application_eligible'] = true;
        header('Location: apply_profile.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eligibility Check - Application</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php renderApplicationWorkflow(2); ?>
    
    <div class="max-w-2xl mx-auto py-8 px-4">
        <!-- Eligibility Form -->
        <div class="bg-white rounded-lg shadow-sm p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">Eligibility Confirmation</h1>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                    <h2 class="text-lg font-semibold text-blue-800 mb-4">Before we continue...</h2>
                    <p class="text-blue-700 mb-4">
                        Please confirm that you meet the basic eligibility requirements for this study:
                    </p>
                    
                    <ul class="list-disc list-inside text-blue-700 space-y-2 mb-6">
                        <li>You are 18 years of age or older</li>
                        <li>You are a UK resident</li>
                        <li>You are willing to participate in market research</li>
                        <li>You have not participated in similar research in the past 6 months</li>
                    </ul>
                    
                    <div class="flex items-start space-x-3">
                        <input type="checkbox" 
                               id="eligible" 
                               name="eligible" 
                               value="yes"
                               class="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                               required>
                        <label for="eligible" class="text-blue-800 font-medium">
                            Yes, I confirm that I meet all the eligibility requirements listed above
                        </label>
                    </div>
                </div>

                <!-- Navigation -->
                <div class="flex justify-between items-center pt-4">
                    <a href="apply.php" class="text-gray-600 hover:text-gray-800 font-medium">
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