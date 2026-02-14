<?php
/**
 * Campaign Application - Personal Information
 * Step 3: Collect/update profile information
 */

session_start();
require_once __DIR__ . '/database/db_connection.php';
require_once __DIR__ . '/includes/respondent_auth.php';
require_once __DIR__ . '/includes/application_workflow.php';

// Require user to be logged in
requireRespondentLogin();

// Check if user completed eligibility
if (!isset($_SESSION['application_eligible'])) {
    header('Location: apply_eligibility.php');
    exit;
}

$error = '';
$success = '';

// Get current user data if logged in
$currentUser = getCurrentRespondent();
$formData = [];

if ($currentUser) {
    // Debug: Log the current user data
    error_log("Current user year_of_birth from database: " . ($currentUser['year_of_birth'] ?? 'NULL'));
    
    // Pre-fill form with existing data
    $formData = [
        'first_name' => $currentUser['first_name'] ?? '',
        'last_name' => $currentUser['last_name'] ?? '',
        'email' => $currentUser['email'] ?? '',
        'phone' => $currentUser['phone'] ?? '',
        'region' => $currentUser['region'] ?? '',
        'postcode' => $currentUser['postcode'] ?? '',
        'county' => $currentUser['county'] ?? '',
        'year_of_birth' => $currentUser['year_of_birth'] ?? '',
        'gender' => $currentUser['gender'] ?? '',
        'disability_status' => $currentUser['disability_status'] ?? '',
        'ethnic_background' => $currentUser['ethnic_background'] ?? '',
        'has_children' => $currentUser['has_children'] ?? false,
        'occupation' => $currentUser['occupation'] ?? '',
        'lgbtq_status' => $currentUser['lgbtq_status'] ?? ''
    ];
    
    // Debug: Log the form data
    error_log("Form data year_of_birth: " . ($formData['year_of_birth'] ?? 'NULL'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect form data
    $formData = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'region' => $_POST['region'] ?? '',
        'postcode' => trim($_POST['postcode'] ?? ''),
        'county' => trim($_POST['county'] ?? ''),
        'year_of_birth' => $_POST['year_of_birth'] ?? '',
        'gender' => $_POST['gender'] ?? '',
        'disability_status' => $_POST['disability_status'] ?? '',
        'ethnic_background' => trim($_POST['ethnic_background'] ?? ''),
        'has_children' => isset($_POST['has_children']),
        'occupation' => trim($_POST['occupation'] ?? ''),
        'lgbtq_status' => $_POST['lgbtq_status'] ?? ''
    ];
    
    // Basic validation
    if (empty($formData['first_name']) || empty($formData['last_name']) || empty($formData['email'])) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Store in session and proceed
        $_SESSION['application_profile'] = $formData;
        header('Location: apply_source.php');
        exit;
    }
}

// UK regions for dropdown
$ukRegions = [
    'East Midlands', 'East of England', 'London', 'North East', 'North West',
    'South East', 'South West', 'West Midlands', 'Yorkshire and the Humber',
    'Scotland', 'Wales', 'Northern Ireland'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Information - Application</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php renderApplicationWorkflow(3); ?>
    
    <div class="max-w-3xl mx-auto py-8 px-4">
        <!-- Profile Form -->
        <div class="bg-white rounded-lg shadow-sm p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-4">Personal Information</h1>
            
            <p class="text-gray-600 mb-6">
                The following contact information on this page will be stored on your personal profile and update your personal profile to allow us to send you tailored research invitation emails. We believe we have a responsibility to represent different audiences within our research, so with the following questions we use this to recruit people with a diverse mix of backgrounds.
            </p>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['debug'])): ?>
                <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-6">
                    <strong>Debug Info:</strong><br>
                    Current User Year of Birth: <?php echo htmlspecialchars($currentUser['year_of_birth'] ?? 'NULL'); ?><br>
                    Form Data Year of Birth: <?php echo htmlspecialchars($formData['year_of_birth'] ?? 'NULL'); ?><br>
                    Type: <?php echo gettype($formData['year_of_birth'] ?? null); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <!-- Basic Information -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">
                            First Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="first_name" name="first_name" required
                               value="<?php echo htmlspecialchars($formData['first_name'] ?? ''); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">
                            Last Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="last_name" name="last_name" required
                               value="<?php echo htmlspecialchars($formData['last_name'] ?? ''); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        Email Address <span class="text-red-500">*</span>
                    </label>
                    <input type="email" id="email" name="email" required
                           value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                    <input type="tel" id="phone" name="phone"
                           value="<?php echo htmlspecialchars($formData['phone'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <!-- Location -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="region" class="block text-sm font-medium text-gray-700 mb-2">Region</label>
                        <select id="region" name="region"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Region</option>
                            <?php foreach ($ukRegions as $region): ?>
                                <option value="<?php echo htmlspecialchars($region); ?>"
                                        <?php echo ($formData['region'] ?? '') === $region ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($region); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="postcode" class="block text-sm font-medium text-gray-700 mb-2">Postcode</label>
                        <input type="text" id="postcode" name="postcode"
                               value="<?php echo htmlspecialchars($formData['postcode'] ?? ''); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <!-- Demographics -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="year_of_birth" class="block text-sm font-medium text-gray-700 mb-2">Year of Birth</label>
                        <select id="year_of_birth" name="year_of_birth"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Year</option>
                            <?php for ($year = date('Y') - 18; $year >= date('Y') - 100; $year--): ?>
                                <option value="<?php echo $year; ?>"
                                        <?php echo (int)($formData['year_of_birth'] ?? 0) == $year ? 'selected' : ''; ?>>
                                    <?php echo $year; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="gender" class="block text-sm font-medium text-gray-700 mb-2">Gender</label>
                        <select id="gender" name="gender"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Gender</option>
                            <option value="male" <?php echo ($formData['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo ($formData['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo ($formData['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                            <option value="prefer_not_to_say" <?php echo ($formData['gender'] ?? '') === 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="occupation" class="block text-sm font-medium text-gray-700 mb-2">Occupation</label>
                    <input type="text" id="occupation" name="occupation"
                           value="<?php echo htmlspecialchars($formData['occupation'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <!-- Navigation -->
                <div class="flex justify-between items-center pt-6 border-t">
                    <a href="apply_eligibility.php" class="text-gray-600 hover:text-gray-800 font-medium">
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