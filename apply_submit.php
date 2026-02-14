<?php
/**
 * Campaign Application - Final Submission
 * Step 6: Check for duplicate and submit application
 */

session_start();
require_once __DIR__ . '/database/db_connection.php';
require_once __DIR__ . '/includes/respondent_auth.php';
require_once __DIR__ . '/includes/application_workflow.php';

// Require user to be logged in
requireRespondentLogin();

// Check if user completed all steps
if (!isset($_SESSION['application_consents']) || !isset($_SESSION['application_campaign_id'])) {
    header('Location: apply.php');
    exit;
}

$error = '';
$showModal = false;
$modalMessage = '';

try {
    $db = getDB();
    $campaignId = $_SESSION['application_campaign_id'];
    $profileData = $_SESSION['application_profile'];
    $source = $_SESSION['application_source'];
    $consents = $_SESSION['application_consents'];
    
    // Check if user is logged in
    $currentUser = getCurrentRespondent();
    $respondentId = null;
    
    if ($currentUser) {
        $respondentId = $currentUser['id'];
    } else {
        // Check if email already exists
        $stmt = $db->prepare("SELECT id FROM respondents WHERE email = ?");
        $stmt->execute([$profileData['email']]);
        $existingUser = $stmt->fetch();
        
        if ($existingUser) {
            $respondentId = $existingUser['id'];
        } else {
            // Create new respondent
            $stmt = $db->prepare("
                INSERT INTO respondents (
                    first_name, last_name, email, phone, region, postcode, county,
                    year_of_birth, gender, disability_status, ethnic_background,
                    has_children, occupation, lgbtq_status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $profileData['first_name'],
                $profileData['last_name'],
                $profileData['email'],
                $profileData['phone'],
                $profileData['region'],
                $profileData['postcode'],
                $profileData['county'],
                $profileData['year_of_birth'] ?: null,
                $profileData['gender'] ?: null,
                $profileData['disability_status'] ?: null,
                $profileData['ethnic_background'] ?: null,
                $profileData['has_children'] ? 1 : 0,
                $profileData['occupation'],
                $profileData['lgbtq_status'] ?: null
            ]);
            
            $respondentId = $db->lastInsertId();
        }
    }
    
    // Check if already applied to this campaign
    $stmt = $db->prepare("
        SELECT id FROM campaign_recipients 
        WHERE campaign_id = ? AND respondent_id = ?
    ");
    $stmt->execute([$campaignId, $respondentId]);
    $existingApplication = $stmt->fetch();
    
    if ($existingApplication) {
        // Show modal - already applied
        $showModal = true;
        $modalMessage = "Thank you for your time. Our system shows that you have already filled out this screener.";
    } else {
        // Process the application
        $db->beginTransaction();
        
        try {
            // Generate unique token for this application
            $token = bin2hex(random_bytes(32));
            
            // Insert campaign recipient
            $stmt = $db->prepare("
                INSERT INTO campaign_recipients (
                    campaign_id, respondent_id, token, created_at
                ) VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$campaignId, $respondentId, $token]);
            
            $recipientId = $db->lastInsertId();
            
            // Get campaign questions
            $stmt = $db->prepare("
                SELECT id, question_text, question_type 
                FROM campaign_questions 
                WHERE campaign_id = ? 
                ORDER BY display_order
            ");
            $stmt->execute([$campaignId]);
            $questions = $stmt->fetchAll();
            
            // Store application responses (source, consents, etc.)
            $applicationData = [
                'source' => $source,
                'consents' => $consents,
                'profile_updated' => true
            ];
            
            // For now, we'll store the application data as a JSON response to a meta question
            // In a real system, you might have specific tables for this
            
            $db->commit();
            
            // Clear session data
            unset($_SESSION['application_campaign_id']);
            unset($_SESSION['application_eligible']);
            unset($_SESSION['application_profile']);
            unset($_SESSION['application_source']);
            unset($_SESSION['application_consents']);
            
            // Redirect to success page
            header('Location: apply_success.php?token=' . $token);
            exit;
            
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }
    
} catch (Exception $e) {
    error_log('Application submission error: ' . $e->getMessage());
    $error = 'An error occurred while processing your application. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Application</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php renderApplicationWorkflow(6); ?>
    
    <div class="max-w-2xl mx-auto py-8 px-4">
        <?php if ($showModal): ?>
            <!-- Already Applied Modal -->
            <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
                <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
                    <div class="flex items-start p-6">
                        <div class="flex-shrink-0">
                            <div class="w-12 h-12 bg-orange-500 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4 flex-1">
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Already Applied</h3>
                            <p class="text-gray-600"><?php echo htmlspecialchars($modalMessage); ?></p>
                        </div>
                        <button onclick="closeModal()" class="ml-4 text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <div class="px-6 pb-6">
                        <button onclick="closeModal()" 
                                class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Data Protection Notice -->
        <div class="bg-white rounded-lg shadow-sm p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">Data Protection & Privacy</h1>
            
            <div class="prose max-w-none text-gray-700 space-y-4">
                <p>
                    We take your data protection very seriously and you can read more about this in our 
                    <a href="https://www.Sparrow Research Limitied-opinions.com/personal-information-policy/" 
                       class="text-blue-600 hover:text-blue-800 underline" target="_blank">
                        Personal Information Policy
                    </a>.
                </p>
                
                <p>
                    By proceeding with these contact and eligibility questions you are giving your consent for us 
                    to process your data in accordance with our policy, and also to receiving future invitations 
                    from Sparrow Research Limitied to suitable paid market research opportunities. You will be free to 
                    unsubscribe at any time.
                </p>
                
                <ul class="list-disc list-inside space-y-2">
                    <li>You have the right to withdraw consent at any stage of the research or thereafter</li>
                    <li>This research activity is being conducted in accordance with the Market Research Society 
                        Code of Conduct, and any information provided will be treated in accordance with data 
                        protection law</li>
                    <li>Solely for research purposes, we may request information that is considered special 
                        category data under data protection laws, including but not limited to data about your race, 
                        ethnicity, political opinions, religious or philosophical beliefs, trade union membership, 
                        genetic data, biometric data, health information, or sexual orientation.</li>
                </ul>
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mt-6">
                    <label class="flex items-start space-x-3">
                        <input type="checkbox" id="final_consent" required
                               class="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="text-blue-800 font-medium">
                            Yes, I consent to the data processing as described above
                        </span>
                    </label>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mt-6">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Navigation -->
            <div class="flex justify-between items-center pt-6 border-t mt-6">
                <a href="apply_consent.php" class="text-gray-600 hover:text-gray-800 font-medium">
                    ← Back
                </a>
                
                <button onclick="submitApplication()" 
                        class="bg-blue-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                    Submit Application
                </button>
            </div>
        </div>
    </div>

    <script>
        function closeModal() {
            window.location.href = 'index.php';
        }
        
        function submitApplication() {
            const consent = document.getElementById('final_consent');
            if (!consent.checked) {
                alert('Please confirm your consent to continue.');
                return;
            }
            
            // Submit the form (reload page to trigger PHP processing)
            window.location.reload();
        }
    </script>
</body>
</html>