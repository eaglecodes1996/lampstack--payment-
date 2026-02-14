<?php
/**
 * Respondent Reset Password
 */

$pageTitle = 'Reset password';
require_once __DIR__ . '/includes/respondent_auth.php';
require_once __DIR__ . '/database/db_connection.php';

// Redirect if already logged in
if (isRespondentLoggedIn()) {
    header('Location: profile.php');
    exit;
}

$error = '';
$success = '';

$token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
if (!is_string($token)) {
    $token = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null, 'reset_password')) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } elseif ($token === '') {
        $error = 'This reset link is invalid. Please request a new one.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $db = getDB();
            $tokenHash = hash('sha256', $token);

            $stmt = $db->prepare("
                SELECT id, respondent_id, expires_at
                FROM respondent_password_resets
                WHERE token_hash = ?
                LIMIT 1
            ");
            $stmt->execute([$tokenHash]);
            $row = $stmt->fetch();

            if (!$row) {
                $error = 'This reset link is invalid or has expired. Please request a new one.';
            } elseif (strtotime((string)$row['expires_at']) < time()) {
                // Cleanup expired token
                $db->prepare("DELETE FROM respondent_password_resets WHERE id = ?")->execute([(int)$row['id']]);
                $error = 'This reset link has expired. Please request a new one.';
            } else {
                $respondentId = (int)$row['respondent_id'];
                $newHash = password_hash($password, PASSWORD_DEFAULT);

                $db->prepare("UPDATE respondents SET password_hash = ?, updated_at = NOW() WHERE id = ?")
                   ->execute([$newHash, $respondentId]);

                // Invalidate all reset tokens for this respondent
                $db->prepare("DELETE FROM respondent_password_resets WHERE respondent_id = ?")
                   ->execute([$respondentId]);

                header('Location: login.php?reset=1');
                exit;
            }
        } catch (Exception $e) {
            error_log('Reset password error: ' . $e->getMessage());
            $error = 'An error occurred. Please try again.';
        }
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
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
    <header class="bg-white shadow-sm sticky top-0 z-50">
        <nav class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <a href="index.php" class="text-2xl font-bold text-blue-600 hover:text-blue-700 transition">Sparrow Research Limited</a>
                <a href="login.php" class="text-gray-700 hover:text-blue-600 transition font-medium flex items-center">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Back to Login
                </a>
            </div>
        </nav>
    </header>

    <section class="py-12 bg-gradient-to-br from-gray-50 to-blue-50 min-h-screen">
        <div class="container mx-auto px-4 max-w-md">
            <div class="bg-white rounded-lg shadow-lg p-8 md:p-10 border border-gray-100">
                <div class="text-center mb-8">
                    <h1 class="text-3xl md:text-4xl font-bold mb-3 text-gray-800">Reset your password</h1>
                    <p class="text-gray-600">Choose a new password for your account.</p>
                </div>

                <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                        <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($token === ''): ?>
                    <div class="text-center">
                        <a href="forgot_password.php" class="text-blue-600 hover:text-blue-800 font-semibold underline">
                            Request a new reset link
                        </a>
                    </div>
                <?php else: ?>
                    <form method="POST" action="reset_password.php?token=<?php echo urlencode($token); ?>" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken('reset_password')); ?>">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-2">New password *</label>
                            <input type="password" id="password" name="password" required minlength="6"
                                   placeholder="Minimum 6 characters"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">Confirm password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6"
                                   placeholder="Re-enter your new password"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <button type="submit"
                                class="w-full bg-blue-600 text-white px-6 py-4 rounded-lg font-semibold hover:bg-blue-700 transition text-lg shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                            Update Password
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <footer class="bg-gray-800 text-gray-300 py-8 mt-12">
        <div class="container mx-auto px-4 text-center">
            <p>&copy; 2010-<?php echo date('Y'); ?> Sparrow Research Limited. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>

