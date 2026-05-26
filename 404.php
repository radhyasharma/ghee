<?php
http_response_code(404);
require_once __DIR__ . '/includes/functions.php';
$current_page = '';
$page_title = '404 - Page Not Found';
include __DIR__ . '/includes/header.php';
?>
<style>
.e404 {
  max-width: 600px; margin: 0 auto;
  padding: 80px 24px; text-align: center;
}
.e404 .big {
  font-family: 'Fraunces', serif;
  font-size: 8rem; line-height: 1;
  color: var(--primary);
  font-style: italic;
  margin-bottom: 16px;
}
.e404 h1 {
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  margin-bottom: 12px;
}
.e404 p { color: var(--muted); margin-bottom: 28px; }
</style>
<div class="e404">
  <div class="big">404</div>
  <h1>This page got lost in the pantry</h1>
  <p>The page you're looking for doesn't exist or has been moved.</p>
  <a href="/" class="btn btn-primary">Back to Home</a>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
