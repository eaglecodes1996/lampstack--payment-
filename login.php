<?php
/**
 * Respondent Login Page
 */

$pageTitle = 'Log in';
require_once __DIR__ . '/includes/respondent_auth.php';

// Redirect if already logged in
if (isRespondentLoggedIn()) {
    header('Location: profile.php');
    exit;
}

$error = '';
$success = '';

// One-time prefill after registration (email + password)
$prefill_email = '';
$prefill_password = '';
if (
    isset($_GET['prefill']) && $_GET['prefill'] === '1' &&
    isset($_SESSION['prefill_login_email'], $_SESSION['prefill_login_password'], $_SESSION['prefill_login_created_at'])
) {
    $age = time() - (int)$_SESSION['prefill_login_created_at'];
    if ($age >= 0 && $age <= 300) { // valid for 5 minutes
        $prefill_email = (string)$_SESSION['prefill_login_email'];
        $prefill_password = (string)$_SESSION['prefill_login_password'];
    }

    // Clear immediately (one-time use)
    unset($_SESSION['prefill_login_email'], $_SESSION['prefill_login_password'], $_SESSION['prefill_login_created_at']);
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null, 'login')) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } else {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) && ($_POST['remember'] === 'on' || $_POST['remember'] === '1');
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        $emailNorm = strtolower(trim($email));
        $ip = getClientIp();
        if (
            !rateLimitAllow('login', $ip, 20, 900) ||
            !rateLimitAllow('login_email', $emailNorm, 10, 900)
        ) {
            $error = 'Too many login attempts. Please wait a bit and try again.';
        } else {
            $result = respondentLogin($emailNorm, $password, $remember);
        if ($result['success']) {
            // Check for redirect parameter
            $redirect = $_GET['redirect'] ?? 'profile.php';
            // Sanitize redirect to prevent open redirects
            if (strpos($redirect, 'http') === 0 || strpos($redirect, '//') !== false) {
                $redirect = 'profile.php';
            }
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = $result['message'];
        }
        }
    }
    }
}

// Check for success messages
if (isset($_GET['registered']) && $_GET['registered'] == '1') {
    $success = 'Registration successful! Please log in with your email and password.';
}
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    $success = 'You have been logged out successfully.';
}
if (isset($_GET['reset']) && $_GET['reset'] == '1') {
    $success = 'Your password has been updated. Please log in with your new password.';
}

// Check if user was redirected from application
$redirectMessage = '';
if (isset($_GET['redirect']) && strpos($_GET['redirect'], 'apply.php') !== false) {
    $redirectMessage = 'Please log in to apply for this research study.';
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
                <a href="index.php" class="text-gray-700 hover:text-blue-600 transition font-medium flex items-center">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Back to Home
                </a>
            </div>
        </nav>
    </header>

    <!-- Login Form -->
    <section class="py-12 bg-gradient-to-br from-gray-50 to-blue-50 min-h-screen">
        <div class="container mx-auto px-4 max-w-md">
            <div class="bg-white rounded-lg shadow-lg p-8 md:p-10 border border-gray-100">
                <div class="text-center mb-8">
                    <h1 class="text-3xl md:text-4xl font-bold mb-3 text-gray-800">Log in to Your Account</h1>
                    <p class="text-gray-600">Access your profile and view your research opportunities</p>
                    <p class="text-sm text-gray-500 mt-3">
                        <strong>Important:</strong> To become a respondent with Sparrow Research Limited, you must not be registered with any other market research company in Nottingham or the surrounding area. Multi-registered respondents will be immediately removed from all databases in the area.
                    </p>
                </div>

                <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($redirectMessage): ?>
                    <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded mb-6">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <?php echo htmlspecialchars($redirectMessage); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                        <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken('login')); ?>">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                        <input type="email" id="email" name="email" required
                               value="<?php echo htmlspecialchars($_POST['email'] ?? $prefill_email); ?>"
                               placeholder="your.email@example.com"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Password *</label>
                        <input type="password" id="password" name="password" required
                               value="<?php echo htmlspecialchars(($_SERVER['REQUEST_METHOD'] === 'POST') ? '' : $prefill_password); ?>"
                               placeholder="Enter your password"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex items-center">
                            <input type="checkbox" name="remember" class="mr-2 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                            <span class="text-sm text-gray-600">Remember me</span>
                        </label>
                        <a href="forgot_password.php" class="text-sm text-blue-600 hover:text-blue-800">Forgot password?</a>
                    </div>

                    <button type="submit" 
                            class="w-full bg-blue-600 text-white px-6 py-4 rounded-lg font-semibold hover:bg-blue-700 transition text-lg shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                        Log In
                    </button>
                </form>

                <div class="mt-6 pt-6 border-t border-gray-200 text-center">
                    <p class="text-gray-600">
                        Don't have an account? 
                        <a href="signup.php" class="text-blue-600 hover:text-blue-800 font-semibold">Register here</a>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-gray-300 py-8 mt-12">
        <div class="container mx-auto px-4 text-center">
            <p>&copy; 2010-<?php echo date('Y'); ?> Sparrow Research Limited. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>
