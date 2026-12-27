
<?php

// Start session if it is not already running
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}


// Generate CSRF security token
function csrfToken(): string
{
    $sessionKey = 'csrf_token';

    if (!isset($_SESSION[$sessionKey]) || empty($_SESSION[$sessionKey])) {

        $newToken = random_bytes(32);

        $_SESSION[$sessionKey] = bin2hex($newToken);
    }

    return $_SESSION[$sessionKey];
}


// Check whether submitted token is valid
function verifyCsrfToken(?string $submittedToken): bool
{
    $savedToken = $_SESSION['csrf_token'] ?? null;

    if ($savedToken === null || !is_string($submittedToken)) {
        return false;
    }

    return hash_equals($savedToken, $submittedToken);
}
