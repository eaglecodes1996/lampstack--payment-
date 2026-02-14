<?php
/**
 * Application Success Page
 */

session_start();
require_once __DIR__ . '/includes/respondent_auth.php';

// Require user to be logged in
requireRespondentLogin();

$token = $_GET['token'] ?? '';
if (empty($token)) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Submitted Successfully</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="max-w-2xl mx-auto py-16 px-4">
        <div class="bg-white rounded-lg shadow-sm p-8 text-center">
            <!-- Success Icon -->
            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
            
            <h1 class="text-3xl font-bold text-gray-800 mb-4">Application Submitted Successfully!</h1>
            
            <p class="text-gray-600 mb-6 leading-relaxed">
                Thank you for your interest in participating in our research study. Your application has been 
                received and is being reviewed by our research team.
            </p>
            
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-8">
                <h2 class="text-lg font-semibold text-blue-800 mb-3">What happens next?</h2>
                <ul class="text-blue-700 text-left space-y-2">
                    <li class="flex items-start">
                        <span class="text-blue-500 mr-2">•</span>
                        Our team will review your application within 2-3 business days
                    </li>
                    <li class="flex items-start">
                        <span class="text-blue-500 mr-2">•</span>
                        If selected, you will receive an email with further details
                    </li>
                    <li class="flex items-start">
                        <span class="text-blue-500 mr-2">•</span>
                        Please check your email regularly, including your spam folder
                    </li>
                    <li class="flex items-start">
                        <span class="text-blue-500 mr-2">•</span>
                        You may be contacted for additional screening questions
                    </li>
                </ul>
            </div>
            
            <div class="text-sm text-gray-500 mb-8">
                <p>Application Reference: <code class="bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars(substr($token, 0, 8)); ?></code></p>
            </div>
            
            <div class="space-y-4">
                <a href="index.php" 
                   class="inline-block bg-blue-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                    View More Studies
                </a>
                
                <div>
                    <a href="profile.php" class="text-blue-600 hover:text-blue-800 font-medium">
                        Update Your Profile
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Additional Information -->
        <div class="bg-white rounded-lg shadow-sm p-6 mt-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Important Information</h3>
            
            <div class="text-gray-600 space-y-3 text-sm">
                <p>
                    <strong>Selection Process:</strong> Not all applicants will be selected for participation. 
                    Selection is based on research requirements and demographic criteria.
                </p>
                
                <p>
                    <strong>Contact Information:</strong> Please ensure your contact details are up to date. 
                    You can update your profile at any time through your account.
                </p>
                
                <p>
                    <strong>Privacy:</strong> Your personal information is protected in accordance with our 
                    privacy policy and will only be used for research purposes.
                </p>
            </div>
        </div>
    </div>
</body>
</html>