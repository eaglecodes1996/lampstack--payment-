<?php
/**
 * Campaign Application - How did you hear about this study?
 * Step 4: Source tracking
 */

session_start();
require_once __DIR__ . '/includes/respondent_auth.php';
require_once __DIR__ . '/includes/application_workflow.php';

// Require user to be logged in
requireRespondentLogin();

// Check if user completed profile
if (!isset($_SESSION['application_profile'])) {
    header('Location: apply_profile.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $source = $_POST['source'] ?? '';
    
    if (empty($source)) {
        $error = 'Please select how you heard about this study.';
    } else {
        // Store source and proceed
        $_SESSION['application_source'] = $source;
        header('Location: apply_consent.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>How did you hear about this study? - Application</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php renderApplicationWorkflow(4); ?>
    
    <div class="max-w-2xl mx-auto py-8 px-4">
        <!-- Source Form -->
        <div class="bg-white rounded-lg shadow-sm p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">How did you hear about this study?</h1>
            
            <p class="text-red-600 text-sm mb-6">* Required field</p>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div class="space-y-3">
                    <label class="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="source" value="email_invitation" 
                               class="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500">
                        <span class="text-gray-700">Email invitation from Sparrow Research Limitied</span>
                    </label>
                    
                    <label class="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="source" value="facebook" 
                               class="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500">
                        <span class="text-gray-700">Facebook</span>
                    </label>
                    
                    <label class="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="source" value="instagram" 
                               class="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500">
                        <span class="text-gray-700">Instagram</span>
                    </label>
                    
                    <label class="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="source" value="twitter" 
                               class="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500">
                        <span class="text-gray-700">Twitter</span>
                    </label>
                    
                    <label class="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="source" value="Sparrow Research Limitied_project_page" 
                               class="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500">
                        <span class="text-gray-700">Sparrow Research Limitied Project Page</span>
                    </label>
                    
                    <label class="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="source" value="referred_by_someone" 
                               class="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500">
                        <span class="text-gray-700">Referred by someone</span>
                    </label>
                    
                    <label class="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="source" value="other" 
                               class="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500">
                        <span class="text-gray-700">Other</span>
                    </label>
                </div>

                <!-- Navigation -->
                <div class="flex justify-between items-center pt-6 border-t">
                    <a href="apply_profile.php" class="text-gray-600 hover:text-gray-800 font-medium">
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