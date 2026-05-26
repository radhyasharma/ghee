<?php
require_once __DIR__ . '/../includes/functions.php';
unset($_SESSION['admin_id']);
session_regenerate_id(true);
flash('info', 'You have been signed out.');
redirect('/admin/login.php');
