<?php
/**
 * Respondents Management & Filtering
 * Day 6: Full respondent list with filters
 */

$pageTitle = 'Respondents';
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/../database/db_connection.php';

// Get filter parameters
$search = trim($_GET['search'] ?? '');
$region = $_GET['region'] ?? '';
$postcode = trim($_GET['postcode'] ?? '');
$county = trim($_GET['county'] ?? '');
$year_from = $_GET['year_from'] ?? '';
$year_to = $_GET['year_to'] ?? '';
$gender = $_GET['gender'] ?? '';
$disability = $_GET['disability'] ?? '';
$has_children = $_GET['has_children'] ?? '';
$child_age_from = $_GET['child_age_from'] ?? '';
$child_age_to = $_GET['child_age_to'] ?? '';
$occupation = $_GET['occupation'] ?? '';
$lgbtq = $_GET['lgbtq'] ?? '';
$unsubscribed = $_GET['unsubscribed'] ?? '';

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 25;
$offset = ($page - 1) * $per_page;

try {
    $db = getDB();
    
    // Build WHERE clause
    $where = ["unsubscribed = 0"]; // Default: only show active respondents
    $params = [];
    
    // Search (name, email, phone)
    if (!empty($search)) {
        $where[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    // Region filter
    if (!empty($region)) {
        $where[] = "region = ?";
        $params[] = $region;
    }
    
    // Postcode filter
    if (!empty($postcode)) {
        $where[] = "postcode LIKE ?";
        $params[] = "%$postcode%";
    }
    
    // County filter
    if (!empty($county)) {
        $where[] = "county LIKE ?";
        $params[] = "%$county%";
    }
    
    // Year of birth range (age filter)
    $current_year = (int)date('Y');
    if (!empty($year_from)) {
        $birth_year_to = $current_year - (int)$year_from;
        $where[] = "year_of_birth <= ?";
        $params[] = $birth_year_to;
    }
    if (!empty($year_to)) {
        $birth_year_from = $current_year - (int)$year_to;
        $where[] = "year_of_birth >= ?";
        $params[] = $birth_year_from;
    }
    
    // Gender filter
    if (!empty($gender)) {
        $where[] = "gender = ?";
        $params[] = $gender;
    }
    
    // Disability filter
    if (!empty($disability)) {
        $where[] = "disability_status = ?";
        $params[] = $disability;
    }
    
    // Has children filter
    if ($has_children !== '') {
        $where[] = "has_children = ?";
        $params[] = ($has_children === 'yes') ? 1 : 0;
    }
    
    // Children age range filter (calculated from birth years)
    if (!empty($child_age_from) || !empty($child_age_to)) {
        $where[] = "has_children = 1 AND children_birth_years IS NOT NULL";
        // Note: This is a simplified filter. Full implementation would parse JSON and calculate ages
    }
    
    // Occupation filter
    if (!empty($occupation)) {
        $where[] = "(occupation = ? OR chief_income_earner_occupation = ?)";
        $params[] = $occupation;
        $params[] = $occupation;
    }
    
    // LGBTQ filter
    if ($lgbtq !== '') {
        if ($lgbtq === 'null') {
            $where[] = "lgbtq_status IS NULL";
        } else {
            $where[] = "lgbtq_status = ?";
            $params[] = $lgbtq;
        }
    }
    
    // Unsubscribed filter
    if ($unsubscribed !== '') {
        $where = ["unsubscribed = ?"]; // Replace default
        $params = [($unsubscribed === 'yes') ? 1 : 0];
    }
    
    $whereClause = implode(' AND ', $where);
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM respondents WHERE $whereClause";
    $countStmt = $db->prepare($countQuery);
    $countStmt->execute($params);
    $total = $countStmt->fetch()['total'];
    $total_pages = ceil($total / $per_page);
    
    // Get respondents
    $query = "SELECT id, first_name, last_name, email, phone, region, postcode, county, 
                     year_of_birth, gender, disability_status, has_children, 
                     children_birth_years, occupation, chief_income_earner_occupation, 
                     lgbtq_status, created_at
              FROM respondents 
              WHERE $whereClause
              ORDER BY created_at DESC
              LIMIT ? OFFSET ?";
    
    $stmt = $db->prepare($query);
    $params[] = $per_page;
    $params[] = $offset;
    $stmt->execute($params);
    $respondents = $stmt->fetchAll();
    
    // Get unique values for filter dropdowns
    $regionsStmt = $db->query("SELECT DISTINCT region FROM respondents WHERE unsubscribed = 0 ORDER BY region");
    $regions = $regionsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    $occupationsStmt = $db->query("SELECT DISTINCT occupation FROM respondents WHERE unsubscribed = 0 ORDER BY occupation");
    $occupations = $occupationsStmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (Exception $e) {
    $error = 'Error loading respondents: ' . $e->getMessage();
    $respondents = [];
    $total = 0;
    $total_pages = 0;
    $regions = [];
    $occupations = [];
}

// Calculate age from year of birth
function calculateAge($year_of_birth) {
    return (int)date('Y') - (int)$year_of_birth;
}

// Parse children ages from JSON
function getChildrenAges($children_birth_years_json) {
    if (empty($children_birth_years_json)) return [];
    $years = json_decode($children_birth_years_json, true);
    if (!is_array($years)) return [];
    $current_year = (int)date('Y');
    return array_map(function($year) use ($current_year) {
        return $current_year - (int)$year;
    }, $years);
}
?>

<div class="space-y-6">
    <!-- Header with Actions -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Respondents</h2>
            <p class="text-sm text-gray-600 mt-1">Total: <?php echo number_format($total); ?> respondents</p>
        </div>
        <a href="respondents.php?action=export&<?php echo http_build_query($_GET); ?>" 
           class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
            Export CSV
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Filters</h3>
        <form method="GET" action="respondents.php" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <!-- Search -->
            <div class="lg:col-span-3">
                <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Search by name, email, or phone"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Region -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Region</label>
                <select name="region" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">All Regions</option>
                    <?php foreach ($regions as $r): ?>
                        <option value="<?php echo htmlspecialchars($r); ?>" <?php echo $region === $r ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($r); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Postcode -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Postcode</label>
                <input type="text" name="postcode" value="<?php echo htmlspecialchars($postcode); ?>" 
                       placeholder="e.g. SW1A"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- County -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">County</label>
                <input type="text" name="county" value="<?php echo htmlspecialchars($county); ?>" 
                       placeholder="County name"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Age Range -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Age From</label>
                <input type="number" name="year_from" value="<?php echo htmlspecialchars($year_from); ?>" 
                       placeholder="Min age"
                       min="18" max="100"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Age To</label>
                <input type="number" name="year_to" value="<?php echo htmlspecialchars($year_to); ?>" 
                       placeholder="Max age"
                       min="18" max="100"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Gender -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Gender</label>
                <select name="gender" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">All</option>
                    <option value="male" <?php echo $gender === 'male' ? 'selected' : ''; ?>>Male</option>
                    <option value="female" <?php echo $gender === 'female' ? 'selected' : ''; ?>>Female</option>
                    <option value="other" <?php echo $gender === 'other' ? 'selected' : ''; ?>>Other</option>
                    <option value="prefer_not_to_say" <?php echo $gender === 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                </select>
            </div>

            <!-- Disability -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Disability</label>
                <select name="disability" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">All</option>
                    <option value="yes" <?php echo $disability === 'yes' ? 'selected' : ''; ?>>Yes</option>
                    <option value="no" <?php echo $disability === 'no' ? 'selected' : ''; ?>>No</option>
                    <option value="prefer_not_to_say" <?php echo $disability === 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                </select>
            </div>

            <!-- Has Children -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Has Children</label>
                <select name="has_children" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">All</option>
                    <option value="yes" <?php echo $has_children === 'yes' ? 'selected' : ''; ?>>Yes</option>
                    <option value="no" <?php echo $has_children === 'no' ? 'selected' : ''; ?>>No</option>
                </select>
            </div>

            <!-- Children Age Range -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Child Age From</label>
                <input type="number" name="child_age_from" value="<?php echo htmlspecialchars($child_age_from); ?>" 
                       placeholder="Min age"
                       min="0" max="18"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Child Age To</label>
                <input type="number" name="child_age_to" value="<?php echo htmlspecialchars($child_age_to); ?>" 
                       placeholder="Max age"
                       min="0" max="18"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Occupation -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Occupation</label>
                <select name="occupation" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">All Occupations</option>
                    <?php foreach ($occupations as $occ): ?>
                        <option value="<?php echo htmlspecialchars($occ); ?>" <?php echo $occupation === $occ ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($occ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- LGBTQ -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">LGBTQ Status</label>
                <select name="lgbtq" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">All</option>
                    <option value="yes" <?php echo $lgbtq === 'yes' ? 'selected' : ''; ?>>Yes</option>
                    <option value="no" <?php echo $lgbtq === 'no' ? 'selected' : ''; ?>>No</option>
                    <option value="prefer_not_to_say" <?php echo $lgbtq === 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                    <option value="null" <?php echo $lgbtq === 'null' ? 'selected' : ''; ?>>Not specified</option>
                </select>
            </div>

            <!-- Unsubscribed -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="unsubscribed" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">Active Only</option>
                    <option value="no" <?php echo $unsubscribed === 'no' ? 'selected' : ''; ?>>Active</option>
                    <option value="yes" <?php echo $unsubscribed === 'yes' ? 'selected' : ''; ?>>Unsubscribed</option>
                </select>
            </div>

            <!-- Filter Buttons -->
            <div class="lg:col-span-3 flex space-x-3">
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                    Apply Filters
                </button>
                <a href="respondents.php" class="bg-gray-200 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-300 transition">
                    Clear Filters
                </a>
            </div>
        </form>
    </div>

    <!-- Results Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Age</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Region</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Gender</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Children</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Registered</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($respondents)): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                                No respondents found. <?php if (!empty($search) || !empty($region)): ?>Try adjusting your filters.<?php else: ?>Start by having users register!<?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($respondents as $r): 
                            $age = calculateAge($r['year_of_birth']);
                            $children_ages = getChildrenAges($r['children_birth_years']);
                        ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600"><?php echo htmlspecialchars($r['email']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600"><?php echo $age; ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600"><?php echo htmlspecialchars($r['region']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600 capitalize"><?php echo htmlspecialchars($r['gender']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600">
                                        <?php if ($r['has_children'] && !empty($children_ages)): ?>
                                            <?php echo implode(', ', $children_ages); ?> years
                                        <?php elseif ($r['has_children']): ?>
                                            Yes
                                        <?php else: ?>
                                            No
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600">
                                        <?php echo date('M j, Y', strtotime($r['created_at'])); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <a href="respondent_edit.php?id=<?php echo $r['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-800">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-gray-600">
                        Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $per_page, $total); ?> of <?php echo number_format($total); ?> results
                    </div>
                    <div class="flex space-x-2">
                        <?php if ($page > 1): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                               class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-100">Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                               class="px-4 py-2 border border-gray-300 rounded-lg <?php echo $i === $page ? 'bg-blue-600 text-white' : 'hover:bg-gray-100'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                               class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-100">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
