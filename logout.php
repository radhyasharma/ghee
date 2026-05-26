<?php
require_once __DIR__ . '/includes/functions.php';
logout_customer();
flash('info', 'You have been signed out.');
redirect('/');
