<?php

require_once __DIR__ . '/../db/connection.php';

function startAppSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function isLoggedIn(): bool
{
    startAppSession();

    if (!isset($_SESSION['user_id'])) {
        return false;
    }

    $userId = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
    if ($userId === false || $userId < 1) {
        $_SESSION = [];
        return false;
    }

    $connection = getDatabaseConnection();
    $stmt = $connection->prepare('SELECT is_active FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($isActive);
    $accountFound = $stmt->fetch();
    $stmt->close();

    if (!$accountFound || (int) $isActive !== 1) {
        $_SESSION = [];
        return false;
    }

    return true;
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function authReturnPath(): string
{
    $returnTo = $_GET['return_to'] ?? null;
    if (!is_string($returnTo)) {
        return 'home.php';
    }

    if (in_array($returnTo, ['cart.php', 'shop.php'], true)
        || preg_match('/^product\.php\?id=[1-9][0-9]*$/D', $returnTo) === 1) {
        return $returnTo;
    }

    return 'home.php';
}

function currentUserRole(): ?string
{
    if (!isLoggedIn()) {
        return null;
    }

    static $cachedUserId = null;
    static $cachedRole = null;
    $userId = (int) $_SESSION['user_id'];
    if ($cachedUserId === $userId) {
        return $cachedRole;
    }

    $connection = getDatabaseConnection();
    $stmt = $connection->prepare('SELECT role FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($role);
    $userFound = $stmt->fetch();
    $stmt->close();

    $cachedUserId = $userId;
    $cachedRole = $userFound ? $role : null;

    return $cachedRole;
}

function currentUsername(): ?string
{
    if (!isLoggedIn()) {
        return null;
    }

    static $cachedUserId = null;
    static $cachedUsername = null;
    $userId = (int) $_SESSION['user_id'];
    if ($cachedUserId === $userId) {
        return $cachedUsername;
    }

    $connection = getDatabaseConnection();
    $stmt = $connection->prepare('SELECT username FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($username);
    $userFound = $stmt->fetch();
    $stmt->close();

    $cachedUserId = $userId;
    $cachedUsername = $userFound ? $username : null;

    return $cachedUsername;
}

function isAdmin(): bool
{
    return currentUserRole() === 'admin';
}

function canManageProducts(): bool
{
    return in_array(currentUserRole(), ['seller', 'admin'], true);
}

function requireSellerOrAdmin(): void
{
    requireLogin();
    if (!canManageProducts()) {
        header('Location: seller.php');
        exit();
    }
}

function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}

function csrfToken(): string
{
    startAppSession();

    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function requireValidCsrfToken(): void
{
    startAppSession();
    $providedToken = $_POST['csrf_token'] ?? null;
    $sessionToken = $_SESSION['csrf_token'] ?? null;

    if (!is_string($providedToken)
        || !is_string($sessionToken)
        || !hash_equals($sessionToken, $providedToken)) {
        http_response_code(403);
        exit('The form expired or is invalid. Reload the page and try again.');
    }
}
