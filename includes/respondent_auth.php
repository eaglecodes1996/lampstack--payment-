<?php
/**
 * Respondent Authentication Helper
 * 
 * Handles respondent login, session management, and authentication
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Get best-effort client IP (for rate limiting/audit).
 */
function getClientIp(): string {
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

/**
 * Best-effort HTTPS detection.
 */
function isHttps(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

/**
 * Build a base URL for links in emails (best-effort).
 */
function getBaseUrl(): string {
    $protocol = isHttps() ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $basePath = rtrim(dirname($scriptName), '/\\');
    if ($basePath === '') $basePath = '';
    return $protocol . '://' . $host . $basePath;
}

/**
 * CSRF helpers (session-backed).
 */
function csrfToken(string $purpose = 'default'): string {
    if (!isset($_SESSION['csrf']) || !is_array($_SESSION['csrf'])) {
        $_SESSION['csrf'] = [];
    }
    $entry = $_SESSION['csrf'][$purpose] ?? null;
    $token = is_array($entry) ? ($entry['token'] ?? '') : '';
    $createdAt = is_array($entry) ? (int)($entry['created_at'] ?? 0) : 0;

    // Rotate every 2 hours
    if (empty($token) || ($createdAt > 0 && (time() - $createdAt) > 7200)) {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf'][$purpose] = ['token' => $token, 'created_at' => time()];
    }
    return $token;
}

function verifyCsrfToken(?string $token, string $purpose = 'default'): bool {
    $token = (string)($token ?? '');
    if ($token === '' || !isset($_SESSION['csrf'][$purpose]['token'])) {
        return false;
    }
    return hash_equals((string)$_SESSION['csrf'][$purpose]['token'], $token);
}

/**
 * Simple rate limiter (session-backed).
 *
 * NOTE: This is a "basic" rate limiter (per session + identifier).
 * Production deployments may want a shared store (DB/Redis) for multi-server setups.
 */
function rateLimitAllow(string $action, string $identifier, int $maxAttempts, int $windowSeconds): bool {
    if (!isset($_SESSION['rate_limits']) || !is_array($_SESSION['rate_limits'])) {
        $_SESSION['rate_limits'] = [];
    }
    $key = $action . ':' . $identifier;
    $now = time();

    $entry = $_SESSION['rate_limits'][$key] ?? ['count' => 0, 'reset_at' => $now + $windowSeconds];
    $count = (int)($entry['count'] ?? 0);
    $resetAt = (int)($entry['reset_at'] ?? ($now + $windowSeconds));

    if ($now >= $resetAt) {
        $count = 0;
        $resetAt = $now + $windowSeconds;
    }

    if ($count >= $maxAttempts) {
        $_SESSION['rate_limits'][$key] = ['count' => $count, 'reset_at' => $resetAt];
        return false;
    }

    $count++;
    $_SESSION['rate_limits'][$key] = ['count' => $count, 'reset_at' => $resetAt];
    return true;
}

/**
 * Remember-me helpers (DB-backed tokens + HttpOnly cookie).
 *
 * Cookie format: selector:validator
 */
function getRememberCookieName(): string {
    return 'respondent_remember';
}

function clearRememberMeCookie(): void {
    $name = getRememberCookieName();
    if (isset($_COOKIE[$name])) {
        unset($_COOKIE[$name]);
    }
    setcookie($name, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => isHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function parseRememberMeCookie(): ?array {
    $name = getRememberCookieName();
    $raw = $_COOKIE[$name] ?? '';
    if (!is_string($raw) || $raw === '' || strpos($raw, ':') === false) {
        return null;
    }
    [$selector, $validator] = explode(':', $raw, 2);
    $selector = trim($selector);
    $validator = trim($validator);
    if ($selector === '' || $validator === '') {
        return null;
    }
    return ['selector' => $selector, 'validator' => $validator];
}

function createRememberMeToken(int $respondentId, int $days = 30): void {
    require_once __DIR__ . '/../database/db_connection.php';
    $db = getDB();

    // selector is stored in DB in plain (unique); validator is hashed in DB
    $selector = bin2hex(random_bytes(12)); // 24 chars
    $validator = bin2hex(random_bytes(32)); // 64 chars
    $validatorHash = hash('sha256', $validator);
    $expiresAt = (new DateTimeImmutable('now'))->modify('+' . $days . ' days')->format('Y-m-d H:i:s');

    $stmt = $db->prepare("
        INSERT INTO respondent_remember_tokens (respondent_id, selector, validator_hash, expires_at, ip, user_agent)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $respondentId,
        $selector,
        $validatorHash,
        $expiresAt,
        getClientIp(),
        substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
    ]);

    setcookie(getRememberCookieName(), $selector . ':' . $validator, [
        'expires' => strtotime($expiresAt),
        'path' => '/',
        'secure' => isHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function forgetRememberMeToken(): void {
    $parsed = parseRememberMeCookie();
    if (!$parsed) {
        clearRememberMeCookie();
        return;
    }
    try {
        require_once __DIR__ . '/../database/db_connection.php';
        $db = getDB();
        $del = $db->prepare("DELETE FROM respondent_remember_tokens WHERE selector = ?");
        $del->execute([$parsed['selector']]);
    } catch (Exception $e) {
        // ignore best-effort cleanup
    }
    clearRememberMeCookie();
}

function autoLoginFromRememberMe(): void {
    if (isRespondentLoggedIn()) {
        return;
    }
    $parsed = parseRememberMeCookie();
    if (!$parsed) {
        return;
    }
    try {
        require_once __DIR__ . '/../database/db_connection.php';
        $db = getDB();

        $stmt = $db->prepare("
            SELECT rt.id, rt.respondent_id, rt.validator_hash, rt.expires_at,
                   r.email, r.first_name, r.last_name
            FROM respondent_remember_tokens rt
            JOIN respondents r ON r.id = rt.respondent_id
            WHERE rt.selector = ?
            LIMIT 1
        ");
        $stmt->execute([$parsed['selector']]);
        $row = $stmt->fetch();
        if (!$row) {
            clearRememberMeCookie();
            return;
        }

        if (strtotime((string)$row['expires_at']) < time()) {
            $db->prepare("DELETE FROM respondent_remember_tokens WHERE id = ?")->execute([$row['id']]);
            clearRememberMeCookie();
            return;
        }

        $expectedHash = (string)$row['validator_hash'];
        $actualHash = hash('sha256', (string)$parsed['validator']);
        if (!hash_equals($expectedHash, $actualHash)) {
            // possible theft: revoke all tokens for this user
            $db->prepare("DELETE FROM respondent_remember_tokens WHERE respondent_id = ?")->execute([(int)$row['respondent_id']]);
            clearRememberMeCookie();
            return;
        }

        // Success: log in and rotate token
        $_SESSION['respondent_id'] = (int)$row['respondent_id'];
        $_SESSION['respondent_email'] = (string)$row['email'];
        $_SESSION['respondent_logged_in'] = true;
        $_SESSION['respondent_name'] = trim((string)$row['first_name'] . ' ' . (string)$row['last_name']);

        // Rotate: delete old and create new
        $db->prepare("DELETE FROM respondent_remember_tokens WHERE id = ?")->execute([$row['id']]);
        createRememberMeToken((int)$row['respondent_id']);
    } catch (Exception $e) {
        // If DB isn't ready/configured yet, just ignore auto-login
        return;
    }
}

// Check if respondent is logged in
function isRespondentLoggedIn() {
    return isset($_SESSION['respondent_id']) && isset($_SESSION['respondent_email']) && $_SESSION['respondent_logged_in'] === true;
}

// Require respondent login - use this at the top of protected pages
function requireRespondentLogin() {
    if (!isRespondentLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// Get current respondent user info
function getCurrentRespondent() {
    if (!isRespondentLoggedIn()) {
        return null;
    }
    
    require_once __DIR__ . '/../database/db_connection.php';
    
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM respondents WHERE id = ? AND email = ?");
        $stmt->execute([$_SESSION['respondent_id'], $_SESSION['respondent_email']]);
        $respondent = $stmt->fetch();
        
        if ($respondent) {
            // Don't return password hash
            unset($respondent['password_hash']);
        }
        
        return $respondent;
    } catch (Exception $e) {
        error_log('Error getting current respondent: ' . $e->getMessage());
        return null;
    }
}

// Login function
function respondentLogin($email, $password, $remember = false) {
    require_once __DIR__ . '/../database/db_connection.php';
    
    try {
        $db = getDB();
        // NOTE: "unsubscribed" means "opted out of emails", not "account disabled".
        // Allow unsubscribed respondents to log in (they can still manage data / re-subscribe).
        $stmt = $db->prepare("SELECT * FROM respondents WHERE email = ? LIMIT 1");
        $stmt->execute([strtolower(trim($email))]);
        $respondent = $stmt->fetch();
        
        if (!$respondent) {
            return ['success' => false, 'message' => 'Invalid email or password'];
        }
        
        // Check if password is set
        if (empty($respondent['password_hash'])) {
            return ['success' => false, 'message' => 'Password not set. Please use "Forgot Password" to set your password.'];
        }
        
        // Verify password
        if (!password_verify($password, $respondent['password_hash'])) {
            return ['success' => false, 'message' => 'Invalid email or password'];
        }
        
        // Set session
        $_SESSION['respondent_id'] = $respondent['id'];
        $_SESSION['respondent_email'] = $respondent['email'];
        $_SESSION['respondent_logged_in'] = true;
        $_SESSION['respondent_name'] = $respondent['first_name'] . ' ' . $respondent['last_name'];

        // Remember me token
        if ($remember) {
            try {
                createRememberMeToken((int)$respondent['id']);
            } catch (Exception $e) {
                // Don't block login if remember-me storage fails
                error_log('Remember-me token error: ' . $e->getMessage());
            }
        }
        
        return ['success' => true, 'respondent' => $respondent];
    } catch (Exception $e) {
        error_log('Login error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'An error occurred. Please try again.'];
    }
}

// Logout function
function respondentLogout() {
    // Best-effort: revoke remember-me token for this browser
    forgetRememberMeToken();

    $_SESSION['respondent_id'] = null;
    $_SESSION['respondent_email'] = null;
    $_SESSION['respondent_logged_in'] = false;
    $_SESSION['respondent_name'] = null;
    
    unset($_SESSION['respondent_id']);
    unset($_SESSION['respondent_email']);
    unset($_SESSION['respondent_logged_in']);
    unset($_SESSION['respondent_name']);
}

// Attempt cookie-based auto login if session not present
if (!isRespondentLoggedIn()) {
    autoLoginFromRememberMe();
}
