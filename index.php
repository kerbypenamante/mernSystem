<?php
require_once __DIR__ . '/includes/bootstrap.php';
redirect(is_logged_in() ? dashboard_url(user_role()) : url('auth/login.php'));
