<?php

// Handle form submission FIRST before any output or includes
session_start();
require_once __DIR__ . '/../database/db_connection.php';

// Get current admin (simplified check)
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$currentAdminId = $_SESSION['admin_id'];
$step = (int)($_GET['step'] ?? 1);
$campaign_id = (int)($_GET['campaign_id'] ?? 0);

// Handle form submission FIRST before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 1) {
    $name = trim($_POST['name'] ?? '');
    $client_name = trim($_POST['client_name'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $campaign_type = trim($_POST['campaign_type'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $campaign_date = trim($_POST['campaign_date'] ?? '');
    $duration_minutes = (int)($_POST['duration_minutes'] ?? 0);
    $payment_amount = floatval($_POST['payment_amount'] ?? 0);
    
    // Debug logging
    error_log("Campaign create form submitted - Name: $name, Client: $client_name");
    
    if (empty($name)) {
        $_SESSION['campaign_error'] = 'Campaign name is required';
    } elseif (empty($client_name)) {
        $_SESSION['campaign_error'] = 'Client name is required';
    } else {
        try {
            $db = getDB();
            
            // Check if new fields exist in database
            $columnsStmt = $db->query("SHOW COLUMNS FROM campaigns LIKE 'campaign_type'");
            $newFieldsExist = $columnsStmt->rowCount() > 0;
            
            if ($newFieldsExist) {
                // Use new query with all fields
                $stmt = $db->prepare("
                    INSERT INTO campaigns (name, client_name, notes, campaign_type, location, campaign_date, duration_minutes, payment_amount, status, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'draft', ?)
                ");
                $stmt->execute([
                    $name, 
                    $client_name, 
                    $notes, 
                    $campaign_type ?: null, 
                    $location ?: null, 
                    $campaign_date ?: null, 
                    $duration_minutes ?: null, 
                    $payment_amount ?: null, 
                    $currentAdminId
                ]);
            } else {
                // Fallback to old query without new fields
                $stmt = $db->prepare("
                    INSERT INTO campaigns (name, client_name, notes, status, created_by)
                    VALUES (?, ?, ?, 'draft', ?)
                ");
                $stmt->execute([$name, $client_name, $notes, $currentAdminId]);
                
                // Show warning about missing fields
                error_log("Warning: New campaign fields not found in database. Please run the migration script.");
            }
            
            $campaign_id = $db->lastInsertId();
            
            error_log("Campaign created successfully with ID: $campaign_id");
            
            // Redirect immediately
            header("Location: campaign_create.php?step=2&campaign_id=$campaign_id");
            exit;
        } catch (Exception $e) {
            error_log("Campaign creation failed: " . $e->getMessage());
            $_SESSION['campaign_error'] = 'Failed to create campaign: ' . $e->getMessage();
        }
    }
    
    // If we get here, there was an error, redirect back to step 1
    header("Location: campaign_create.php?step=1");
    exit;
}

// Handle STEP 2 form submission (Add Recipients)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2 && isset($_POST['selected_respondents'])) {
    $selected_ids = array_map('intval', $_POST['selected_respondents']);
    
    if (empty($selected_ids)) {
        $_SESSION['campaign_error'] = 'Please select at least one respondent';
        header("Location: campaign_create.php?step=2&campaign_id=$campaign_id");
        exit;
    } else {
        try {
            $db = getDB();
            
            // Generate unique tokens and create recipient records
            $db->beginTransaction();
            
            foreach ($selected_ids as $respondent_id) {
                // Generate unique token
                $token = bin2hex(random_bytes(32));
                
                // Check if already added
                $checkStmt = $db->prepare("SELECT id FROM campaign_recipients WHERE campaign_id = ? AND respondent_id = ?");
                $checkStmt->execute([$campaign_id, $respondent_id]);
                if (!$checkStmt->fetch()) {
                    $insertStmt = $db->prepare("
                        INSERT INTO campaign_recipients (campaign_id, respondent_id, token)
                        VALUES (?, ?, ?)
                    ");
                    $insertStmt->execute([$campaign_id, $respondent_id, $token]);
                }
            }
            
            // Update campaign recipient count
            $countStmt = $db->query("SELECT COUNT(*) as count FROM campaign_recipients WHERE campaign_id = $campaign_id");
            $count = $countStmt->fetch()['count'];
            $updateStmt = $db->prepare("UPDATE campaigns SET recipient_count = ? WHERE id = ?");
            $updateStmt->execute([$count, $campaign_id]);
            
            $db->commit();
            
            error_log("Recipients added successfully to campaign $campaign_id");
            
            // Redirect to campaign view
            header("Location: campaign_view.php?id=$campaign_id&success=recipients_added");
            exit;
            
        } catch (Exception $e) {
            $db->rollBack();
            error_log("Failed to add recipients: " . $e->getMessage());
            $_SESSION['campaign_error'] = 'Failed to add recipients: ' . $e->getMessage();
            header("Location: campaign_create.php?step=2&campaign_id=$campaign_id");
            exit;
        }
    }
}

// Now include header and get full admin info
$pageTitle = 'Create Campaign';
require_once __DIR__ . '/includes/header.php';

$currentAdmin = getCurrentAdmin();
$success = '';
$error = $_SESSION['campaign_error'] ?? '';
unset($_SESSION['campaign_error']); // Clear the error after displaying

try {
    $db = getDB();
    
    // Step 2: Select recipients
    if ($step === 2 && $campaign_id > 0) {
        // Get campaign info
        $campaignStmt = $db->prepare("SELECT * FROM campaigns WHERE id = ?");
        $campaignStmt->execute([$campaign_id]);
        $campaign = $campaignStmt->fetch();
        
        if (!$campaign) {
            header('Location: campaigns.php');
            exit;
        }
        
        // Get filter parameters
        $filters = [
            'region' => $_GET['region'] ?? '',
            'postcode' => trim($_GET['postcode'] ?? ''),
            'county' => trim($_GET['county'] ?? ''),
            'year_from' => $_GET['year_from'] ?? '',
            'year_to' => $_GET['year_to'] ?? '',
            'gender' => $_GET['gender'] ?? '',
            'disability' => $_GET['disability'] ?? '',
            'has_children' => $_GET['has_children'] ?? '',
            'occupation' => $_GET['occupation'] ?? '',
            'lgbtq' => $_GET['lgbtq'] ?? '',
        ];
        
        // Build WHERE clause (same as respondents.php)
        $where = ["unsubscribed = 0"];
        $params = [];
        
        if (!empty($filters['region'])) {
            $where[] = "region = ?";
            $params[] = $filters['region'];
        }
        if (!empty($filters['postcode'])) {
            $where[] = "postcode LIKE ?";
            $params[] = "%{$filters['postcode']}%";
        }
        if (!empty($filters['county'])) {
            $where[] = "county LIKE ?";
            $params[] = "%{$filters['county']}%";
        }
        
        $current_year = (int)date('Y');
        if (!empty($filters['year_from'])) {
            $birth_year_to = $current_year - (int)$filters['year_from'];
            $where[] = "year_of_birth <= ?";
            $params[] = $birth_year_to;
        }
        if (!empty($filters['year_to'])) {
            $birth_year_from = $current_year - (int)$filters['year_to'];
            $where[] = "year_of_birth >= ?";
            $params[] = $birth_year_from;
        }
        if (!empty($filters['gender'])) {
            $where[] = "gender = ?";
            $params[] = $filters['gender'];
        }
        if (!empty($filters['disability'])) {
            $where[] = "disability_status = ?";
            $params[] = $filters['disability'];
        }
        if ($filters['has_children'] !== '') {
            $where[] = "has_children = ?";
            $params[] = ($filters['has_children'] === 'yes') ? 1 : 0;
        }
        if (!empty($filters['occupation'])) {
            $where[] = "(occupation = ? OR chief_income_earner_occupation = ?)";
            $params[] = $filters['occupation'];
            $params[] = $filters['occupation'];
        }
        if ($filters['lgbtq'] !== '') {
            if ($filters['lgbtq'] === 'null') {
                $where[] = "lgbtq_status IS NULL";
            } else {
                $where[] = "lgbtq_status = ?";
                $params[] = $filters['lgbtq'];
            }
        }
        
        $whereClause = implode(' AND ', $where);
        
        // Get matching respondents
        $query = "SELECT id, first_name, last_name, email, region, year_of_birth, gender 
                  FROM respondents 
                  WHERE $whereClause
                  ORDER BY created_at DESC
                  LIMIT 500";
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $matching_respondents = $stmt->fetchAll();
        
        // Get already selected recipients
        $selectedStmt = $db->prepare("SELECT respondent_id FROM campaign_recipients WHERE campaign_id = ?");
        $selectedStmt->execute([$campaign_id]);
        $already_selected = $selectedStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get unique values for filters
        $regionsStmt = $db->query("SELECT DISTINCT region FROM respondents WHERE unsubscribed = 0 ORDER BY region");
        $regions = $regionsStmt->fetchAll(PDO::FETCH_COLUMN);
        
        $occupationsStmt = $db->query("SELECT DISTINCT occupation FROM respondents WHERE unsubscribed = 0 ORDER BY occupation");
        $occupations = $occupationsStmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
} catch (Exception $e) {
    $error = 'Error: ' . $e->getMessage();
    error_log('Campaign create error: ' . $e->getMessage());
}
?>

<div class="max-w-6xl mx-auto">
    <?php if ($step === 1): ?>
        <!-- Step 1: Campaign Details -->
        <div class="bg-white rounded-lg shadow-md p-8">
            <div class="mb-6">
                <div class="flex items-center mb-4">
                    <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center font-bold">1</div>
                    <div class="ml-3">
                        <h2 class="text-xl font-bold text-gray-800">Campaign Details</h2>
                        <p class="text-sm text-gray-600">Enter basic information about your campaign</p>
                    </div>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['debug'])): ?>
                <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-6">
                    <strong>Debug Info:</strong><br>
                    Step: <?php echo $step; ?><br>
                    POST Method: <?php echo $_SERVER['REQUEST_METHOD'] ?? 'Not set'; ?><br>
                    Campaign ID: <?php echo $campaign_id; ?><br>
                    Current Admin ID: <?php echo $currentAdmin['id'] ?? 'Not set'; ?><br>
                    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                        Form Data:<br>
                        - Name: <?php echo htmlspecialchars($_POST['name'] ?? 'Not set'); ?><br>
                        - Client: <?php echo htmlspecialchars($_POST['client_name'] ?? 'Not set'); ?><br>
                        - Type: <?php echo htmlspecialchars($_POST['campaign_type'] ?? 'Not set'); ?><br>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="campaign_create.php?step=1" class="space-y-6">
                <!-- Debug info to see if form is submitting -->
                <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                    <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-4">
                        Form submitted! Processing...
                    </div>
                <?php endif; ?>
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Campaign Name *</label>
                    <input type="text" id="name" name="name" required
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                           placeholder="e.g., Health Experiences Research Q1 2026"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="client_name" class="block text-sm font-medium text-gray-700 mb-2">Client Name *</label>
                    <input type="text" id="client_name" name="client_name" required
                           value="<?php echo htmlspecialchars($_POST['client_name'] ?? ''); ?>"
                           placeholder="Client or company name"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="campaign_type" class="block text-sm font-medium text-gray-700 mb-2">Group Type</label>
                        <select id="campaign_type" name="campaign_type"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Select type...</option>
                            <option value="Online Groups" <?php echo ($_POST['campaign_type'] ?? '') === 'Online Groups' ? 'selected' : ''; ?>>Online Groups</option>
                            <option value="Focus Groups" <?php echo ($_POST['campaign_type'] ?? '') === 'Focus Groups' ? 'selected' : ''; ?>>Focus Groups</option>
                            <option value="In-Person Interview" <?php echo ($_POST['campaign_type'] ?? '') === 'In-Person Interview' ? 'selected' : ''; ?>>In-Person Interview</option>
                            <option value="Phone Interview" <?php echo ($_POST['campaign_type'] ?? '') === 'Phone Interview' ? 'selected' : ''; ?>>Phone Interview</option>
                            <option value="Product Testing" <?php echo ($_POST['campaign_type'] ?? '') === 'Product Testing' ? 'selected' : ''; ?>>Product Testing</option>
                            <option value="Survey" <?php echo ($_POST['campaign_type'] ?? '') === 'Survey' ? 'selected' : ''; ?>>Survey</option>
                        </select>
                    </div>

                    <div>
                        <label for="location" class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                        <input type="text" id="location" name="location"
                               value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>"
                               placeholder="e.g., Nottingham & Derby, Online"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label for="campaign_date" class="block text-sm font-medium text-gray-700 mb-2">Date</label>
                        <input type="date" id="campaign_date" name="campaign_date"
                               value="<?php echo htmlspecialchars($_POST['campaign_date'] ?? ''); ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="duration_minutes" class="block text-sm font-medium text-gray-700 mb-2">Duration (minutes)</label>
                        <input type="number" id="duration_minutes" name="duration_minutes" min="1" max="600"
                               value="<?php echo htmlspecialchars($_POST['duration_minutes'] ?? ''); ?>"
                               placeholder="e.g., 60"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="payment_amount" class="block text-sm font-medium text-gray-700 mb-2">Payment (£)</label>
                        <input type="number" id="payment_amount" name="payment_amount" min="0" max="10000" step="0.01"
                               value="<?php echo htmlspecialchars($_POST['payment_amount'] ?? ''); ?>"
                               placeholder="e.g., 40.00"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea id="notes" name="notes" rows="4"
                              placeholder="Additional notes about this campaign..."
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                </div>

                <div class="flex items-center space-x-4">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                        Next: Select Recipients →
                    </button>
                    <a href="campaigns.php" class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                        Cancel
                    </a>
                </div>
            </form>
        </div>

    <?php elseif ($step === 2 && $campaign_id > 0): ?>
        <!-- Step 2: Select Recipients -->
        <div class="space-y-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center mb-4">
                    <div class="w-8 h-8 bg-green-600 text-white rounded-full flex items-center justify-center font-bold">2</div>
                    <div class="ml-3">
                        <h2 class="text-xl font-bold text-gray-800">Select Recipients</h2>
                        <p class="text-sm text-gray-600">Campaign: <?php echo htmlspecialchars($campaign['name']); ?></p>
                    </div>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Filter Respondents</h3>
                <form method="GET" action="campaign_create.php" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <input type="hidden" name="step" value="2">
                    <input type="hidden" name="campaign_id" value="<?php echo $campaign_id; ?>">

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Region</label>
                        <select name="region" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <option value="">All Regions</option>
                            <?php foreach ($regions as $r): ?>
                                <option value="<?php echo htmlspecialchars($r); ?>" <?php echo $filters['region'] === $r ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($r); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Postcode</label>
                        <input type="text" name="postcode" value="<?php echo htmlspecialchars($filters['postcode']); ?>" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">County</label>
                        <input type="text" name="county" value="<?php echo htmlspecialchars($filters['county']); ?>" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Age From</label>
                        <input type="number" name="year_from" value="<?php echo htmlspecialchars($filters['year_from']); ?>" 
                               min="18" max="100" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Age To</label>
                        <input type="number" name="year_to" value="<?php echo htmlspecialchars($filters['year_to']); ?>" 
                               min="18" max="100" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Gender</label>
                        <select name="gender" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <option value="">All</option>
                            <option value="male" <?php echo $filters['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo $filters['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo $filters['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Disability</label>
                        <select name="disability" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <option value="">All</option>
                            <option value="yes" <?php echo $filters['disability'] === 'yes' ? 'selected' : ''; ?>>Yes</option>
                            <option value="no" <?php echo $filters['disability'] === 'no' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Has Children</label>
                        <select name="has_children" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <option value="">All</option>
                            <option value="yes" <?php echo $filters['has_children'] === 'yes' ? 'selected' : ''; ?>>Yes</option>
                            <option value="no" <?php echo $filters['has_children'] === 'no' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Occupation</label>
                        <select name="occupation" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <option value="">All</option>
                            <?php foreach ($occupations as $occ): ?>
                                <option value="<?php echo htmlspecialchars($occ); ?>" <?php echo $filters['occupation'] === $occ ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($occ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="lg:col-span-3">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                            Apply Filters
                        </button>
                        <a href="campaign_create.php?step=2&campaign_id=<?php echo $campaign_id; ?>" 
                           class="bg-gray-200 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-300 transition ml-2">
                            Clear Filters
                        </a>
                    </div>
                </form>
            </div>

            <!-- Matching Respondents -->
            <form method="POST" action="campaign_create.php?step=2&campaign_id=<?php echo $campaign_id; ?>">
                <div class="bg-white rounded-lg shadow-md">
                    <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-800">
                            Matching Respondents (<?php echo count($matching_respondents); ?>)
                        </h3>
                        <div>
                            <button type="button" onclick="selectAll()" class="text-sm text-blue-600 hover:text-blue-800 mr-4">Select All</button>
                            <button type="button" onclick="deselectAll()" class="text-sm text-gray-600 hover:text-gray-800">Deselect All</button>
                        </div>
                    </div>

                    <?php if (empty($matching_respondents)): ?>
                        <div class="p-8 text-center text-gray-500">
                            No respondents match your filters. Try adjusting your criteria.
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto max-h-96 overflow-y-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50 sticky top-0">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">
                                            <input type="checkbox" id="select_all" onchange="toggleAll(this)">
                                        </th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Name</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Email</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Age</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Region</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Gender</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($matching_respondents as $r): 
                                        $age = (int)date('Y') - (int)$r['year_of_birth'];
                                        $is_selected = in_array($r['id'], $already_selected);
                                    ?>
                                        <tr class="<?php echo $is_selected ? 'bg-green-50' : ''; ?> hover:bg-gray-50">
                                            <td class="px-4 py-3">
                                                <?php if ($is_selected): ?>
                                                    <span class="text-green-600 text-xs">✓ Selected</span>
                                                <?php else: ?>
                                                    <input type="checkbox" name="selected_respondents[]" 
                                                           value="<?php echo $r['id']; ?>" 
                                                           class="respondent-checkbox">
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?></td>
                                            <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($r['email']); ?></td>
                                            <td class="px-4 py-3 text-sm text-gray-600"><?php echo $age; ?></td>
                                            <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($r['region']); ?></td>
                                            <td class="px-4 py-3 text-sm text-gray-600 capitalize"><?php echo htmlspecialchars($r['gender']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="p-6 border-t border-gray-200 bg-gray-50">
                            <div class="flex items-center justify-between">
                                <p class="text-sm text-gray-600">
                                    <span id="selected_count">0</span> respondent(s) selected
                                </p>
                                <div class="space-x-3">
                                    <a href="campaign_view.php?id=<?php echo $campaign_id; ?>" 
                                       class="bg-gray-200 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-300 transition">
                                        Skip for Now
                                    </a>
                                    <button type="submit" 
                                            class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition">
                                        Add Selected Recipients
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleAll(checkbox) {
    const checkboxes = document.querySelectorAll('.respondent-checkbox');
    checkboxes.forEach(cb => cb.checked = checkbox.checked);
    updateSelectedCount();
}

function selectAll() {
    document.querySelectorAll('.respondent-checkbox').forEach(cb => cb.checked = true);
    document.getElementById('select_all').checked = true;
    updateSelectedCount();
}

function deselectAll() {
    document.querySelectorAll('.respondent-checkbox').forEach(cb => cb.checked = false);
    document.getElementById('select_all').checked = false;
    updateSelectedCount();
}

function updateSelectedCount() {
    const checked = document.querySelectorAll('.respondent-checkbox:checked').length;
    document.getElementById('selected_count').textContent = checked;
}

// Update count on checkbox change
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.respondent-checkbox').forEach(cb => {
        cb.addEventListener('change', updateSelectedCount);
    });
    updateSelectedCount();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
