<?php

/**
 * Main Layout – top section
 * Variables expected by caller:
 *   $pageTitle  string
 *   $activeNav  string
 */

$user     = Auth::user();
$userName = $user['name']  ?? 'User';
$userRole = $user['role']  ?? 'student';

// Pending tutor applications count (admin only)
$pendingApps = 0;
if ($userRole === 'admin') {
    $pendingApps = (new UserModel())->countPendingTutors();
}

// Build nav per role
$nav = [];
if ($userRole === 'student') {
    $nav = [
        ['key' => 'dashboard', 'icon' => '<i class="fa fa-home" style="color: black;" aria-hidden="true"></i>', 'label' => 'Dashboard',   'href' => url('pages/student/dashboard.php')],
        ['key' => 'tutors',    'icon' => '<i class="fa fa-user" style="color: black;" aria-hidden="true"></i>', 'label' => 'Tutors',      'href' => url('pages/student/tutors.php')],
        ['key' => 'book',      'icon' => '<i class="fa fa-calendar" style="color: black;" aria-hidden="true"></i>', 'label' => 'Book Session', 'href' => url('pages/student/book.php')],
        ['key' => 'bookings',  'icon' => '<i class="fa fa-book" style="color: black;" aria-hidden="true"></i>', 'label' => 'My Bookings',  'href' => url('pages/student/bookings.php')],
    ];
} elseif ($userRole === 'tutor') {
    $nav = [
        ['key' => 'dashboard', 'icon' => '<i class="fa fa-home" style="color: black;" aria-hidden="true"></i>', 'label' => 'Dashboard',   'href' => url('pages/tutor/dashboard.php')],
        ['key' => 'schedule',  'icon' => '<i class="fa fa-calendar" style="color: black;" aria-hidden="true"></i>', 'label' => 'My Schedule', 'href' => url('pages/tutor/schedule.php')],
        ['key' => 'sessions',  'icon' => '<i class="fa fa-list" style="color: black;" aria-hidden="true"></i>', 'label' => 'Sessions',     'href' => url('pages/tutor/sessions.php')],
    ];
} else {
    $nav = [
        ['key' => 'dashboard',    'icon' => '<i class="fa fa-home" style="color: black;" aria-hidden="true"></i>', 'label' => 'Dashboard',    'href' => url('pages/admin/dashboard.php')],
        ['key' => 'applications', 'icon' => '<i class="fa fa-hourglass-end" style="color: black;" aria-hidden="true"></i>', 'label' => 'Applications', 'href' => url('pages/admin/applications.php'), 'badge' => $pendingApps],
        ['key' => 'users',        'icon' => '<i class="fa fa-users" style="color: black;" aria-hidden="true"></i>', 'label' => 'Users',         'href' => url('pages/admin/users.php')],
        ['key' => 'bookings',     'icon' => '<i class="fa fa-list" style="color: black;" aria-hidden="true"></i>', 'label' => 'All Bookings',  'href' => url('pages/admin/bookings.php')],
        ['key' => 'tutors',       'icon' => '<i class="fa fa-chalkboard-user" style="color: black;" aria-hidden="true"></i>', 'label' => 'Tutors',       'href' => url('pages/admin/tutors.php')],
    ];
}

$ac = avatarClass($userRole);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Dashboard') ?> — <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>

<body>
    <div class="layout">

        <!-- ── SIDEBAR ─────────────────────────────────────── -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-logo">
                <img src="<?= url('assets/img/StudyBuddy.png') ?>" alt="StudyBuddy Logo" style="height:45px;">
                <span>Study<em>Buddy</em></span>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-label">Menu</div>
                    <?php foreach ($nav as $item): ?>
                        <a href="<?= $item['href'] ?>"
                            class="nav-item <?= isActive($item['key'], $activeNav ?? '') ?>">
                            <span class="nav-icon"><?= $item['icon'] ?></span>
                            <?= $item['label'] ?>
                            <?php if (!empty($item['badge']) && $item['badge'] > 0): ?>
                                <span style="margin-left:auto;background:var(--warn);color:#fff;
                         border-radius:10px;padding:1px 7px;font-size:10px;
                         font-weight:700;line-height:1.6">
                                    <?= $item['badge'] ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="divider"></div>

                <a href="<?= url('auth/logout.php') ?>" class="nav-item danger">
                    <span class="nav-icon"><i class="fa fa-sign-out" style="color: black;" aria-hidden="true"></i></span> Logout
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <div class="avatar <?= $ac ?>"><?= initials($userName) ?></div>
                    <div class="user-info">
                        <div class="user-name"><?= e($userName) ?></div>
                        <div class="user-role"><?= e($userRole) ?></div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- ── MAIN ─────────────────────────────────────────── -->
        <div class="main">
            <header class="topbar">
                <div class="topbar-left flex gap-2" style="align-items:center">
                    <button class="menu-toggle" id="menuToggle">☰</button>
                    <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
                </div>
                <div class="topbar-right">
                    <div class="avatar <?= $ac ?>" title="<?= e($userName) ?>"><?= initials($userName) ?></div>
                    <div>
                        <div style="font-size:13px;font-weight:600"><?= e($userName) ?></div>
                        <div style="font-size:11px;color:var(--text-3)"><?= e($userRole) ?></div>
                    </div>
                </div>
            </header>

            <div class="page-content">
                <?php // ── Page content injected here ── 
                ?>