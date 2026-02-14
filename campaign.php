<?php
/**
 * Respondent Campaign Page
 * Day 11: Token-based landing page for campaign participation
 */

require_once __DIR__ . '/database/db_connection.php';

$token = trim($_GET['token'] ?? '');
$success = '';
$error = '';

if (empty($token)) {
    die('Invalid campaign link. Please check your email for the correct link.');
}

try {
    $db = getDB();
    
    // Get campaign recipient by token
    $stmt = $db->prepare("
        SELECT cr.*, c.name as campaign_name, c.client_name, c.notes as campaign_notes,
               r.id as respondent_id, r.first_name, r.last_name, r.email, r.phone, 
               r.region, r.postcode, r.county, r.occupation, r.children_birth_years
        FROM campaign_recipients cr
        JOIN campaigns c ON cr.campaign_id = c.id
        JOIN respondents r ON cr.respondent_id = r.id
        WHERE cr.token = ?
    ");
    $stmt->execute([$token]);
    $campaign_recipient = $stmt->fetch();
    
    if (!$campaign_recipient) {
        die('Invalid campaign link. This link may have expired or is incorrect.');
    }
    
    $campaign_id = $campaign_recipient['campaign_id'];
    
    // Get campaign questions
    $questionsStmt = $db->prepare("
        SELECT * FROM campaign_questions 
        WHERE campaign_id = ? 
        ORDER BY display_order ASC
    ");
    $questionsStmt->execute([$campaign_id]);
    $questions = $questionsStmt->fetchAll();
    
    // Parse options for single choice questions
    foreach ($questions as &$q) {
        if (!empty($q['options'])) {
            $q['options_array'] = json_decode($q['options'], true);
        }
    }
    unset($q);
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'opt_in' || $action === 'decline') {
            // Update opt-in status
            $opted_in = ($action === 'opt_in') ? 1 : 0;
            $updateStmt = $db->prepare("
                UPDATE campaign_recipients 
                SET opted_in = ?, responded = 1, responded_at = NOW()
                WHERE token = ?
            ");
            $updateStmt->execute([$opted_in, $token]);
            
            if ($action === 'opt_in') {
                // Save responses to questions
                foreach ($questions as $question) {
                    $response_key = 'question_' . $question['id'];
                    if (isset($_POST[$response_key])) {
                        $response_value = $_POST[$response_key];
                        
                        // Store response
                        $responseStmt = $db->prepare("
                            INSERT INTO campaign_responses (campaign_recipient_id, question_id, response_value)
                            VALUES (?, ?, ?)
                            ON DUPLICATE KEY UPDATE response_value = ?
                        ");
                        $response_json = json_encode(['value' => $response_value]);
                        $responseStmt->execute([
                            $campaign_recipient['id'],
                            $question['id'],
                            $response_json,
                            $response_json
                        ]);
                    }
                }
                
                // Update respondent details if provided
                if (isset($_POST['update_details']) && $_POST['update_details'] === '1') {
                    $updateFields = [];
                    $updateParams = [];
                    
                    if (!empty($_POST['phone'])) {
                        $updateFields[] = "phone = ?";
                        $updateParams[] = trim($_POST['phone']);
                    }
                    if (!empty($_POST['region'])) {
                        $updateFields[] = "region = ?";
                        $updateParams[] = $_POST['region'];
                    }
                    if (!empty($_POST['postcode'])) {
                        $updateFields[] = "postcode = ?";
                        $updateParams[] = strtoupper(trim($_POST['postcode']));
                    }
                    if (!empty($_POST['county'])) {
                        $updateFields[] = "county = ?";
                        $updateParams[] = trim($_POST['county']);
                    }
                    if (!empty($_POST['occupation'])) {
                        $updateFields[] = "occupation = ?";
                        $updateParams[] = $_POST['occupation'];
                    }
                    if (!empty($_POST['children_birth_years'])) {
                        $years = array_filter(array_map('trim', explode(',', $_POST['children_birth_years'])));
                        $years = array_map('intval', $years);
                        $years = array_filter($years, function($y) {
                            return $y >= 1900 && $y <= date('Y');
                        });
                        if (!empty($years)) {
                            $updateFields[] = "children_birth_years = ?";
                            $updateParams[] = json_encode(array_values($years));
                            $updateFields[] = "has_children = 1";
                        }
                    }
                    
                    if (!empty($updateFields)) {
                        $updateFields[] = "updated_at = NOW()";
                        $updateParams[] = $campaign_recipient['respondent_id'];
                        
                        $updateRespondentStmt = $db->prepare("
                            UPDATE respondents 
                            SET " . implode(', ', $updateFields) . "
                            WHERE id = ?
                        ");
                        $updateRespondentStmt->execute($updateParams);
                    }
                }
                
                $success = 'Thank you for participating! Your responses have been recorded.';
            } else {
                $success = 'Thank you for letting us know. You have been removed from this campaign.';
            }
            
            // Refresh data
            $stmt->execute([$token]);
            $campaign_recipient = $stmt->fetch();
        }
    }
    
    // Check if already responded
    $already_responded = $campaign_recipient['responded'] == 1;
    $opted_in_status = $campaign_recipient['opted_in'];
    
    // Parse children years for display
    $children_years_display = '';
    if (!empty($campaign_recipient['children_birth_years'])) {
        $years = json_decode($campaign_recipient['children_birth_years'], true);
        if (is_array($years)) {
            $children_years_display = implode(', ', $years);
        }
    }
    
} catch (Exception $e) {
    $error = 'An error occurred. Please try again later.';
    error_log('Campaign page error: ' . $e->getMessage());
    $campaign_recipient = null;
    $questions = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campaign Invitation - Sparrow Research Limited</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php if ($campaign_recipient): ?>
        <!-- Header -->
        <header class="bg-white shadow-sm">
            <nav class="container mx-auto px-4 py-4">
                <div class="text-2xl font-bold text-blue-600">Sparrow Research Limited</div>
            </nav>
        </header>

        <div class="container mx-auto px-4 py-12 max-w-3xl">
            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <strong>Success!</strong> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Campaign Info -->
            <div class="bg-white rounded-lg shadow-md p-8 mb-6">
                <h1 class="text-3xl font-bold text-gray-800 mb-4"><?php echo htmlspecialchars($campaign_recipient['campaign_name']); ?></h1>
                <p class="text-gray-600 mb-2"><strong>Client:</strong> <?php echo htmlspecialchars($campaign_recipient['client_name']); ?></p>
                <p class="text-gray-700">Hello <?php echo htmlspecialchars($campaign_recipient['first_name']); ?>,</p>
                <p class="text-gray-600 mt-4">You have been invited to participate in this market research study. Please review the information below and let us know if you'd like to participate.</p>
                <p class="text-sm text-gray-500 mt-4">
                    <strong>Important:</strong> To become a respondent with Sparrow Research Limited, you must not be registered with any other market research company in Nottingham or the surrounding area. Multi-registered respondents will be immediately removed from all databases in the area.
                </p>
            </div>

            <?php if ($already_responded): ?>
                <!-- Already Responded -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                    <h2 class="text-xl font-semibold text-blue-800 mb-2">You've Already Responded</h2>
                    <p class="text-blue-700">
                        <?php if ($opted_in_status === 1): ?>
                            Thank you for opting in! Your responses have been recorded.
                        <?php elseif ($opted_in_status === 0): ?>
                            You have declined to participate in this campaign.
                        <?php else: ?>
                            Your response has been recorded.
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <!-- Participation Form -->
                <form method="POST" action="campaign.php?token=<?php echo urlencode($token); ?>" class="space-y-6">
                    <!-- Opt In/Decline -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Would you like to participate?</h2>
                        <div class="flex flex-col sm:flex-row gap-4">
                            <label class="flex-1 border-2 border-green-200 rounded-lg p-4 cursor-pointer hover:bg-green-50 transition">
                                <input type="radio" name="action" value="opt_in" required class="mr-3">
                                <div>
                                    <div class="font-semibold text-green-700">Yes, I'd like to participate</div>
                                    <div class="text-sm text-gray-600 mt-1">I'm interested in taking part in this research</div>
                                </div>
                            </label>
                            <label class="flex-1 border-2 border-red-200 rounded-lg p-4 cursor-pointer hover:bg-red-50 transition">
                                <input type="radio" name="action" value="decline" required class="mr-3">
                                <div>
                                    <div class="font-semibold text-red-700">No, thank you</div>
                                    <div class="text-sm text-gray-600 mt-1">I'm not interested at this time</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Questions (shown only if opt in selected) -->
                    <div id="questions_section" class="bg-white rounded-lg shadow-md p-6" style="display: none;">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Campaign Questions</h2>
                        <p class="text-sm text-gray-600 mb-6">Please answer the following questions:</p>
                        
                        <?php if (empty($questions)): ?>
                            <p class="text-gray-500 italic">No questions for this campaign.</p>
                        <?php else: ?>
                            <div class="space-y-6">
                                <?php foreach ($questions as $q): ?>
                                    <div class="border-b border-gray-200 pb-6 last:border-0">
                                        <label class="block text-sm font-medium text-gray-700 mb-3">
                                            <?php echo htmlspecialchars($q['question_text']); ?>
                                            <?php if ($q['is_required']): ?>
                                                <span class="text-red-500">*</span>
                                            <?php endif; ?>
                                        </label>
                                        
                                        <?php if ($q['question_type'] === 'yes_no'): ?>
                                            <div class="flex space-x-6">
                                                <label class="flex items-center">
                                                    <input type="radio" name="question_<?php echo $q['id']; ?>" value="yes" 
                                                           <?php echo $q['is_required'] ? 'required' : ''; ?> class="mr-2">
                                                    <span>Yes</span>
                                                </label>
                                                <label class="flex items-center">
                                                    <input type="radio" name="question_<?php echo $q['id']; ?>" value="no" 
                                                           <?php echo $q['is_required'] ? 'required' : ''; ?> class="mr-2">
                                                    <span>No</span>
                                                </label>
                                            </div>
                                        
                                        <?php elseif ($q['question_type'] === 'single_choice'): ?>
                                            <div class="space-y-2">
                                                <?php foreach ($q['options_array'] as $option): ?>
                                                    <label class="flex items-center">
                                                        <input type="radio" name="question_<?php echo $q['id']; ?>" 
                                                               value="<?php echo htmlspecialchars($option); ?>"
                                                               <?php echo $q['is_required'] ? 'required' : ''; ?> class="mr-2">
                                                        <span><?php echo htmlspecialchars($option); ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        
                                        <?php elseif ($q['question_type'] === 'short_text'): ?>
                                            <textarea name="question_<?php echo $q['id']; ?>" 
                                                      <?php echo $q['is_required'] ? 'required' : ''; ?>
                                                      rows="3"
                                                      placeholder="Enter your answer..."
                                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Update Details (optional) -->
                    <div id="update_details_section" class="bg-white rounded-lg shadow-md p-6" style="display: none;">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Update Your Details (Optional)</h2>
                        <p class="text-sm text-gray-600 mb-4">Help us keep your information up to date:</p>
                        
                        <input type="hidden" name="update_details" value="1">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                                <input type="tel" name="phone" 
                                       value="<?php echo htmlspecialchars($campaign_recipient['phone']); ?>"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Region</label>
                                <select name="region" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">Keep current</option>
                                    <option value="East Midlands" <?php echo $campaign_recipient['region'] === 'East Midlands' ? 'selected' : ''; ?>>East Midlands</option>
                                    <option value="East of England" <?php echo $campaign_recipient['region'] === 'East of England' ? 'selected' : ''; ?>>East of England</option>
                                    <option value="London" <?php echo $campaign_recipient['region'] === 'London' ? 'selected' : ''; ?>>London</option>
                                    <option value="North East" <?php echo $campaign_recipient['region'] === 'North East' ? 'selected' : ''; ?>>North East</option>
                                    <option value="North West" <?php echo $campaign_recipient['region'] === 'North West' ? 'selected' : ''; ?>>North West</option>
                                    <option value="Northern Ireland" <?php echo $campaign_recipient['region'] === 'Northern Ireland' ? 'selected' : ''; ?>>Northern Ireland</option>
                                    <option value="Scotland" <?php echo $campaign_recipient['region'] === 'Scotland' ? 'selected' : ''; ?>>Scotland</option>
                                    <option value="South East" <?php echo $campaign_recipient['region'] === 'South East' ? 'selected' : ''; ?>>South East</option>
                                    <option value="South West" <?php echo $campaign_recipient['region'] === 'South West' ? 'selected' : ''; ?>>South West</option>
                                    <option value="Wales" <?php echo $campaign_recipient['region'] === 'Wales' ? 'selected' : ''; ?>>Wales</option>
                                    <option value="West Midlands" <?php echo $campaign_recipient['region'] === 'West Midlands' ? 'selected' : ''; ?>>West Midlands</option>
                                    <option value="Yorkshire and the Humber" <?php echo $campaign_recipient['region'] === 'Yorkshire and the Humber' ? 'selected' : ''; ?>>Yorkshire and the Humber</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Postcode</label>
                                <input type="text" name="postcode" 
                                       value="<?php echo htmlspecialchars($campaign_recipient['postcode']); ?>"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">County</label>
                                <input type="text" name="county" 
                                       value="<?php echo htmlspecialchars($campaign_recipient['county'] ?? ''); ?>"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Occupation</label>
                                <select name="occupation" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">Keep current</option>
                                    <?php
                                    $occupations = [
                                        'Administrative/Clerical', 'Architecture/Engineering', 'Arts/Entertainment',
                                        'Business/Finance', 'Construction', 'Education', 'Healthcare',
                                        'Hospitality/Tourism', 'IT/Technology', 'Legal', 'Manufacturing',
                                        'Marketing/Advertising', 'Media/Journalism', 'Public Sector',
                                        'Retail', 'Retired', 'Student', 'Transport/Logistics', 'Unemployed', 'Other'
                                    ];
                                    foreach ($occupations as $occ) {
                                        $selected = $campaign_recipient['occupation'] === $occ ? 'selected' : '';
                                        echo "<option value=\"$occ\" $selected>$occ</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Children's Birth Years</label>
                                <input type="text" name="children_birth_years" 
                                       value="<?php echo htmlspecialchars($children_years_display); ?>"
                                       placeholder="e.g., 2010, 2012, 2015"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <p class="text-xs text-gray-500 mt-1">Comma-separated birth years</p>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <button type="submit" 
                                class="w-full bg-blue-600 text-white px-6 py-4 rounded-lg font-semibold hover:bg-blue-700 transition text-lg">
                            Submit Response
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <footer class="bg-gray-800 text-gray-300 py-8 mt-12">
            <div class="container mx-auto px-4 text-center">
                <p>&copy; 2010-<?php echo date('Y'); ?> Sparrow Research Limited. All Rights Reserved.</p>
                <p class="text-sm mt-2">GDPR Compliant | Your data is secure</p>
            </div>
        </footer>

        <script>
        // Show/hide questions and update sections based on opt-in selection
        document.querySelectorAll('input[name="action"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const questionsSection = document.getElementById('questions_section');
                const updateSection = document.getElementById('update_details_section');
                
                if (this.value === 'opt_in') {
                    questionsSection.style.display = 'block';
                    updateSection.style.display = 'block';
                } else {
                    questionsSection.style.display = 'none';
                    updateSection.style.display = 'none';
                }
            });
        });
        </script>
    <?php else: ?>
        <!-- Error State -->
        <div class="container mx-auto px-4 py-12 max-w-2xl text-center">
            <div class="bg-white rounded-lg shadow-md p-8">
                <h1 class="text-2xl font-bold text-gray-800 mb-4">Invalid Campaign Link</h1>
                <p class="text-gray-600">This campaign link is invalid or has expired.</p>
                <a href="index.php" class="mt-6 inline-block text-blue-600 hover:text-blue-800">Go to Homepage</a>
            </div>
        </div>
    <?php endif; ?>
</body>
</html>
