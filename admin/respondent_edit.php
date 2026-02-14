<?php
/**
 * Edit Respondent
 * Day 7: Edit individual respondent details
 */

$pageTitle = 'Edit Respondent';
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/../database/db_connection.php';

$id = (int)($_GET['id'] ?? 0);
$success = '';
$error = '';

if ($id === 0) {
    header('Location: respondents.php');
    exit;
}

try {
    $db = getDB();
    
    // Get respondent data
    $stmt = $db->prepare("SELECT * FROM respondents WHERE id = ?");
    $stmt->execute([$id]);
    $respondent = $stmt->fetch();
    
    if (!$respondent) {
        header('Location: respondents.php?error=notfound');
        exit;
    }
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $region = $_POST['region'] ?? '';
        $postcode = trim($_POST['postcode'] ?? '');
        $county = trim($_POST['county'] ?? '');
        $year_of_birth = (int)($_POST['year_of_birth'] ?? 0);
        $gender = $_POST['gender'] ?? '';
        $disability_status = $_POST['disability_status'] ?? '';
        $has_children = isset($_POST['has_children']) ? (int)$_POST['has_children'] : 0;
        $children_birth_years = trim($_POST['children_birth_years'] ?? '');
        $occupation = $_POST['occupation'] ?? '';
        $chief_income_earner_occupation = $_POST['chief_income_earner_occupation'] ?? '';
        $lgbtq_status = $_POST['lgbtq_status'] ?? '';
        $unsubscribed = isset($_POST['unsubscribed']) ? 1 : 0;
        
        // Validation
        $errors = [];
        if (empty($first_name)) $errors[] = "First name is required";
        if (empty($last_name)) $errors[] = "Last name is required";
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
        if (empty($phone)) $errors[] = "Phone is required";
        if (empty($region)) $errors[] = "Region is required";
        if (empty($postcode)) $errors[] = "Postcode is required";
        if (empty($year_of_birth) || $year_of_birth < 1900 || $year_of_birth > date('Y')) {
            $errors[] = "Valid year of birth is required";
        }
        if (empty($gender)) $errors[] = "Gender is required";
        if (empty($disability_status)) $errors[] = "Disability status is required";
        if (empty($occupation)) $errors[] = "Occupation is required";
        if (empty($chief_income_earner_occupation)) $errors[] = "Chief income earner occupation is required";
        
        // Check if email is already taken by another user
        if (strtolower($email) !== strtolower($respondent['email'])) {
            $checkStmt = $db->prepare("SELECT id FROM respondents WHERE email = ? AND id != ?");
            $checkStmt->execute([strtolower($email), $id]);
            if ($checkStmt->fetch()) {
                $errors[] = "Email address is already registered to another respondent";
            }
        }
        
        if (empty($errors)) {
            // Process children birth years
            $children_years_json = null;
            if ($has_children && !empty($children_birth_years)) {
                $years = array_filter(array_map('trim', explode(',', $children_birth_years)));
                $years = array_map('intval', $years);
                $current_year = (int)date('Y');
                $years = array_filter($years, function($y) use ($current_year) {
                    return $y >= 1900 && $y <= $current_year;
                });
                if (!empty($years)) {
                    $children_years_json = json_encode(array_values($years));
                }
            }
            
            // Normalize LGBTQ status (empty string to null)
            if ($lgbtq_status === '') {
                $lgbtq_status = null;
            }
            
            // Normalize email and postcode
            $email = strtolower($email);
            $postcode = strtoupper(preg_replace('/\s+/', ' ', $postcode));
            
            // Update respondent
            $updateStmt = $db->prepare("
                UPDATE respondents SET
                    first_name = ?,
                    last_name = ?,
                    email = ?,
                    phone = ?,
                    region = ?,
                    postcode = ?,
                    county = ?,
                    year_of_birth = ?,
                    gender = ?,
                    disability_status = ?,
                    has_children = ?,
                    children_birth_years = ?,
                    occupation = ?,
                    chief_income_earner_occupation = ?,
                    lgbtq_status = ?,
                    unsubscribed = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            
            $updateStmt->execute([
                $first_name,
                $last_name,
                $email,
                $phone,
                $region,
                $postcode,
                !empty($county) ? $county : null,
                $year_of_birth,
                $gender,
                $disability_status,
                $has_children,
                $children_years_json,
                $occupation,
                $chief_income_earner_occupation,
                $lgbtq_status,
                $unsubscribed,
                $id
            ]);
            
            $success = 'Respondent updated successfully!';
            
            // Refresh respondent data
            $stmt = $db->prepare("SELECT * FROM respondents WHERE id = ?");
            $stmt->execute([$id]);
            $respondent = $stmt->fetch();
        } else {
            $error = implode('<br>', $errors);
        }
    }
    
    // Parse children birth years for display
    $children_years_display = '';
    if (!empty($respondent['children_birth_years'])) {
        $years = json_decode($respondent['children_birth_years'], true);
        if (is_array($years)) {
            $children_years_display = implode(', ', $years);
        }
    }
    
} catch (Exception $e) {
    $error = 'Error: ' . $e->getMessage();
    error_log('Edit respondent error: ' . $e->getMessage());
}
?>

<div class="max-w-4xl mx-auto">
    <div class="mb-6">
        <a href="respondents.php" class="text-blue-600 hover:text-blue-800 flex items-center">
            <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Back to Respondents
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-md p-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">Edit Respondent</h2>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <strong>Success!</strong> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <strong>Error!</strong> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="respondent_edit.php?id=<?php echo $id; ?>" class="space-y-6">
            <!-- Personal Information -->
            <div class="border-b border-gray-200 pb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Personal Information</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                        <input type="text" id="first_name" name="first_name" required
                               value="<?php echo htmlspecialchars($respondent['first_name']); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" required
                               value="<?php echo htmlspecialchars($respondent['last_name']); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                        <input type="email" id="email" name="email" required
                               value="<?php echo htmlspecialchars($respondent['email']); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone *</label>
                        <input type="tel" id="phone" name="phone" required
                               value="<?php echo htmlspecialchars($respondent['phone']); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            <!-- Location Information -->
            <div class="border-b border-gray-200 pb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Location Information</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="region" class="block text-sm font-medium text-gray-700 mb-2">Region *</label>
                        <select id="region" name="region" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Select region</option>
                            <option value="East Midlands" <?php echo $respondent['region'] === 'East Midlands' ? 'selected' : ''; ?>>East Midlands</option>
                            <option value="East of England" <?php echo $respondent['region'] === 'East of England' ? 'selected' : ''; ?>>East of England</option>
                            <option value="London" <?php echo $respondent['region'] === 'London' ? 'selected' : ''; ?>>London</option>
                            <option value="North East" <?php echo $respondent['region'] === 'North East' ? 'selected' : ''; ?>>North East</option>
                            <option value="North West" <?php echo $respondent['region'] === 'North West' ? 'selected' : ''; ?>>North West</option>
                            <option value="Northern Ireland" <?php echo $respondent['region'] === 'Northern Ireland' ? 'selected' : ''; ?>>Northern Ireland</option>
                            <option value="Scotland" <?php echo $respondent['region'] === 'Scotland' ? 'selected' : ''; ?>>Scotland</option>
                            <option value="South East" <?php echo $respondent['region'] === 'South East' ? 'selected' : ''; ?>>South East</option>
                            <option value="South West" <?php echo $respondent['region'] === 'South West' ? 'selected' : ''; ?>>South West</option>
                            <option value="Wales" <?php echo $respondent['region'] === 'Wales' ? 'selected' : ''; ?>>Wales</option>
                            <option value="West Midlands" <?php echo $respondent['region'] === 'West Midlands' ? 'selected' : ''; ?>>West Midlands</option>
                            <option value="Yorkshire and the Humber" <?php echo $respondent['region'] === 'Yorkshire and the Humber' ? 'selected' : ''; ?>>Yorkshire and the Humber</option>
                        </select>
                    </div>

                    <div>
                        <label for="postcode" class="block text-sm font-medium text-gray-700 mb-2">Postcode *</label>
                        <input type="text" id="postcode" name="postcode" required
                               value="<?php echo htmlspecialchars($respondent['postcode']); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="county" class="block text-sm font-medium text-gray-700 mb-2">County</label>
                        <input type="text" id="county" name="county"
                               value="<?php echo htmlspecialchars($respondent['county'] ?? ''); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            <!-- Demographics -->
            <div class="border-b border-gray-200 pb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Demographics</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="year_of_birth" class="block text-sm font-medium text-gray-700 mb-2">Year of Birth *</label>
                        <select id="year_of_birth" name="year_of_birth" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Select year</option>
                            <?php
                            $current_year = date('Y');
                            for ($year = $current_year - 18; $year >= $current_year - 100; $year--) {
                                $selected = $respondent['year_of_birth'] == $year ? 'selected' : '';
                                echo "<option value=\"$year\" $selected>$year</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div>
                        <label for="gender" class="block text-sm font-medium text-gray-700 mb-2">Gender *</label>
                        <select id="gender" name="gender" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Select</option>
                            <option value="male" <?php echo $respondent['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo $respondent['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo $respondent['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                            <option value="prefer_not_to_say" <?php echo $respondent['gender'] === 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                        </select>
                    </div>

                    <div>
                        <label for="disability_status" class="block text-sm font-medium text-gray-700 mb-2">Disability Status *</label>
                        <select id="disability_status" name="disability_status" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Select</option>
                            <option value="yes" <?php echo $respondent['disability_status'] === 'yes' ? 'selected' : ''; ?>>Yes</option>
                            <option value="no" <?php echo $respondent['disability_status'] === 'no' ? 'selected' : ''; ?>>No</option>
                            <option value="prefer_not_to_say" <?php echo $respondent['disability_status'] === 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">This information helps us match you with relevant research opportunities.</p>
                    </div>

                    <div>
                        <label for="lgbtq_status" class="block text-sm font-medium text-gray-700 mb-2">
                            LGBTQ Status <span class="text-gray-500 text-sm font-normal">(Optional)</span>
                        </label>
                        <select id="lgbtq_status" name="lgbtq_status"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Not specified</option>
                            <option value="yes" <?php echo $respondent['lgbtq_status'] === 'yes' ? 'selected' : ''; ?>>Yes</option>
                            <option value="no" <?php echo $respondent['lgbtq_status'] === 'no' ? 'selected' : ''; ?>>No</option>
                            <option value="prefer_not_to_say" <?php echo $respondent['lgbtq_status'] === 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Optional field - helps match you with relevant opportunities.</p>
                    </div>
                </div>
            </div>

            <!-- Children Information -->
            <div class="border-b border-gray-200 pb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Children Information</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Has Children *</label>
                        <div class="flex space-x-4">
                            <label class="flex items-center">
                                <input type="radio" name="has_children" value="1" 
                                       <?php echo $respondent['has_children'] ? 'checked' : ''; ?>
                                       class="mr-2">
                                <span>Yes</span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="has_children" value="0" 
                                       <?php echo !$respondent['has_children'] ? 'checked' : ''; ?>
                                       class="mr-2">
                                <span>No</span>
                            </label>
                        </div>
                    </div>

                    <div id="children_years_container" style="display: <?php echo $respondent['has_children'] ? 'block' : 'none'; ?>;">
                        <label for="children_birth_years" class="block text-sm font-medium text-gray-700 mb-2">Children's Birth Years</label>
                        <input type="text" id="children_birth_years" name="children_birth_years"
                               value="<?php echo htmlspecialchars($children_years_display); ?>"
                               placeholder="e.g., 2010, 2012, 2015"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <p class="text-xs text-gray-500 mt-1">Enter birth years separated by commas</p>
                    </div>
                </div>
            </div>

            <!-- Occupation -->
            <div class="border-b border-gray-200 pb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Occupation</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="occupation" class="block text-sm font-medium text-gray-700 mb-2">Occupation *</label>
                        <select id="occupation" name="occupation" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Select occupation</option>
                            <?php
                            $occupations = [
                                'Administrative/Clerical', 'Architecture/Engineering', 'Arts/Entertainment',
                                'Business/Finance', 'Construction', 'Education', 'Healthcare',
                                'Hospitality/Tourism', 'IT/Technology', 'Legal', 'Manufacturing',
                                'Marketing/Advertising', 'Media/Journalism', 'Public Sector',
                                'Retail', 'Retired', 'Student', 'Transport/Logistics', 'Unemployed', 'Other'
                            ];
                            foreach ($occupations as $occ) {
                                $selected = $respondent['occupation'] === $occ ? 'selected' : '';
                                echo "<option value=\"$occ\" $selected>$occ</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div>
                        <label for="chief_income_earner_occupation" class="block text-sm font-medium text-gray-700 mb-2">Chief Income Earner Occupation *</label>
                        <select id="chief_income_earner_occupation" name="chief_income_earner_occupation" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Select occupation</option>
                            <?php
                            foreach ($occupations as $occ) {
                                $selected = $respondent['chief_income_earner_occupation'] === $occ ? 'selected' : '';
                                echo "<option value=\"$occ\" $selected>$occ</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Status -->
            <div class="pb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Status</h3>
                <div>
                    <label class="flex items-center">
                        <input type="checkbox" name="unsubscribed" value="1"
                               <?php echo $respondent['unsubscribed'] ? 'checked' : ''; ?>
                               class="mr-2 w-4 h-4">
                        <span class="text-sm font-medium text-gray-700">Unsubscribed (Do not send campaign invitations)</span>
                    </label>
                    <p class="text-xs text-gray-500 mt-1 ml-6">Check this box if the respondent has opted out of receiving research invitations.</p>
                </div>
            </div>

            <!-- Metadata -->
            <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                <h4 class="text-sm font-semibold text-gray-700 mb-2">Record Information</h4>
                <div class="grid grid-cols-2 gap-4 text-sm text-gray-600">
                    <div>
                        <span class="font-medium">Created:</span> 
                        <?php echo date('M j, Y g:i A', strtotime($respondent['created_at'])); ?>
                    </div>
                    <div>
                        <span class="font-medium">Last Updated:</span> 
                        <?php echo date('M j, Y g:i A', strtotime($respondent['updated_at'])); ?>
                    </div>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex items-center space-x-4 pt-6">
                <button type="submit" 
                        class="bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                    Save Changes
                </button>
                <a href="respondents.php" 
                   class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Show/hide children birth years based on has_children selection
document.querySelectorAll('input[name="has_children"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const container = document.getElementById('children_years_container');
        if (this.value === '1') {
            container.style.display = 'block';
        } else {
            container.style.display = 'none';
            document.getElementById('children_birth_years').value = '';
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
