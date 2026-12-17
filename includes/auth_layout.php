<?php
/** Standalone layout for login/register. Usage: auth_header('Title'); ... auth_footer(); */
function auth_header(string $title, string $pageClass = ''): void { ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css') . '?v=' . filemtime(dirname(__DIR__) . '/assets/css/style.css')) ?>" rel="stylesheet"></head>
<body class="<?= e($pageClass) ?>"><div class="auth-wrap"><div class="card auth-card shadow p-4">
<div class="text-center mb-3"><div class="auth-brand"><i class="bi bi-bullseye"></i> <?= e(APP_NAME) ?></div>
<div class="text-muted small"><?= e(APP_FULL_NAME) ?></div></div>
<?= flash_render() ?>
<?php }
function auth_footer(): void { ?></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js') . '?v=' . filemtime(dirname(__DIR__) . '/assets/js/app.js')) ?>"></script></body></html>
<?php }
