<?php
/**
 * Bootstrap – loaded at the top of every public PHP file.
 *
 * Responsibilities:
 *  1. Load all config constants
 *  2. Load .env environment variables
 *  3. Register PSR-0-style class autoloader
 *  4. Load global helper functions
 *  5. Start Auth session
 */

// ── 1. Config ────────────────────────────────────────────────────
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

// ── 2. Environment variables (.env) ──────────────────────────────
require_once dirname(__DIR__, 2) . '/config/env.php';

// ── 3. Class autoloader ──────────────────────────────────────────
spl_autoload_register(function (string $className): void {
    $searchPaths = [
        APP_PATH . '/helpers/'     . $className . '.php',
        APP_PATH . '/models/'      . $className . '.php',
        APP_PATH . '/controllers/' . $className . '.php',
    ];
    foreach ($searchPaths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// ── 4. Global helpers ────────────────────────────────────────────
require_once APP_PATH . '/helpers/Helpers.php';

// ── 5. Start session via Auth ────────────────────────────────────
Auth::start();