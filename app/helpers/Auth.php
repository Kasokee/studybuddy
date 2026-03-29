<?php
/**
 * Auth – Session management & access control
 *
 * Usage:
 *   Auth::start();
 *   Auth::require(['student', 'admin']);
 *   Auth::login($user);
 *   Auth::logout();
 *   Auth::user()          → ['id', 'name', 'role', 'account_status']
 *   Auth::check()         → bool
 *   Auth::role()          → string
 *   Auth::accountStatus() → string  ('pending' | 'approved' | 'rejected')
 *   Auth::isApproved()    → bool
 */

class Auth
{
    /** Start a secure session */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => SESSION_TIMEOUT,
                'path'     => '/',
                'secure'   => false,   // set true in production (HTTPS)
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }

        // Regenerate session ID periodically to prevent fixation
        if (!isset($_SESSION['_created'])) {
            $_SESSION['_created'] = time();
        } elseif (time() - $_SESSION['_created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['_created'] = time();
        }
    }

    /**
     * Require one or more roles.
     * Also enforces account_status = 'approved' for tutors.
     */
    public static function require(array|string $roles): void
    {
        self::start();

        if (!self::check()) {
            self::redirect(BASE_URL . '/auth/login.php?msg=login_required');
        }

        $roles = (array) $roles;
        if (!in_array(self::role(), $roles, true)) {
            self::redirect(BASE_URL . '/auth/login.php?msg=unauthorized');
        }

        // Tutors must be approved to access protected pages
        if (self::role() === 'tutor' && !self::isApproved()) {
            self::redirect(BASE_URL . '/auth/account_status.php');
        }
    }

    /** Log in a user (pass the full DB row) */
    public static function login(array $user): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION['user_id']         = (int) $user['id'];
        $_SESSION['user_name']       = $user['name'];
        $_SESSION['user_role']       = $user['role'];
        $_SESSION['account_status']  = $user['account_status'] ?? 'approved';
        $_SESSION['_created']        = time();
    }

    /** Refresh account_status from DB (call after admin updates it) */
    public static function refreshStatus(): void
    {
        if (!self::check()) return;
        $db  = Database::getInstance();
        $row = $db->fetchOne(
            "SELECT account_status FROM users WHERE id = " . self::id()
        );
        if ($row) {
            $_SESSION['account_status'] = $row['account_status'];
        }
    }

    /** Destroy the session */
    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Is a user currently logged in? */
    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /** Get current user array or null */
    public static function user(): ?array
    {
        if (!self::check()) return null;
        return [
            'id'             => $_SESSION['user_id'],
            'name'           => $_SESSION['user_name'],
            'role'           => $_SESSION['user_role'],
            'account_status' => $_SESSION['account_status'] ?? 'approved',
        ];
    }

    /** Get current role */
    public static function role(): string
    {
        return $_SESSION['user_role'] ?? '';
    }

    /** Get current account status */
    public static function accountStatus(): string
    {
        return $_SESSION['account_status'] ?? 'approved';
    }

    /** Is the current user's account approved? */
    public static function isApproved(): bool
    {
        return self::accountStatus() === 'approved';
    }

    /** Get current user ID */
    public static function id(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    /** Redirect helper */
    public static function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    /** Redirect authenticated + approved users to their dashboard */
    public static function redirectToDashboard(): never
    {
        // Unapproved tutors always go to status page
        if (self::role() === 'tutor' && !self::isApproved()) {
            self::redirect(BASE_URL . '/auth/account_status.php');
        }

        $map = [
            'student' => BASE_URL . '/pages/student/dashboard.php',
            'tutor'   => BASE_URL . '/pages/tutor/dashboard.php',
            'admin'   => BASE_URL . '/pages/admin/dashboard.php',
        ];
        self::redirect($map[self::role()] ?? BASE_URL . '/auth/login.php');
    }
}