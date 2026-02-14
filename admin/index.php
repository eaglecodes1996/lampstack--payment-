<?php
/**
 * Admin Dashboard
 */

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/../database/db_connection.php';

try {
    $db = getDB();
    
    // Get statistics
    $stats = [];
    
    // Total respondents
    $stmt = $db->query("SELECT COUNT(*) as count FROM respondents WHERE unsubscribed = 0");
    $stats['total_respondents'] = $stmt->fetch()['count'];
    
    // Active campaigns
    $stmt = $db->query("SELECT COUNT(*) as count FROM campaigns WHERE status IN ('active', 'sent')");
    $stats['active_campaigns'] = $stmt->fetch()['count'];
    
    // Recent registrations (last 7 days)
    $stmt = $db->query("SELECT COUNT(*) as count FROM respondents WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND unsubscribed = 0");
    $stats['recent_registrations'] = $stmt->fetch()['count'];
    
    // Total campaigns
    $stmt = $db->query("SELECT COUNT(*) as count FROM campaigns");
    $stats['total_campaigns'] = $stmt->fetch()['count'];
    
    // Recent respondents
    $stmt = $db->query("SELECT id, first_name, last_name, email, region, created_at FROM respondents WHERE unsubscribed = 0 ORDER BY created_at DESC LIMIT 10");
    $recent_respondents = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = 'Error loading dashboard data: ' . $e->getMessage();
    $stats = ['total_respondents' => 0, 'active_campaigns' => 0, 'recent_registrations' => 0, 'total_campaigns' => 0];
    $recent_respondents = [];
}
?>

<div class="space-y-6">
    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Respondents</p>
                    <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo number_format($stats['total_respondents']); ?></p>
                </div>
                <div class="bg-blue-100 rounded-full p-3">
                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Active Campaigns</p>
                    <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo number_format($stats['active_campaigns']); ?></p>
                </div>
                <div class="bg-green-100 rounded-full p-3">
                    <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Recent Registrations</p>
                    <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo number_format($stats['recent_registrations']); ?></p>
                    <p class="text-xs text-gray-500 mt-1">Last 7 days</p>
                </div>
                <div class="bg-purple-100 rounded-full p-3">
                    <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-orange-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Campaigns</p>
                    <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo number_format($stats['total_campaigns']); ?></p>
                </div>
                <div class="bg-orange-100 rounded-full p-3">
                    <svg class="w-8 h-8 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Registrations -->
    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Recent Registrations</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Region</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Registered</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($recent_respondents)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-gray-500">No respondents yet</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_respondents as $respondent): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($respondent['first_name'] . ' ' . $respondent['last_name']); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600"><?php echo htmlspecialchars($respondent['email']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600"><?php echo htmlspecialchars($respondent['region']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600">
                                        <?php echo date('M j, Y', strtotime($respondent['created_at'])); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <a href="respondents.php?view=<?php echo $respondent['id']; ?>" class="text-blue-600 hover:text-blue-800">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Quick Actions</h3>
            <div class="space-y-3">
                <a href="respondents.php" class="block w-full bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 transition text-center font-medium">
                    View All Respondents
                </a>
                <a href="campaigns.php?action=create" class="block w-full bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 transition text-center font-medium">
                    Create New Campaign
                </a>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">System Status</h3>
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-600">Database</span>
                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs font-medium">Connected</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-600">Last Login</span>
                    <span class="text-sm text-gray-800"><?php echo date('M j, Y g:i A'); ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
