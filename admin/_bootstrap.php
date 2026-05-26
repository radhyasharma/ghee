<?php
/**
 * Bootstrap file - include at top of every admin page (except login).
 * Enforces admin authentication.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if (ob_get_level() === 0) ob_start();