<?php
/**
 * Campaigns Management
 * Day 8: Campaign creation and recipient selection
 */

$pageTitle = 'Campaigns';
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/../database/db_connection.php';

$action = $_GET['action'] ?? 'list';
$currentAdmin = getCurrentAdmin();

try {
    $db = getDB();
    
    // Get all campaigns
    $campaignsStmt = $db->query("
        SELECT c.*, 
               COUNT(cr.id) as recipient_count,
               COUNT(CASE WHEN cr.responded = 1 THEN 1 END) as responded_count
        FROM campaigns c
        LEFT JOIN campaign_recipients cr ON c.id = cr.campaign_id
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ");
    $campaigns = $campaignsStmt->fetchAll();
    
} catch (Exception $e) {
    $error = 'Error loading campaigns: ' . $e->getMessage();
    $campaigns = [];
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Campaigns</h2>
            <p class="text-sm text-gray-600 mt-1">Manage your research campaigns</p>
        </div>
        <a href="campaign_create.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
            + Create New Campaign
        </a>
    </div>

    <!-- Campaigns List -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Campaign Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Client</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Recipients</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Responses</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($campaigns)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                            No campaigns yet. <a href="campaign_create.php" class="text-blue-600 hover:underline">Create your first campaign</a>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($campaigns as $campaign): 
                        $statusColors = [
                            'draft' => 'bg-gray-100 text-gray-800',
                            'active' => 'bg-blue-100 text-blue-800',
                            'sent' => 'bg-green-100 text-green-800',
                            'closed' => 'bg-red-100 text-red-800'
                        ];
                        $statusColor = $statusColors[$campaign['status']] ?? 'bg-gray-100 text-gray-800';
                    ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($campaign['name']); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-600"><?php echo htmlspecialchars($campaign['client_name']); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $statusColor; ?>">
                                    <?php echo ucfirst($campaign['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-600"><?php echo number_format($campaign['recipient_count']); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-600">
                                    <?php echo number_format($campaign['responded_count']); ?>
                                    <?php if ($campaign['recipient_count'] > 0): ?>
                                        <span class="text-gray-400">
                                            (<?php echo round(($campaign['responded_count'] / $campaign['recipient_count']) * 100); ?>%)
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-600">
                                    <?php echo date('M j, Y', strtotime($campaign['created_at'])); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="campaign_view.php?id=<?php echo $campaign['id']; ?>" 
                                   class="text-blue-600 hover:text-blue-800 mr-3">View</a>
                                <?php if ($campaign['status'] === 'draft'): ?>
                                    <a href="campaign_edit.php?id=<?php echo $campaign['id']; ?>" 
                                       class="text-green-600 hover:text-green-800 mr-3">Edit</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
