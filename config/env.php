<?php
/**
 * Environment loader
 * Reads key=value pairs from ROOT_PATH/.env and stores them
 * in $_ENV, $_SERVER, and via putenv() so getenv() works too.
 *
 * Rules:
 *  - Lines starting with # are comments
 *  - Blank lines are ignored
 *  - Values wrapped in quotes have the quotes stripped
 *  - Inline comments (value # comment) are NOT supported — keep values clean
 */

function loadEnv(string $path): void
{
    if (!file_exists($path)) {
        // .env is optional in production (use real env vars instead)
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (!str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);

        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        if (!array_key_exists($key, $_ENV) && !array_key_exists($key, $_SERVER)) {
            putenv("$key=$value");
            $_ENV[$key]    = $value;
            $_SERVER[$key] = $value;
        }
    }
}

loadEnv(ROOT_PATH . '/.env');

function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? getenv($key);
    return ($value !== false && $value !== null) ? $value : $default;
}