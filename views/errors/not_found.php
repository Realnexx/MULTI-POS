<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>404 - Page not found</title>
<link rel="stylesheet" href="<?= htmlspecialchars(url('assets/css/access-denied.css'), ENT_QUOTES, 'UTF-8') ?>">
</head><body><main class="access-card">
<p class="eyebrow">404</p><h1>Page not found</h1>
<p class="message">The page you requested is unavailable.</p>
<div class="actions"><a class="primary" href="<?= htmlspecialchars(url('?route=home'), ENT_QUOTES, 'UTF-8') ?>">Return to homepage</a></div>
</main></body></html>
