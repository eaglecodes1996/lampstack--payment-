<?php
/**
 * Campaign Questions Management
 * Day 9: Add 1-5 questions per campaign
 */

$pageTitle = 'Campaign Questions';
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/../database/db_connection.php';

$campaign_id = (int)($_GET['id'] ?? 0);
$success = '';
$error = '';

if ($campaign_id === 0) {
    header('Location: campaigns.php');
    exit;
}

try {
    $db = getDB();
    
    // Get campaign info
    $campaignStmt = $db->prepare("SELECT * FROM campaigns WHERE id = ?");
    $campaignStmt->execute([$campaign_id]);
    $campaign = $campaignStmt->fetch();
    
    if (!$campaign) {
        header('Location: campaigns.php');
        exit;
    }
    
    // Get existing questions
    $questionsStmt = $db->prepare("
        SELECT * FROM campaign_questions 
        WHERE campaign_id = ? 
        ORDER BY display_order ASC
    ");
    $questionsStmt->execute([$campaign_id]);
    $questions = $questionsStmt->fetchAll();
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add' || $action === 'edit') {
            $question_id = $action === 'edit' ? (int)$_POST['question_id'] : 0;
            $question_text = trim($_POST['question_text'] ?? '');
            $question_type = $_POST['question_type'] ?? '';
            $display_order = (int)($_POST['display_order'] ?? 1);
            $is_required = isset($_POST['is_required']) ? 1 : 0;
            $options = [];
            
            // Validate
            if (empty($question_text)) {
                $error = 'Question text is required';
            } elseif (!in_array($question_type, ['yes_no', 'single_choice', 'short_text'])) {
                $error = 'Invalid question type';
            } elseif ($display_order < 1 || $display_order > 5) {
                $error = 'Display order must be between 1 and 5';
            } else {
                // Process options for single_choice
                if ($question_type === 'single_choice') {
                    $options_input = $_POST['options'] ?? '';
                    $options_list = array_filter(array_map('trim', explode("\n", $options_input)));
                    if (count($options_list) < 2) {
                        $error = 'Single choice questions need at least 2 options';
                    } else {
                        $options = array_values($options_list);
                    }
                }
                
                if (empty($error)) {
                    if ($action === 'add') {
                        // Check if we already have 5 questions
                        if (count($questions) >= 5) {
                            $error = 'Maximum 5 questions per campaign';
                        } else {
                            // Check if display_order is already taken
                            $orderCheck = $db->prepare("SELECT id FROM campaign_questions WHERE campaign_id = ? AND display_order = ?");
                            $orderCheck->execute([$campaign_id, $display_order]);
                            if ($orderCheck->fetch()) {
                                $error = "Display order $display_order is already taken";
                            } else {
                                $insertStmt = $db->prepare("
                                    INSERT INTO campaign_questions (campaign_id, question_text, question_type, options, display_order, is_required)
                                    VALUES (?, ?, ?, ?, ?, ?)
                                ");
                                $options_json = $question_type === 'single_choice' ? json_encode($options) : null;
                                $insertStmt->execute([
                                    $campaign_id,
                                    $question_text,
                                    $question_type,
                                    $options_json,
                                    $display_order,
                                    $is_required
                                ]);
                                $success = 'Question added successfully!';
                            }
                        }
                    } else {
                        // Edit existing question
                        $updateStmt = $db->prepare("
                            UPDATE campaign_questions 
                            SET question_text = ?, question_type = ?, options = ?, display_order = ?, is_required = ?
                            WHERE id = ? AND campaign_id = ?
                        ");
                        $options_json = $question_type === 'single_choice' ? json_encode($options) : null;
                        $updateStmt->execute([
                            $question_text,
                            $question_type,
                            $options_json,
                            $display_order,
                            $is_required,
                            $question_id,
                            $campaign_id
                        ]);
                        $success = 'Question updated successfully!';
                    }
                    
                    // Refresh questions list
                    $questionsStmt->execute([$campaign_id]);
                    $questions = $questionsStmt->fetchAll();
                }
            }
        } elseif ($action === 'delete') {
            $question_id = (int)$_POST['question_id'];
            $deleteStmt = $db->prepare("DELETE FROM campaign_questions WHERE id = ? AND campaign_id = ?");
            $deleteStmt->execute([$question_id, $campaign_id]);
            $success = 'Question deleted successfully!';
            
            // Refresh questions list
            $questionsStmt->execute([$campaign_id]);
            $questions = $questionsStmt->fetchAll();
        } elseif ($action === 'reorder') {
            // Reorder questions
            $new_orders = $_POST['order'] ?? [];
            foreach ($new_orders as $qid => $new_order) {
                $qid = (int)$qid;
                $new_order = (int)$new_order;
                if ($new_order >= 1 && $new_order <= 5) {
                    $updateStmt = $db->prepare("UPDATE campaign_questions SET display_order = ? WHERE id = ? AND campaign_id = ?");
                    $updateStmt->execute([$new_order, $qid, $campaign_id]);
                }
            }
            $success = 'Questions reordered successfully!';
            
            // Refresh questions list
            $questionsStmt->execute([$campaign_id]);
            $questions = $questionsStmt->fetchAll();
        }
    }
    
    // Parse options for display
    foreach ($questions as &$q) {
        if (!empty($q['options'])) {
            $q['options_array'] = json_decode($q['options'], true);
        } else {
            $q['options_array'] = [];
        }
    }
    unset($q);
    
} catch (Exception $e) {
    $error = 'Error: ' . $e->getMessage();
    error_log('Campaign questions error: ' . $e->getMessage());
    $questions = [];
}
?>

<div class="max-w-4xl mx-auto space-y-6">
    <!-- Back Button -->
    <div>
        <a href="campaign_view.php?id=<?php echo $campaign_id; ?>" class="text-blue-600 hover:text-blue-800 flex items-center">
            <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Back to Campaign
        </a>
    </div>

    <!-- Header -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-2">Campaign Questions</h2>
        <p class="text-gray-600">Campaign: <?php echo htmlspecialchars($campaign['name']); ?></p>
        <p class="text-sm text-gray-500 mt-1">You can add up to 5 questions per campaign</p>
    </div>

    <?php if ($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
            <strong>Success!</strong> <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- Existing Questions -->
    <?php if (!empty($questions)): ?>
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800">Current Questions (<?php echo count($questions); ?>/5)</h3>
            </div>
            
            <div class="divide-y divide-gray-200">
                <?php foreach ($questions as $q): ?>
                    <div class="p-6">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3 mb-2">
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-semibold">
                                        Question <?php echo $q['display_order']; ?>
                                    </span>
                                    <?php if ($q['is_required']): ?>
                                        <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs">Required</span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded text-xs">Optional</span>
                                    <?php endif; ?>
                                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded text-xs capitalize">
                                        <?php echo str_replace('_', ' ', $q['question_type']); ?>
                                    </span>
                                </div>
                                <p class="text-gray-800 font-medium mb-2"><?php echo htmlspecialchars($q['question_text']); ?></p>
                                
                                <?php if ($q['question_type'] === 'single_choice' && !empty($q['options_array'])): ?>
                                    <div class="mt-2">
                                        <p class="text-sm text-gray-600 mb-1">Options:</p>
                                        <ul class="list-disc list-inside text-sm text-gray-600">
                                            <?php foreach ($q['options_array'] as $option): ?>
                                                <li><?php echo htmlspecialchars($option); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="flex space-x-2">
                                <button onclick="editQuestion(<?php echo $q['id']; ?>)" 
                                        class="text-blue-600 hover:text-blue-800 text-sm">Edit</button>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this question?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="question_id" value="<?php echo $q['id']; ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-800 text-sm">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Add/Edit Question Form -->
    <?php if (count($questions) < 5): ?>
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">
                <?php echo isset($_GET['edit']) ? 'Edit Question' : 'Add New Question'; ?>
            </h3>
            
            <?php
            $editing_question = null;
            if (isset($_GET['edit'])) {
                $edit_id = (int)$_GET['edit'];
                foreach ($questions as $q) {
                    if ($q['id'] === $edit_id) {
                        $editing_question = $q;
                        break;
                    }
                }
            }
            ?>
            
            <form method="POST" action="campaign_questions.php?id=<?php echo $campaign_id; ?>" class="space-y-6">
                <input type="hidden" name="action" value="<?php echo $editing_question ? 'edit' : 'add'; ?>">
                <?php if ($editing_question): ?>
                    <input type="hidden" name="question_id" value="<?php echo $editing_question['id']; ?>">
                <?php endif; ?>
                
                <div>
                    <label for="question_text" class="block text-sm font-medium text-gray-700 mb-2">Question Text *</label>
                    <textarea id="question_text" name="question_text" required rows="3"
                              placeholder="Enter your question here..."
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"><?php 
                        echo htmlspecialchars($editing_question['question_text'] ?? ''); 
                    ?></textarea>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="question_type" class="block text-sm font-medium text-gray-700 mb-2">Question Type *</label>
                        <select id="question_type" name="question_type" required
                                onchange="toggleOptionsField()"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Select type</option>
                            <option value="yes_no" <?php echo ($editing_question['question_type'] ?? '') === 'yes_no' ? 'selected' : ''; ?>>Yes/No</option>
                            <option value="single_choice" <?php echo ($editing_question['question_type'] ?? '') === 'single_choice' ? 'selected' : ''; ?>>Single Choice</option>
                            <option value="short_text" <?php echo ($editing_question['question_type'] ?? '') === 'short_text' ? 'selected' : ''; ?>>Short Text</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="display_order" class="block text-sm font-medium text-gray-700 mb-2">Display Order *</label>
                        <select id="display_order" name="display_order" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <?php
                            $used_orders = array_column($questions, 'display_order');
                            if ($editing_question) {
                                $used_orders = array_diff($used_orders, [$editing_question['display_order']]);
                            }
                            for ($i = 1; $i <= 5; $i++):
                                $selected = ($editing_question && $editing_question['display_order'] == $i) ? 'selected' : '';
                                $disabled = (!$editing_question && in_array($i, $used_orders)) ? 'disabled' : '';
                            ?>
                                <option value="<?php echo $i; ?>" <?php echo $selected . ' ' . $disabled; ?>>
                                    <?php echo $i; ?><?php echo $disabled ? ' (taken)' : ''; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Options field (for single_choice) -->
                <div id="options_container" style="display: none;">
                    <label for="options" class="block text-sm font-medium text-gray-700 mb-2">Options (one per line) *</label>
                    <textarea id="options" name="options" rows="4"
                              placeholder="Option 1&#10;Option 2&#10;Option 3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"><?php 
                        if ($editing_question && $editing_question['question_type'] === 'single_choice' && !empty($editing_question['options_array'])) {
                            echo htmlspecialchars(implode("\n", $editing_question['options_array']));
                        }
                    ?></textarea>
                    <p class="text-xs text-gray-500 mt-1">Enter each option on a new line. Minimum 2 options required.</p>
                </div>
                
                <div>
                    <label class="flex items-center">
                        <input type="checkbox" name="is_required" value="1"
                               <?php echo ($editing_question['is_required'] ?? true) ? 'checked' : ''; ?>
                               class="mr-2">
                        <span class="text-sm text-gray-700">Required question</span>
                    </label>
                </div>
                
                <div class="flex items-center space-x-4">
                    <button type="submit" 
                            class="bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                        <?php echo $editing_question ? 'Update Question' : 'Add Question'; ?>
                    </button>
                    <?php if ($editing_question): ?>
                        <a href="campaign_questions.php?id=<?php echo $campaign_id; ?>" 
                           class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                            Cancel
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
            <p class="text-yellow-800">
                <strong>Maximum reached:</strong> You have added 5 questions. Delete a question to add more.
            </p>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleOptionsField() {
    const questionType = document.getElementById('question_type').value;
    const optionsContainer = document.getElementById('options_container');
    const optionsField = document.getElementById('options');
    
    if (questionType === 'single_choice') {
        optionsContainer.style.display = 'block';
        optionsField.required = true;
    } else {
        optionsContainer.style.display = 'none';
        optionsField.required = false;
    }
}

function editQuestion(questionId) {
    window.location.href = 'campaign_questions.php?id=<?php echo $campaign_id; ?>&edit=' + questionId;
}

// Initialize options field visibility
document.addEventListener('DOMContentLoaded', function() {
    toggleOptionsField();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
