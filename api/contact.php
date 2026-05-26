<?php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/contact.php');
require_csrf();

$name = input('name');
$email = filter_var(input('email'), FILTER_VALIDATE_EMAIL);
$phone = input('phone');
$subject = input('subject');
$message = input('message');

if (!$name || !$email || !$subject || !$message) {
    flash('error', 'Please fill in all required fields.');
    redirect('/contact.php');
}

try {
    db_insert(
        "INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?,?,?,?,?)",
        [$name, $email, $phone, $subject, $message]
    );

    $body = "<h3>New contact message</h3>"
          . "<p><strong>From:</strong> " . e($name) . " (" . e($email) . ")</p>"
          . "<p><strong>Phone:</strong> " . e($phone) . "</p>"
          . "<p><strong>Subject:</strong> " . e($subject) . "</p>"
          . "<p><strong>Message:</strong><br>" . nl2br(e($message)) . "</p>";
    @send_email(get_setting('site_email', SITE_EMAIL), "Contact: $subject", $body);

    flash('success', 'Thanks for writing in. We will get back to you within 24 hours.');
} catch (Exception $e) {
    flash('error', 'Could not send your message right now. Please try emailing us directly.');
}

redirect('/contact.php');
