<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth_layout.php';
if (is_logged_in()) {
    redirect(dashboard_url(user_role()));
}

$error = '';
if (is_post()) {
    csrf_verify();
    $email = strtolower(input('email'));
    $password = $_POST['password'] ?? '';
    $ip = client_ip();
    $pdo = db();

    // Brute-force protection: count recent failures for this email and this IP
    $since = date('Y-m-d H:i:s', time() - LOCKOUT_MINUTES * 60);
    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND email = ? AND attempted_at > ?');
    $st->execute([$email, $since]);
    $byEmail = (int)$st->fetchColumn();
    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND ip_address = ? AND attempted_at > ?');
    $st->execute([$ip, $since]);
    $byIp = (int)$st->fetchColumn();

    $log = $pdo->prepare('INSERT INTO login_attempts (email, ip_address, success) VALUES (?,?,?)');

    if ($byEmail >= MAX_LOGIN_ATTEMPTS || $byIp >= MAX_IP_ATTEMPTS) {
        $log->execute([mb_substr($email, 0, 150), $ip, 0]);
        audit('Login Locked', 'Login blocked by lockout for ' . mb_substr($email, 0, 100));
        $error = 'Too many failed attempts. Try again in ' . LOCKOUT_MINUTES . ' minutes.';
    } else {
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        // Always run a hash check so the response time does not reveal whether the email exists
        $hash = $u['password_hash'] ?? '$2y$10$usesomesillystringforsaltandtimingXXXXXXXXXXXXXXXXXXXXXXXXXX';
        $ok = password_verify($password, $hash) && $u;

        if ($ok && $u['status'] === 'active') {
            session_regenerate_id(true);                         // prevents session fixation
            $_SESSION = [
                'user_id' => (int)$u['id'],
                'role' => $u['role'],
                'name' => $u['full_name'],
                'email' => $u['email'],
                'ua' => hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? ''),
                'last_activity' => time(),
            ];
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $u['id']]);
            }
            $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$u['id']]);
            $log->execute([$email, $ip, 1]);
            audit('Login', ucfirst($u['role']) . ' logged in.', (int)$u['id']);
            redirect(dashboard_url($u['role']));
        }
        $log->execute([mb_substr($email, 0, 150), $ip, 0]);
        if ($ok) {
            audit('Failed Login', 'Correct password but account is ' . $u['status'] . ': ' . $email, (int)$u['id']);
            $error = 'This account is not active. Contact an administrator.';
        } else {
            audit('Failed Login', 'Failed login for ' . mb_substr($email, 0, 100), $u ? (int)$u['id'] : null);
            $error = 'Invalid email or password.';
        }
    }
}
auth_header('Log in', 'auth-background-page');
?>
<h5 class="mb-3">Log in to your account</h5>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required maxlength="150" autofocus></div>
    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
    <button class="btn btn-navy w-100">Log in</button>
</form>
<p class="text-center mt-3 mb-0 small">New customer? <a href="<?= e(url('auth/register.php')) ?>">Create an account</a></p>
<?php auth_footer(); ?>