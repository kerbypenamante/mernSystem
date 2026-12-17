<?php
/** Reusable helpers: output escaping, CSRF, flash messages, audit log, pagination, uploads. */

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $location): void { header('Location: ' . $location); exit; }
function redirect_back(): void { redirect($_SERVER['REQUEST_URI'] ?? url()); }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}
function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }

/* ---------- CSRF protection ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(403);
        exit('Invalid or expired security token. Go back, refresh the page and try again.');
    }
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $message): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $message]; }
function flash_render(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $cls = $f['type'] === 'error' ? 'danger' : $f['type'];
        $out .= '<div class="alert alert-' . e($cls) . ' alert-dismissible fade show" role="alert">' . e($f['msg'])
              . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/* ---------- Audit trail (insert only) ---------- */
function audit(string $activity, string $description, ?int $userId = null): void
{
    try {
        $userId = $userId ?? ($_SESSION['user_id'] ?? null);
        db()->prepare('INSERT INTO audit_logs (user_id, activity, description, ip_address) VALUES (?,?,?,?)')
            ->execute([$userId, $activity, mb_substr($description, 0, 500), client_ip()]);
    } catch (Throwable $e) { error_log('Audit failure: ' . $e->getMessage()); }
}

/* ---------- Display helpers ---------- */
function money($n): string { return '₱' . number_format((float)$n, 2); }
function label(string $s): string { return ucwords(str_replace('_', ' ', $s)); }
function badge(string $status): string
{
    $map = ['pending' => 'warning text-dark', 'pending_review' => 'warning text-dark', 'under_review' => 'info text-dark',
        'approved_for_simulation' => 'success', 'verified' => 'success', 'available' => 'success', 'active' => 'success',
        'rejected' => 'danger', 'suspended' => 'danger', 'unavailable' => 'secondary', 'inactive' => 'secondary',
        'cancelled' => 'secondary', 'not_submitted' => 'secondary', 'discontinued' => 'dark',
        'admin' => 'primary', 'staff' => 'info text-dark', 'customer' => 'secondary'];
    return '<span class="badge bg-' . ($map[$status] ?? 'secondary') . '">' . e(label($status)) . '</span>';
}
function order_statuses(): array { return ['pending', 'under_review', 'approved_for_simulation', 'rejected', 'cancelled']; }

/* ---------- In-app notifications ---------- */
function create_notification(int $userId, string $title, string $message, ?string $link = null): void
{
    db()->prepare('INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)')
        ->execute([$userId, mb_substr($title, 0, 120), mb_substr($message, 0, 255), $link]);
}
function notify_roles(array $roles, string $title, string $message, ?string $link = null): void
{
    $roles = array_values(array_unique($roles));
    if (!$roles) {
        return;
    }
    $placeholders = implode(',', array_fill(0, count($roles), '?'));
    $st = db()->prepare("SELECT id FROM users WHERE status = 'active' AND role IN ($placeholders)");
    $st->execute($roles);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $userId) {
        create_notification((int)$userId, $title, $message, $link);
    }
}
function notification_count(int $userId): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}
function recent_notifications(int $userId, int $limit = 5): array
{
    $limit = max(1, min(20, $limit));
    $st = db()->prepare('SELECT id, title, message, link, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ?');
    $st->bindValue(1, $userId, PDO::PARAM_INT);
    $st->bindValue(2, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

/* ---------- Pagination ---------- */
function paginate(int $total, int $perPage = 10): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
    return ['page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage, 'total' => $total];
}
function pagination_html(array $p): string
{
    if ($p['pages'] <= 1) { return ''; }
    $q = $_GET; $h = '<nav><ul class="pagination pagination-sm justify-content-end mb-0">';
    for ($i = 1; $i <= $p['pages']; $i++) {
        $q['page'] = $i;
        $h .= '<li class="page-item' . ($i === $p['page'] ? ' active' : '') . '"><a class="page-link" href="?' . e(http_build_query($q)) . '">' . $i . '</a></li>';
    }
    return $h . '</ul></nav>';
}
/** Link that flips the sort direction for a column header. */
function sort_link(string $col, string $text): string
{
    $q = $_GET; $dir = (($_GET['sort'] ?? '') === $col && ($_GET['dir'] ?? '') === 'asc') ? 'desc' : 'asc';
    $q['sort'] = $col; $q['dir'] = $dir; unset($q['page']);
    return '<a class="text-decoration-none text-reset" href="?' . e(http_build_query($q)) . '">' . e($text) . ' <i class="bi bi-arrow-down-up small"></i></a>';
}

/* ---------- Validation ---------- */
function password_errors(string $pw): array
{
    $err = [];
    if (mb_strlen($pw) < 12) { $err[] = 'Password must be at least 12 characters.'; }
    if (!preg_match('/[A-Z]/', $pw) || !preg_match('/[a-z]/', $pw)) { $err[] = 'Password needs upper and lower case letters.'; }
    if (!preg_match('/\d/', $pw)) { $err[] = 'Password needs at least one number.'; }
    if (preg_match('/[^\p{L}\p{N}\s]/u', $pw) !== 1) { $err[] = 'Password needs at least one special character.'; }
    return $err;
}
function valid_date(string $d): bool { $x = DateTime::createFromFormat('Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }

/* ---------- Secure product image upload ---------- */
/** Returns [storedFileName|null, errorMessage|null]. A missing upload is not an error. */
function save_product_image(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return [null, null]; }
    if ($file['error'] !== UPLOAD_ERR_OK) { return [null, 'Image upload failed. Try again.']; }
    if ($file['size'] > MAX_UPLOAD_BYTES) { return [null, 'Image must be 2 MB or smaller.']; }
    // Check the real content type, not the browser-supplied one
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return [null, 'Only JPG, PNG or WEBP images are allowed.'];
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];   // random name, server-chosen extension
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) { return [null, 'Could not save the image.']; }
    return [$name, null];
}
function delete_product_image(?string $name): void
{
    if ($name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name) && is_file(UPLOAD_DIR . $name)) { @unlink(UPLOAD_DIR . $name); }
}
function product_image_html(?string $img, string $class = ''): string
{
    if ($img && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $img)) {
        return '<img src="' . e(UPLOAD_URL . $img) . '" class="' . e($class) . '" alt="Product image">';
    }
    return '<div class="img-placeholder ' . e($class) . '"><i class="bi bi-bullseye"></i></div>';
}
