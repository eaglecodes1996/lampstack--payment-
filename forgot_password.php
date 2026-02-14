<?php
/**
 * Respondent Forgot Password
 */

$pageTitle = 'Forgot password';
require_once __DIR__ . '/includes/respondent_auth.php';
require_once __DIR__ . '/database/db_connection.php';
require_once __DIR__ . '/includes/email.php';

// Redirect if already logged in
if (isRespondentLoggedIn()) {
    header('Location: profile.php');
    exit;
}

$error = '';
$success = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = trim($_POST['email'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null, 'forgot_password')) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } elseif (empty($emailValue) || !filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $emailNorm = strtolower($emailValue);
        $ip = getClientIp();

        // Basic rate limiting (session-backed)
        if (
            !rateLimitAllow('forgot_password', $ip, 5, 900) ||
            !rateLimitAllow('forgot_password_email', $emailNorm, 3, 900)
        ) {
            $error = 'Too many requests. Please wait a bit and try again.';
        } else {
            // Always show the same success message (avoid account enumeration)
            $success = 'If an account exists for that email address, we have sent a password reset link.';

            try {
                $db = getDB();
                $stmt = $db->prepare("SELECT id, email FROM respondents WHERE email = ? LIMIT 1");
                $stmt->execute([$emailNorm]);
                $respondent = $stmt->fetch();

                if ($respondent) {
                    $respondentId = (int)$respondent['id'];

                    // Remove any existing reset tokens for this respondent
                    $db->prepare("DELETE FROM respondent_password_resets WHERE respondent_id = ?")->execute([$respondentId]);

                    $rawToken = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $rawToken);
                    $expiresAt = (new DateTimeImmutable('now'))->modify('+1 hour')->format('Y-m-d H:i:s');

                    $ins = $db->prepare("
                        INSERT INTO respondent_password_resets (respondent_id, email, token_hash, expires_at)
                        VALUES (?, ?, ?, ?)
                    ");
                    $ins->execute([$respondentId, $emailNorm, $tokenHash, $expiresAt]);

                    $resetLink = getBaseUrl() . '/reset_password.php?token=' . urlencode($rawToken);

                    $subject = 'Reset your password - Sparrow Research Limited';
                    $body = '
                        <div style="font-family: Arial, sans-serif; line-height: 1.5; color: #111827;">
                            <h2 style="margin: 0 0 12px;">Reset your password</h2>
                            <p style="margin: 0 0 12px;">
                                We received a request to reset your password for your Sparrow Research Limited account.
                            </p>
                            <p style="margin: 0 0 16px;">
                                <a href="' . htmlspecialchars($resetLink) . '" style="display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:10px 14px;border-radius:8px;">
                                    Reset password
                                </a>
                            </p>
                            <p style="margin: 0 0 12px; font-size: 14px; color:#374151;">
                                This link will expire in 1 hour. If you didn\'t request this, you can ignore this email.
                            </p>
                            <p style="margin: 16px 0 0; font-size: 14px; color:#6b7280;">
                                Sparrow Research Limited
                            </p>
                        </div>
                    ';

                    $sender = new EmailSender();
                    $sender->send($emailNorm, $subject, $body);
                }
            } catch (Exception $e) {
                // Best-effort; do not reveal details to user
                error_log('Forgot password error: ' . $e->getMessage());
            }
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
                    <h1 class="text-3xl md:text-4xl font-bold mb-3 text-gray-800">Forgot your password?</h1>
                    <p class="text-gray-600">Enter your email address and we’ll send you a reset link.</p>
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

                <form method="POST" action="forgot_password.php" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken('forgot_password')); ?>">

                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                        <input type="email" id="email" name="email" required
                               value="<?php echo htmlspecialchars($emailValue); ?>"
                               placeholder="your.email@example.com"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <button type="submit"
                            class="w-full bg-blue-600 text-white px-6 py-4 rounded-lg font-semibold hover:bg-blue-700 transition text-lg shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                        Send Reset Link
                    </button>
                </form>

                <div class="mt-6 pt-6 border-t border-gray-200 text-center">
                    <p class="text-gray-600">
                        Remembered your password?
                        <a href="login.php" class="text-blue-600 hover:text-blue-800 font-semibold">Log in</a>
                    </p>
                </div>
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

