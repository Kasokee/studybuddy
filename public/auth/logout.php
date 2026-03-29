<?php
require_once dirname(__DIR__, 2) . '/app/helpers/bootstrap.php';
Auth::logout();
Auth::redirect(BASE_URL . '/auth/login.php?msg=logged_out');