<?php
/** Layout top: <head>, sidebar and top navigation bar. Set $pageTitle before including. */
require_once __DIR__ . '/menu.php';
$user = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$script = ltrim(substr($_SERVER['SCRIPT_NAME'], strlen(BASE_URL)), '/');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="app">
<aside class="sidebar" id="sidebar">
  <a class="brand" href="<?= e(dashboard_url($user['role'] ?? '')) ?>"><i class="bi bi-bullseye"></i> <?= e(APP_NAME) ?></a>
  <nav class="nav flex-column">
    <?php foreach (menu_for($user['role'] ?? 'customer') as $m):
        $active = ($script === $m[2]) || in_array($script, $m[3] ?? [], true); ?>
      <a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= e(url($m[2])) ?>"><i class="bi bi-<?= e($m[1]) ?>"></i> <?= e($m[0]) ?></a>
    <?php endforeach; ?>
  </nav>
</aside>
<div class="main">
  <header class="topbar no-print">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle" aria-label="Toggle menu"><i class="bi bi-list"></i></button>
    <h1 class="page-title"><?= e($pageTitle) ?></h1>
    <div class="dropdown ms-auto">
      <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i> <?= e($user['name'] ?? '') ?> <?= isset($user['role']) ? badge($user['role']) : '' ?></button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="<?= e(url('profile.php')) ?>"><i class="bi bi-person"></i> My profile</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><form method="post" action="<?= e(url('auth/logout.php')) ?>"><?= csrf_field() ?><button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Log out</button></form></li>
      </ul>
    </div>
  </header>
  <main class="content">
    <?= flash_render() ?>
