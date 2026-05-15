<?php
/**
 * Global utility helpers
 * Loaded via bootstrap.php on every request.
 */

/** Sanitize output for HTML */
function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Format a DB date string → "May 10, 2025" */
function fDate(string $date): string
{
    return date('M j, Y', strtotime($date));
}

/** Format a DB date string → "Monday" */
function fDay(string $date): string
{
    return date('l', strtotime($date));
}

/** Format a DB time string → "3:00 PM" */
function fTime(string $time): string
{
    return date('g:i A', strtotime($time));
}

/** Truncate text */
function truncate(string $str, int $max = 100): string
{
    return mb_strlen($str) > $max ? mb_substr($str, 0, $max) . '…' : $str;
}

/** Get initials from a name */
function initials(string $name): string
{
    $parts = explode(' ', trim($name));
    $out   = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) $out .= strtoupper(substr(end($parts), 0, 1));
    return $out;
}

/** Status badge HTML */
function badge(string $status): string
{
    $map = [
        'pending'    => 'pending',
        'approved'   => 'approved',
        'cancelled'  => 'cancelled',
        'completed'  => 'completed',
        'open'       => 'open',
        'reserved'   => 'reserved',
        'Online'     => 'online',
        'Face-to-face' => 'face',
        'student'    => 'approved',
        'tutor'      => 'online',
        'admin'      => 'pending',
    ];
    $cls = $map[$status] ?? 'pending';
    return '<span class="badge ' . $cls . '">' . e($status) . '</span>';
}

/** Flash message helpers */
function setFlash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) return null;
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function renderFlash(): void
{
    $flash = getFlash();
    if (!$flash) return;
    $icon = $flash['type'] === 'success' ? '<i class="fa fa-check-circle" aria-hidden="true"></i>' : '<i class="fa fa-exclamation-triangle" aria-hidden="true"></i>';
    echo '<div class="alert alert-' . e($flash['type']) . '">' . $icon . ' ' . e($flash['msg']) . '</div>';
}

/** Build a URL with BASE_URL */
function url(string $path): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** POST redirect to avoid form resubmission */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Current page path for nav active state */
function isActive(string $key, string $current): string
{
    return $key === $current ? 'active' : '';
}

/** Avatar CSS class by role */
function avatarClass(string $role): string
{
    return match($role) {
        'tutor' => 'green',
        'admin' => 'amber',
        default => '',
    };
}