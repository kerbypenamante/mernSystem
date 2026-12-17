<?php
/** Session hardening, authentication and role-based access control (RBAC). */

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) { return; }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('NERFSESSID');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $https,
        'httponly' => true,           // JavaScript cannot read the cookie
        'samesite' => 'Strict',       // not sent on cross-site requests
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

function is_logged_in(): bool
{
    if (empty($_SESSION['user_id'])) { return false; }
    // Session hijacking check: browser fingerprint must match the one stored at login
    if (($_SESSION['ua'] ?? '') !== hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '')) { destroy_session(); return false; }
    // Idle timeout
    if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_TIMEOUT) { destroy_session(); return false; }
    $_SESSION['last_activity'] = time();
    return true;
}
function destroy_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    start_secure_session();
}
function current_user(): ?array
{
    return is_logged_in() ? ['id' => (int)$_SESSION['user_id'], 'role' => $_SESSION['role'], 'name' => $_SESSION['name'], 'email' => $_SESSION['email']] : null;
}
function user_role(): string { return $_SESSION['role'] ?? ''; }
function is_admin(): bool { return user_role() === 'admin'; }
function dashboard_url(string $role): string
{
    return url(['admin' => 'admin/dashboard.php', 'staff' => 'staff/dashboard.php', 'customer' => 'customer/dashboard.php'][$role] ?? 'auth/login.php');
}
/** Pages call this first. Checks the session AND re-checks the account in the database. */
function require_role(array $roles): void
{
    if (!is_logged_in()) {
        $timedOut = !empty($_COOKIE[session_name()]);
        flash('warning', $timedOut ? 'Please log in to continue.' : 'Please log in.');
        redirect(url('auth/login.php'));
    }
    $st = db()->prepare('SELECT status, role FROM users WHERE id = ?');
    $st->execute([$_SESSION['user_id']]);
    $row = $st->fetch();
    if (!$row || $row['status'] !== 'active') { destroy_session(); flash('error', 'Your account is not active.'); redirect(url('auth/login.php')); }
    $_SESSION['role'] = $row['role'];                         // always trust the database, not the cookie
    if (!in_array($row['role'], $roles, true)) {
        audit('Access Denied', 'Blocked attempt to open ' . ($_SERVER['SCRIPT_NAME'] ?? ''));
        http_response_code(403);
        $user = current_user(); $pageTitle = 'Access denied';
        require __DIR__ . '/header.php';
        echo '<div class="card p-5 text-center"><h4>Access denied</h4><p class="text-muted">Your role does not have permission to open this page.</p><div><a class="btn btn-navy" href="' . e(dashboard_url($row['role'])) . '">Back to my dashboard</a></div></div>';
        require __DIR__ . '/footer.php';
        exit;
    }
}
