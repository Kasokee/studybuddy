<?php
/**
 * StudyBuddy – Root entry point
 * Redirects authenticated users to their dashboard,
 * unauthenticated users to login.
 */

require_once dirname(__DIR__) . '/app/helpers/bootstrap.php';

if (Auth::check()) {
    Auth::redirectToDashboard();
} else {
    Auth::redirect(BASE_URL . '/auth/login.php');
}