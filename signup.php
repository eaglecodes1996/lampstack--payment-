<?php
require_once __DIR__ . '/includes/respondent_auth.php';
require_once __DIR__ . '/database/db_connection.php';

$errors = [];
$alreadyRegisteredMessage = '';

// Handle form submission early (so redirects work reliably)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Honeypot check
    if (!empty($_POST['website'])) {
        // Bot detected - silently "succeed"
        header('Location: signup.php?success=1');
        exit;
    }

    // CSRF
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null, 'signup')) {
        $errors[] = 'Your session has expired. Please refresh the page and try again.';
    }

    // Time delay check (basic)
    $start_time = isset($_POST['form_start_time']) ? (int)$_POST['form_start_time'] : 0;
    $current_time = time();
    if ($start_time <= 0 || ($current_time - $start_time) < 3) {
        $errors[] = 'Please wait a moment and try again.';
    }

    // Basic validation (minimal signup)
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirm_password = (string)($_POST['confirm_password'] ?? '');

    if (empty($name)) $errors[] = "Name is required";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";

    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    // Basic rate limiting (session-backed)
    if (empty($errors)) {
        $emailNorm = strtolower($email);
        $ip = getClientIp();
        if (
            !rateLimitAllow('signup', $ip, 10, 3600) ||
            !rateLimitAllow('signup_email', $emailNorm, 5, 3600)
        ) {
            $errors[] = 'Too many registration attempts. Please wait and try again.';
        } else {
            try {
                // Split name into first and last
                $nameParts = explode(' ', $name, 2);
                $first_name = trim($nameParts[0]);
                $last_name = isset($nameParts[1]) ? trim($nameParts[1]) : '';

                // If no last name, use first name as last name
                if (empty($last_name)) {
                    $last_name = $first_name;
                }

                $db = getDB();

                // Check if email already exists
                $checkStmt = $db->prepare("SELECT id, email FROM respondents WHERE email = ? LIMIT 1");
                $checkStmt->execute([$emailNorm]);
                $existing = $checkStmt->fetch();

                if ($existing) {
                    $alreadyRegisteredMessage = 'This email address is already registered. Please <a href="login.php" class="underline font-semibold">log in</a> to update your details.';
                } else {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);

                    $insertStmt = $db->prepare("
                        INSERT INTO respondents (first_name, last_name, email, password_hash)
                        VALUES (:first_name, :last_name, :email, :password_hash)
                    ");
                    $insertStmt->execute([
                        ':first_name' => $first_name,
                        ':last_name' => $last_name,
                        ':email' => $emailNorm,
                        ':password_hash' => $password_hash,
                    ]);

                    // Auto-login and redirect to profile to complete details
                    $newId = (int)$db->lastInsertId();
                    $_SESSION['respondent_id'] = $newId;
                    $_SESSION['respondent_email'] = $emailNorm;
                    $_SESSION['respondent_logged_in'] = true;
                    $_SESSION['respondent_name'] = trim($first_name . ' ' . $last_name);

                    header('Location: profile.php?success=welcome');
                    exit;
                }
            } catch (PDOException $e) {
                error_log('Database error in signup: ' . $e->getMessage());
                $errorCode = $e->getCode();
                $errorMessage = 'There was a problem processing your registration.';

                if ($errorCode == 23000 && strpos($e->getMessage(), 'email') !== false) {
                    $errorMessage = 'This email address is already registered.';
                }
                $errors[] = $errorMessage;
            } catch (Exception $e) {
                error_log('Error in signup: ' . $e->getMessage());
                $errors[] = 'An error occurred. Please try again.';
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
    <title>Register - Sparrow Research Limited</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
        /* Honeypot field - hidden from users */
        .hp-field {
            position: absolute;
            left: -9999px;
            opacity: 0;
        }
        /* Form input focus styles */
        input:focus, select:focus, textarea:focus {
            outline: none;
            ring: 2px;
        }
        /* Loading spinner */
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #3b82f6;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            animation: spin 1s linear infinite;
            display: inline-block;
            margin-right: 8px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        /* Progress indicator */
        .progress-bar {
            height: 4px;
            background: linear-gradient(90deg, #3b82f6, #1d4ed8);
            transition: width 0.3s ease;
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

    <!-- Register Form -->
    <section class="py-12 bg-gradient-to-br from-gray-50 to-blue-50 min-h-screen">
        <div class="container mx-auto px-4 max-w-3xl">
            <!-- Progress Indicator -->
            <div class="mb-6">
                <div class="bg-white rounded-lg shadow-sm p-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium text-gray-700">Registration Progress</span>
                        <span class="text-sm text-gray-500" id="progressText">Step 1 of 1</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="progress-bar rounded-full h-2" id="progressBar" style="width: 100%"></div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-lg p-8 md:p-10 border border-gray-100">
                <div class="text-center mb-8">
                    <h1 class="text-3xl md:text-4xl font-bold mb-3 text-gray-800">Become a Market Research Respondent</h1>
                    <p class="text-gray-600 text-lg">Complete this online questionnaire to start receiving invitations to focus groups and market research studies in the Nottingham &amp; Derby area. It takes about 3 minutes!</p>
                    <p class="text-sm text-gray-500 mt-3">
                        <strong>Important:</strong> To become a respondent with Sparrow Research Limited, you must not be registered with any other market research company in Nottingham or the surrounding area. Multi-registered respondents will be immediately removed from all databases in the area.
                    </p>
                </div>

                <?php
                // Show success message if redirected after successful submission
                if (isset($_GET['success']) && $_GET['success'] == '1') {
                    $email = isset($_GET['email']) ? htmlspecialchars($_GET['email']) : '';
                    $registered = isset($_GET['registered']) && $_GET['registered'] == '1';
                    echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">';
                    echo '<strong>Success!</strong> Thank you for signing up';
                    if ($email) {
                        echo ' with ' . $email;
                    }
                    echo '. We\'ll be in touch soon with research opportunities.';
                    if ($registered) {
                        echo '<br><br><a href="login.php?prefill=1" class="text-blue-600 hover:text-blue-800 underline font-semibold">Click here to log in to your account</a>';
                    }
                    echo '</div>';
                }
                
                // Show error message if redirected with error
                if (isset($_GET['error']) && $_GET['error'] == '1') {
                    echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">';
                    echo '<strong>Error!</strong> There was a problem with your submission. Please try again.';
                    echo '</div>';
                }
                ?>

                <?php if (!empty($alreadyRegisteredMessage)): ?>
                    <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-6">
                        <strong>Already Registered!</strong> <?php echo $alreadyRegisteredMessage; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                        <strong>Please fix the following errors:</strong>
                        <ul class="list-disc list-inside mt-2">
                            <?php foreach ($errors as $e): ?>
                                <li><?php echo htmlspecialchars($e); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="signup.php" id="signupForm" class="space-y-6">
                    <!-- Honeypot field -->
                    <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off">
                    <input type="hidden" name="form_start_time" value="<?php echo time(); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken('signup')); ?>">

                    <!-- Name -->
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                        <input type="text" id="name" name="name" required 
                               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition text-gray-900"
                               placeholder="Enter your full name">
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address *</label>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Create Password *</label>
                        <input type="password" id="password" name="password" required 
                               minlength="6"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Minimum 6 characters">
                        <p class="text-xs text-gray-500 mt-1">You'll use this to log in to your account</p>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required 
                               minlength="6"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Re-enter your password">
                        <p class="text-xs text-red-600 mt-1 hidden" id="passwordMismatch">Passwords do not match</p>
                    </div>

                    <!-- You'll complete your full profile after creating your account -->
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                        <p class="text-sm text-gray-700">
                            After creating your account, you’ll be taken to your profile page to complete your details.
                        </p>
                    </div>

                    <!-- Privacy Note -->
                    <div class="bg-blue-50 border-l-4 border-blue-500 p-5 rounded-lg">
                        <div class="flex items-start">
                            <svg class="w-5 h-5 text-blue-600 mr-3 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <div>
                                <p class="text-sm text-gray-700 leading-relaxed">
                                    <strong class="text-gray-800">Privacy Notice:</strong> We are GDPR compliant and registered data controllers. Your information will only be used to match you with relevant market research opportunities. We never sell your data to third parties. You can update or delete your information at any time.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" id="submitBtn"
                            class="w-full bg-blue-600 text-white px-6 py-4 rounded-lg font-semibold hover:bg-blue-700 transition text-lg shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed">
                        <span id="submitText">Complete Registration</span>
                        <span id="submitLoader" class="hidden">
                            <span class="spinner"></span>Processing...
                        </span>
                    </button>

                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <label class="flex items-start">
                            <input type="checkbox" required class="mt-1 mr-3 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                            <span class="text-sm text-gray-600">
                                I agree to the <a href="#" class="text-blue-600 hover:underline">Terms and Conditions</a> and <a href="#" class="text-blue-600 hover:underline">Privacy Policy</a>
                            </span>
                        </label>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-gray-300 py-8 mt-12">
        <div class="container mx-auto px-4 text-center">
            <p>&copy; 2010-<?php echo date('Y'); ?> Sparrow Research Limited. All Rights Reserved.</p>
        </div>
    </footer>

    <script>
        // Form submission loading state
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            const submitLoader = document.getElementById('submitLoader');
            
            // Validate form first
            if (!this.checkValidity()) {
                return;
            }
            
            // Show loading state
            submitBtn.disabled = true;
            submitText.classList.add('hidden');
            submitLoader.classList.remove('hidden');
        });

        // Real-time form validation feedback
        const inputs = document.querySelectorAll('input[required], select[required]');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                if (this.checkValidity()) {
                    this.classList.remove('border-red-300');
                    this.classList.add('border-green-300');
                } else {
                    this.classList.remove('border-green-300');
                    this.classList.add('border-red-300');
                }
            });
        });

        // Password confirmation validation
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const passwordMismatchMsg = document.getElementById('passwordMismatch');
        
        function validatePasswordMatch() {
            if (confirmPasswordInput.value && passwordInput.value !== confirmPasswordInput.value) {
                confirmPasswordInput.classList.add('border-red-300');
                confirmPasswordInput.classList.remove('border-green-300');
                passwordMismatchMsg.classList.remove('hidden');
                return false;
            } else {
                confirmPasswordInput.classList.remove('border-red-300');
                if (confirmPasswordInput.value) {
                    confirmPasswordInput.classList.add('border-green-300');
                }
                passwordMismatchMsg.classList.add('hidden');
                return true;
            }
        }
        
        passwordInput.addEventListener('input', validatePasswordMatch);
        confirmPasswordInput.addEventListener('input', validatePasswordMatch);
        
        // Form submission validation
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            if (!validatePasswordMatch()) {
                e.preventDefault();
                confirmPasswordInput.focus();
                return false;
            }
        });
    </script>
</body>
</html>
