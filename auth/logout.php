<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
// Logout only works through a POST form with a valid CSRF token (prevents forced logout).
if (is_post() && is_logged_in()) {
    csrf_verify();
    audit('Logout', 'User logged out.');
    destroy_session();
    flash('success', 'You have been logged out.');
}
redirect(url('auth/login.php'));
