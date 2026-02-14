<?php
/**
 * Respondent Logout
 */

require_once __DIR__ . '/includes/respondent_auth.php';

respondentLogout();

header('Location: index.php?logout=1');
exit;
