<?php
/**
 * Newsletter subscribe — POST /api/subscribe.php
 */
require_once __DIR__ . '/../includes/functions.php';

require_csrf();

$email = filter_var(input('email'), FILTER_VALIDATE_EMAIL);
if (!$email) {
    flash('error', 'Please enter a valid email address.');
    redirect($_SERVER['HTTP_REFERER'] ?? '/');
}

try {
    db_query(
        "INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)",
        [$email]
    );
    flash('success', 'Welcome to the family ✦  Recipes incoming.');
} catch (Exception $e) {
    flash('error', 'Could not subscribe right now. Please try again.');
}

redirect($_SERVER['HTTP_REFERER'] ?? '/');
