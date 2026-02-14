<?php
/**
 * Respondent Profile/Dashboard
 * View and edit profile, see campaigns
 */

$pageTitle = 'My Profile';
require_once __DIR__ . '/includes/respondent_auth.php';
requireRespondentLogin();

require_once __DIR__ . '/database/db_connection.php';

$respondent = getCurrentRespondent();
$success = $_GET['success'] ?? '';
$error = '';
$fieldErrors = [];

// Dropdown options (kept consistent across the platform)
$occupationOptions = [
    'Administrative/Clerical',
    'Architecture/Engineering',
    'Arts/Entertainment',
    'Business/Finance',
    'Construction',
    'Education',
    'Healthcare',
    'Hospitality/Tourism',
    'IT/Technology',
    'Legal',
    'Manufacturing',
    'Marketing/Advertising',
    'Media/Journalism',
    'Public Sector',
    'Retail',
    'Retired',
    'Student',
    'Transport/Logistics',
    'Unemployed',
    'Other',
];

$ethnicOptions = [
    'Asian or Asian background (includes any Asian background, for example, China',
    'Black, African, or Caribbean background (Includes any Black background)',
    'Mixed or multiple ethnic groups (Includes any Mixed background)',
    'White (Includes any White background)',
    'Another ethnic group (Includes any other ethnic group, for example, Arab)',
    'Prefer not to state',
];

$countryOptions = [
    'England',
    'Wales',
    'Scotland',
    'Northern Ireland',
    'Republic of Ireland',
    'Outside of the UK and Ireland',
];

$disabilityOptions = [
    'visual' => 'Visual e.g. Colour blindness, partial or complete loss of vision',
    'motor_mobility' => 'Motor/ Mobility e.g. Para/quadriplegia, growth conditions, arthritis',
    'auditory' => 'Auditory e.g. Mild/severe hearing loss, tinnitus, use of a hearing aid',
    'neurodivergence' => 'Neurodivergence e.g. Autism Spectrum, ADHD, Dyslexia, Dyspraxia, Dyscalculia',
    'neurological' => 'Neurological e.g. Mild to severe Alzheimer\'s or Dementia, Epilepsy, Cerebral Palsy',
    'medical' => 'Medical e.g. Chronic illnesses or muscular issues, endometriosis',
    'psychological' => 'Psychological e.g. Anxiety, Depression, PTSD, Eating disorders',
    'prefer_not_to_state' => 'Prefer not to state',
    'none_of_the_above' => 'None of the above',
];

// Handle profile/account actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null, 'profile')) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } else {
        $action = (string)$_POST['action'];

        if ($action === 'unsubscribe' || $action === 'resubscribe') {
            try {
                $db = getDB();
                $newValue = ($action === 'unsubscribe') ? 1 : 0;
                $db->prepare("UPDATE respondents SET unsubscribed = ?, updated_at = NOW() WHERE id = ?")
                   ->execute([$newValue, $respondent['id']]);
                header('Location: profile.php?success=' . ($newValue ? 'unsubscribed' : 'resubscribed'));
                exit;
            } catch (Exception $e) {
                error_log('Unsubscribe/resubscribe error: ' . $e->getMessage());
                $error = 'An error occurred. Please try again.';
            }
        } elseif ($action === 'delete_account') {
            $password = (string)($_POST['delete_password'] ?? '');
            if ($password === '') {
                $error = 'Please enter your password to delete your account.';
            } else {
                try {
                    $db = getDB();
                    $stmt = $db->prepare("SELECT password_hash FROM respondents WHERE id = ? LIMIT 1");
                    $stmt->execute([$respondent['id']]);
                    $row = $stmt->fetch();
                    $hash = $row['password_hash'] ?? '';

                    if (empty($hash)) {
                        $error = 'Password not set. Please use “Forgot password” to set your password, then try again.';
                    } elseif (!password_verify($password, (string)$hash)) {
                        $error = 'Incorrect password. Please try again.';
                    } else {
                        // Delete respondent (GDPR-friendly removal). Related records cascade via FK.
                        $db->prepare("DELETE FROM respondents WHERE id = ?")->execute([$respondent['id']]);
                        respondentLogout();
                        header('Location: index.php?deleted=1');
                        exit;
                    }
                } catch (Exception $e) {
                    error_log('Delete account error: ' . $e->getMessage());
                    $error = 'An error occurred. Please try again.';
                }
            }
        } elseif ($action === 'update_profile') {
            // Continue below (existing update handler)
        }
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile' && empty($error)) {
    try {
        $db = getDB();
        
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $region = $_POST['region'] ?? '';
        $postcode = trim($_POST['postcode'] ?? '');
        $year_of_birth = (int)($_POST['year_of_birth'] ?? 0);
        $gender = $_POST['gender'] ?? '';
        $ethnic_background = trim($_POST['ethnic_background'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $disability_selected = $_POST['disability_conditions'] ?? [];
        if (!is_array($disability_selected)) {
            $disability_selected = [];
        }
        $has_children = isset($_POST['has_children']) ? (int)$_POST['has_children'] : 0;
        $occupation = trim($_POST['occupation'] ?? '');
        $chief_income_earner_occupation = trim($_POST['chief_income_earner_occupation'] ?? '');
        $lgbtq_status = $_POST['lgbtq_status'] ?? null;
        if ($lgbtq_status === '') {
            $lgbtq_status = null;
        }
        if ($ethnic_background === '') $ethnic_background = null;
        if ($country === '') $country = null;
        
        // Handle children birth years
        $children_birth_years = null;
        if ($has_children && !empty($_POST['children_birth_years'])) {
            $years = array_filter(array_map('intval', explode(',', $_POST['children_birth_years'])));
            if (!empty($years)) {
                $children_birth_years = json_encode($years);
            }
        }
        
        // Validate required fields
        // Disability (must choose at least one; "Prefer not to state" / "None of the above" are allowed)
        $allowedDisabilityKeys = array_keys($disabilityOptions);
        $disability_selected = array_values(array_unique(array_filter($disability_selected, function($k) use ($allowedDisabilityKeys) {
            return in_array($k, $allowedDisabilityKeys, true);
        })));

        if (in_array('prefer_not_to_state', $disability_selected, true)) {
            $disability_selected = ['prefer_not_to_state'];
        } elseif (in_array('none_of_the_above', $disability_selected, true)) {
            $disability_selected = ['none_of_the_above'];
        } else {
            // Ensure exclusives are removed if other options selected
            $disability_selected = array_values(array_filter($disability_selected, function($k) {
                return $k !== 'prefer_not_to_state' && $k !== 'none_of_the_above';
            }));
        }

        if (empty($disability_selected)) {
            $fieldErrors['disability_conditions'] = 'Please select your disability status.';
        }

        // Derived status (for admin compatibility)
        $disability_status = null;
        if (!empty($disability_selected)) {
            if ($disability_selected === ['prefer_not_to_state']) {
                $disability_status = 'prefer_not_to_say';
            } elseif ($disability_selected === ['none_of_the_above']) {
                $disability_status = 'no';
            } else {
                $disability_status = 'yes';
            }
        }

        $disability_conditions_json = !empty($disability_selected) ? json_encode($disability_selected) : null;

        if (empty($first_name)) $fieldErrors['first_name'] = 'First name is required.';
        if (empty($last_name)) $fieldErrors['last_name'] = 'Last name is required.';
        if (empty($phone)) $fieldErrors['phone'] = 'Phone number is required.';
        if (empty($region)) $fieldErrors['region'] = 'Please select a region.';
        if (empty($postcode)) $fieldErrors['postcode'] = 'Postcode is required.';
        if (empty($year_of_birth) || $year_of_birth < 1900 || $year_of_birth > (int)date('Y')) $fieldErrors['year_of_birth'] = 'Please enter a valid year of birth.';
        if (empty($gender)) $fieldErrors['gender'] = 'Please select a gender.';
        if (empty($occupation)) $fieldErrors['occupation'] = 'Please select your occupation.';
        if (empty($chief_income_earner_occupation)) $fieldErrors['chief_income_earner_occupation'] = 'Please select the chief income earner occupation.';
        if (empty($country)) $fieldErrors['country'] = 'Please select your country.';
        if (empty($ethnic_background)) $fieldErrors['ethnic_background'] = 'Please select your ethnic background.';

        if (!empty($fieldErrors)) {
            $error = 'Please correct the highlighted fields and try again.';
        }
        
        if (empty($error)) {
            $updateStmt = $db->prepare("
                UPDATE respondents 
                SET first_name = ?, last_name = ?, phone = ?, region = ?, postcode = ?, 
                    year_of_birth = ?, gender = ?, disability_status = ?, ethnic_background = ?, country = ?, disability_conditions = ?,
                    has_children = ?, children_birth_years = ?, occupation = ?, 
                    chief_income_earner_occupation = ?, lgbtq_status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->execute([
                $first_name, $last_name, $phone, $region, $postcode,
                $year_of_birth, $gender, $disability_status, $ethnic_background, $country, $disability_conditions_json, $has_children,
                $children_birth_years, $occupation, $chief_income_earner_occupation,
                $lgbtq_status, $respondent['id']
            ]);
            
            header('Location: profile.php?success=updated');
            exit;
        }

        // Keep submitted values in the form on validation error
        $respondent['first_name'] = $first_name;
        $respondent['last_name'] = $last_name;
        $respondent['phone'] = $phone;
        $respondent['region'] = $region;
        $respondent['postcode'] = $postcode;
        $respondent['year_of_birth'] = $year_of_birth ?: null;
        $respondent['gender'] = $gender;
        $respondent['ethnic_background'] = $ethnic_background;
        $respondent['country'] = $country;
        $respondent['has_children'] = $has_children;
        $respondent['children_birth_years'] = $children_birth_years;
        $respondent['occupation'] = $occupation;
        $respondent['chief_income_earner_occupation'] = $chief_income_earner_occupation;
        $respondent['lgbtq_status'] = $lgbtq_status;
        $respondent['disability_conditions'] = $disability_conditions_json;
    } catch (Exception $e) {
        $error = 'Error updating profile: ' . $e->getMessage();
        error_log('Profile update error: ' . $e->getMessage());
    }
}

// Get campaigns this respondent is part of
try {
    $db = getDB();
    $campaignsStmt = $db->prepare("
        SELECT c.*, cr.token, cr.email_sent, cr.email_sent_at, cr.responded, 
               cr.opted_in, cr.responded_at, cr.is_shortlisted
        FROM campaign_recipients cr
        JOIN campaigns c ON cr.campaign_id = c.id
        WHERE cr.respondent_id = ?
        ORDER BY cr.created_at DESC
    ");
    $campaignsStmt->execute([$respondent['id']]);
    $campaigns = $campaignsStmt->fetchAll();
} catch (Exception $e) {
    $campaigns = [];
    error_log('Error fetching campaigns: ' . $e->getMessage());
}

// Parse children birth years
$children_years = [];
if (!empty($respondent['children_birth_years'])) {
    $years = json_decode($respondent['children_birth_years'], true);
    if (is_array($years)) {
        $children_years = $years;
    }
}

// Parse disability conditions JSON
$disability_selected_current = [];
if (!empty($respondent['disability_conditions'])) {
    $tmp = json_decode($respondent['disability_conditions'], true);
    if (is_array($tmp)) {
        $disability_selected_current = $tmp;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - Sparrow Research Limited</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-sm sticky top-0 z-50">
        <nav class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <a href="index.php" class="text-2xl font-bold text-blue-600 hover:text-blue-700 transition">Sparrow Research Limited</a>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-gray-700 hover:text-blue-600 transition font-medium">Home</a>
                    <a href="logout.php" class="text-gray-700 hover:text-blue-600 transition font-medium">Logout</a>
                </div>
            </div>
        </nav>
    </header>

    <div class="container mx-auto px-4 py-8 max-w-6xl">
        <?php if ($success === 'welcome'): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <strong>Welcome!</strong> Your account has been created. Please complete your profile details below.
            </div>
        <?php endif; ?>

        <?php if ($success === 'updated'): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <strong>Success!</strong> Your profile has been updated.
            </div>
        <?php endif; ?>

        <?php if ($success === 'unsubscribed'): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <strong>Updated!</strong> You have been unsubscribed from non-essential emails. You can re-subscribe at any time.
            </div>
        <?php endif; ?>

        <?php if ($success === 'resubscribed'): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <strong>Updated!</strong> You have been re-subscribed to emails.
            </div>
        <?php endif; ?>

        <?php if (!empty($respondent['unsubscribed'])): ?>
            <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 rounded mb-6">
                <strong>Note:</strong> You are currently unsubscribed from emails. This may reduce invitations until you re-subscribe.
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="grid md:grid-cols-3 gap-6">
            <!-- Profile Section -->
            <div class="md:col-span-2 space-y-6">
                <!-- Profile Details -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-2xl font-bold text-gray-800 mb-6">My Profile</h2>
                    <p class="text-sm text-gray-500 mb-6">
                        <strong>Important:</strong> To become a respondent with Sparrow Research Limited, you must not be registered with any other market research company in Nottingham or the surrounding area. Multi-registered respondents will be immediately removed from all databases in the area.
                    </p>
                    
                    <form method="POST" action="profile.php" class="space-y-6">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken('profile')); ?>">
                        
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                                <input type="text" id="first_name" name="first_name" required
                                       value="<?php echo htmlspecialchars($respondent['first_name']); ?>"
                                       class="w-full px-4 py-2 border <?php echo isset($fieldErrors['first_name']) ? 'border-red-300' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-blue-500">
                                <?php if (isset($fieldErrors['first_name'])): ?>
                                    <p class="text-xs text-red-600 mt-1"><?php echo htmlspecialchars($fieldErrors['first_name']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                                <input type="text" id="last_name" name="last_name" required
                                       value="<?php echo htmlspecialchars($respondent['last_name']); ?>"
                                       class="w-full px-4 py-2 border <?php echo isset($fieldErrors['last_name']) ? 'border-red-300' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-blue-500">
                                <?php if (isset($fieldErrors['last_name'])): ?>
                                    <p class="text-xs text-red-600 mt-1"><?php echo htmlspecialchars($fieldErrors['last_name']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                            <input type="email" id="email" value="<?php echo htmlspecialchars($respondent['email']); ?>" 
                                   disabled class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-100 text-gray-600">
                            <p class="text-xs text-gray-500 mt-1">Email cannot be changed</p>
                        </div>

                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone Number *</label>
                            <input type="tel" id="phone" name="phone" required
                                   value="<?php echo htmlspecialchars($respondent['phone']); ?>"
                                   class="w-full px-4 py-2 border <?php echo isset($fieldErrors['phone']) ? 'border-red-300' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-blue-500">
                            <?php if (isset($fieldErrors['phone'])): ?>
                                <p class="text-xs text-red-600 mt-1"><?php echo htmlspecialchars($fieldErrors['phone']); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label for="region" class="block text-sm font-medium text-gray-700 mb-2">Region *</label>
                                <select id="region" name="region" required
                                        class="w-full px-4 py-2 border <?php echo isset($fieldErrors['region']) ? 'border-red-300' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="" disabled <?php echo empty($respondent['region']) ? 'selected' : ''; ?>>Select a region</option>
                                    <?php
                                    $regions = ['East Midlands', 'East of England', 'London', 'North East', 'North West', 'South East', 'South West', 'West Midlands', 'Yorkshire and the Humber', 'Scotland', 'Wales', 'Northern Ireland'];
                                    foreach ($regions as $r):
                                    ?>
                                        <option value="<?php echo $r; ?>" <?php echo $respondent['region'] === $r ? 'selected' : ''; ?>>
                                            <?php echo $r; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($fieldErrors['region'])): ?>
                                    <p class="text-xs text-red-600 mt-1"><?php echo htmlspecialchars($fieldErrors['region']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label for="postcode" class="block text-sm font-medium text-gray-700 mb-2">Postcode *</label>
                                <input type="text" id="postcode" name="postcode" required
                                       value="<?php echo htmlspecialchars($respondent['postcode']); ?>"
                                       class="w-full px-4 py-2 border <?php echo isset($fieldErrors['postcode']) ? 'border-red-300' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-blue-500">
                                <?php if (isset($fieldErrors['postcode'])): ?>
                                    <p class="text-xs text-red-600 mt-1"><?php echo htmlspecialchars($fieldErrors['postcode']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label for="year_of_birth" class="block text-sm font-medium text-gray-700 mb-2">Year of Birth *</label>
                                <input type="number" id="year_of_birth" name="year_of_birth" required min="1900" max="<?php echo date('Y'); ?>"
                                       value="<?php echo $respondent['year_of_birth']; ?>"
                                       class="w-full px-4 py-2 border <?php echo isset($fieldErrors['year_of_birth']) ? 'border-red-300' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-blue-500">
                                <?php if (isset($fieldErrors['year_of_birth'])): ?>
                                    <p class="text-xs text-red-600 mt-1"><?php echo htmlspecialchars($fieldErrors['year_of_birth']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label for="gender" class="block text-sm font-medium text-gray-700 mb-2">Gender *</label>
                                <select id="gender" name="gender" required
                                        class="w-full px-4 py-2 border <?php echo isset($fieldErrors['gender']) ? 'border-red-300' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="" disabled <?php echo empty($respondent['gender']) ? 'selected' : ''; ?>>Select</option>
                                    <option value="male" <?php echo $respondent['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo $respondent['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="other" <?php echo $respondent['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                    <option value="prefer_not_to_say" <?php echo $respondent['gender'] === 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                                </select>
                                <?php if (isset($fieldErrors['gender'])): ?>
                                    <p class="text-xs text-red-600 mt-1"><?php echo htmlspecialchars($fieldErrors['gender']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Disability status *</label>
                            <?php if (isset($fieldErrors['disability_conditions'])): ?>
                                <p class="text-xs text-red-600 mb-2"><?php echo htmlspecialchars($fieldErrors['disability_conditions']); ?></p>
                            <?php endif; ?>
                            <div class="space-y-3" id="disabilityList">
                                <?php foreach ($disabilityOptions as $key => $label): ?>
                                    <label class="flex items-start gap-3 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            name="disability_conditions[]"
                                            value="<?php echo htmlspecialchars($key); ?>"
                                            class="mt-1 h-4 w-4 border-gray-300 rounded"
                                            <?php echo in_array($key, $disability_selected_current, true) ? 'checked' : ''; ?>
                                        >
                                        <span class="text-sm text-gray-800 leading-relaxed"><?php echo htmlspecialchars($label); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div>
                            <label for="ethnic_background" class="block text-sm font-medium text-gray-700 mb-2">Ethnic background *</label>
                            <select id="ethnic_background" name="ethnic_background" required
                                    class="w-full px-4 py-2 border <?php echo isset($fieldErrors['ethnic_background']) ? 'border-red-300' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="" disabled <?php echo empty($respondent['ethnic_background'] ?? '') ? 'selected' : ''; ?>>Choose</option>
                                <?php foreach ($ethnicOptions as $opt): ?>
                                    <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo ($respondent['ethnic_background'] ?? '') === $opt ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($opt); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($fieldErrors['ethnic_background'])): ?>
                                <p class="text-xs text-red-600 mt-1"><?php echo htmlspecialchars($fieldErrors['ethnic_background']); ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Country *</label>
                            <div class="space-y-2">
                                <?php foreach ($countryOptions as $c): ?>
                                    <label class="flex items-center gap-3 cursor-pointer rounded-lg px-3 py-2 border border-gray-200 hover:bg-gray-50">
                                        <input type="radio" name="country" value="<?php echo htmlspecialchars($c); ?>" required
                                            <?php echo (($respondent['country'] ?? '') === $c) ? 'checked' : ''; ?>
                                        >
                                        <span class="text-sm text-gray-800"><?php echo htmlspecialchars($c); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <?php if (isset($fieldErrors['country'])): ?>
                                <p class="text-xs text-red-600 mt-1"><?php echo htmlspecialchars($fieldErrors['country']); ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label class="flex items-center">
                                <input type="checkbox" id="has_children" name="has_children" value="1"
                                       <?php echo $respondent['has_children'] ? 'checked' : ''; ?>
                                       class="mr-2 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                <span class="text-sm font-medium text-gray-700">I have children</span>
                            </label>
                        </div>

                        <div id="childrenSection" style="display: <?php echo $respondent['has_children'] ? 'block' : 'none'; ?>;">
                            <label for="children_birth_years" class="block text-sm font-medium text-gray-700 mb-2">Children Birth Years (comma-separated)</label>
                            <input type="text" id="children_birth_years" name="children_birth_years"
                                   value="<?php echo htmlspecialchars(implode(', ', $children_years)); ?>"
                                   placeholder="e.g., 2010, 2012, 2015"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label for="occupation" class="block text-sm font-medium text-gray-700 mb-2">Occupation *</label>
                            <select id="occupation" name="occupation" required
                                    class="w-full px-4 py-2 border <?php echo isset($fieldErrors['occupation']) ? 'border-red-300' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="" disabled <?php echo empty($respondent['occupation'] ?? '') ? 'selected' : ''; ?>>Select occupation</option>
                                <?php foreach ($occupationOptions as $opt): ?>
                                    <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo ($respondent['occupation'] ?? '') === $opt ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($opt); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($fieldErrors['occupation'])): ?>
                                <p class="text-xs text-red-600 mt-1"><?php echo htmlspecialchars($fieldErrors['occupation']); ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="chief_income_earner_occupation" class="block text-sm font-medium text-gray-700 mb-2">Chief Income Earner Occupation *</label>
                            <select id="chief_income_earner_occupation" name="chief_income_earner_occupation" required
                                    class="w-full px-4 py-2 border <?php echo isset($fieldErrors['chief_income_earner_occupation']) ? 'border-red-300' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="" disabled <?php echo empty($respondent['chief_income_earner_occupation'] ?? '') ? 'selected' : ''; ?>>Select occupation</option>
                                <?php foreach ($occupationOptions as $opt): ?>
                                    <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo ($respondent['chief_income_earner_occupation'] ?? '') === $opt ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($opt); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($fieldErrors['chief_income_earner_occupation'])): ?>
                                <p class="text-xs text-red-600 mt-1"><?php echo htmlspecialchars($fieldErrors['chief_income_earner_occupation']); ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="lgbtq_status" class="block text-sm font-medium text-gray-700 mb-2">LGBTQ Status (Optional)</label>
                            <select id="lgbtq_status" name="lgbtq_status"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Select --</option>
                                <option value="yes" <?php echo $respondent['lgbtq_status'] === 'yes' ? 'selected' : ''; ?>>Yes</option>
                                <option value="no" <?php echo $respondent['lgbtq_status'] === 'no' ? 'selected' : ''; ?>>No</option>
                                <option value="prefer_not_to_say" <?php echo $respondent['lgbtq_status'] === 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <button type="submit" 
                                class="w-full bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                            Update Profile
                        </button>
                    </form>

                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-800 mb-3">Account actions</h3>
                        <p class="text-sm text-gray-600 mb-4">
                            You can unsubscribe from non-essential emails or delete your account at any time.
                        </p>

                        <div class="space-y-4">
                            <form method="POST" action="profile.php" onsubmit="return confirm('Are you sure you want to update your email preferences?');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken('profile')); ?>">
                                <?php if (!empty($respondent['unsubscribed'])): ?>
                                    <input type="hidden" name="action" value="resubscribe">
                                    <button type="submit" class="w-full bg-gray-200 text-gray-800 px-4 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                                        Re-subscribe to emails
                                    </button>
                                <?php else: ?>
                                    <input type="hidden" name="action" value="unsubscribe">
                                    <button type="submit" class="w-full bg-gray-200 text-gray-800 px-4 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                                        Unsubscribe from emails
                                    </button>
                                <?php endif; ?>
                            </form>

                            <form method="POST" action="profile.php" onsubmit="return confirm('This will permanently delete your account and data. Are you sure?');" class="border border-red-200 rounded-lg p-4">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken('profile')); ?>">
                                <input type="hidden" name="action" value="delete_account">
                                <label for="delete_password" class="block text-sm font-medium text-gray-700 mb-2">Confirm password *</label>
                                <input type="password" id="delete_password" name="delete_password" required
                                       placeholder="Enter your password to confirm"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500">
                                <button type="submit" class="mt-3 w-full bg-red-600 text-white px-4 py-3 rounded-lg font-semibold hover:bg-red-700 transition">
                                    Delete my account
                                </button>
                                <p class="text-xs text-gray-500 mt-2">
                                    This cannot be undone.
                                </p>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar - Campaigns -->
            <div class="space-y-6">
                <div class="bg-white rounded-lg shadow-md p-6" id="my-research">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">My Research Studies</h3>
                    
                    <?php if (empty($campaigns)): ?>
                        <p class="text-gray-600 text-sm">You haven't been invited to any research studies yet.</p>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($campaigns as $campaign): ?>
                                <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition">
                                    <h4 class="font-semibold text-gray-800 mb-2"><?php echo htmlspecialchars($campaign['name']); ?></h4>
                                    <p class="text-xs text-gray-600 mb-2">Client: <?php echo htmlspecialchars($campaign['client_name']); ?></p>
                                    
                                    <div class="space-y-1 text-xs text-gray-600 mb-3">
                                        <?php if ($campaign['email_sent']): ?>
                                            <p>✓ Email sent: <?php echo date('M j, Y', strtotime($campaign['email_sent_at'])); ?></p>
                                        <?php endif; ?>
                                        
                                        <?php if ($campaign['responded']): ?>
                                            <p class="text-green-600 font-semibold">
                                                ✓ <?php echo $campaign['opted_in'] ? 'Opted In' : 'Declined'; ?>
                                            </p>
                                        <?php else: ?>
                                            <p class="text-orange-600">Pending response</p>
                                        <?php endif; ?>
                                        
                                        <?php if ($campaign['is_shortlisted']): ?>
                                            <p class="text-blue-600 font-semibold">⭐ Shortlisted</p>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if (!$campaign['responded'] && $campaign['email_sent']): ?>
                                        <a href="campaign.php?token=<?php echo htmlspecialchars($campaign['token']); ?>" 
                                           class="block w-full text-center bg-blue-600 text-white px-3 py-2 rounded text-sm hover:bg-blue-700 transition">
                                            View & Respond
                                        </a>
                                    <?php elseif ($campaign['responded']): ?>
                                        <a href="campaign.php?token=<?php echo htmlspecialchars($campaign['token']); ?>" 
                                           class="block w-full text-center bg-gray-200 text-gray-700 px-3 py-2 rounded text-sm hover:bg-gray-300 transition">
                                            View Details
                                        </a>
                                    <?php else: ?>
                                        <p class="text-xs text-gray-500">Waiting for invitation email</p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Show/hide children section
        document.getElementById('has_children').addEventListener('change', function() {
            document.getElementById('childrenSection').style.display = this.checked ? 'block' : 'none';
        });

        // Disability options: enforce exclusivity rules
        // - If "prefer_not_to_state" is checked, uncheck everything else
        // - If "none_of_the_above" is checked, uncheck everything else
        // - If any other is checked, uncheck the two exclusives
        (function() {
            const container = document.getElementById('disabilityList');
            if (!container) return;
            const boxes = Array.from(container.querySelectorAll('input[type="checkbox"][name="disability_conditions[]"]'));

            const prefer = () => boxes.find(b => b.value === 'prefer_not_to_state');
            const none = () => boxes.find(b => b.value === 'none_of_the_above');

            function uncheckAllExcept(keepValue) {
                boxes.forEach(b => {
                    if (b.value !== keepValue) b.checked = false;
                });
            }

            function onChange(e) {
                const p = prefer();
                const n = none();
                if (!p || !n) return;

                if (e.target.value === 'prefer_not_to_state' && e.target.checked) {
                    uncheckAllExcept('prefer_not_to_state');
                } else if (e.target.value === 'none_of_the_above' && e.target.checked) {
                    uncheckAllExcept('none_of_the_above');
                } else if (e.target.checked) {
                    p.checked = false;
                    n.checked = false;
                }
            }

            boxes.forEach(b => b.addEventListener('change', onChange));
        })();

        // (County field removed)
    </script>

    <!-- Footer -->
    <footer class="bg-gray-800 text-gray-300 py-8 mt-12">
        <div class="container mx-auto px-4 text-center">
            <p>&copy; 2010-<?php echo date('Y'); ?> Sparrow Research Limited. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>
