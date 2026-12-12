<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
// Placeholder home page. F06 replaces this with login + inspections list.
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>YCAB Inspection</title>
  <style>
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;margin:0;padding:24px;color:#1f2937;background:#f8fafc}
    .card{max-width:520px;margin:40px auto;background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 3px rgba(0,0,0,.08)}
    h1{font-size:1.25rem;margin:0 0 8px} p{color:#4b5563;line-height:1.5}
  </style>
</head>
<body>
  <div class="card">
    <h1>Inspection Report – YOGa Clean Air Bubble (Y-CAB)</h1>
    <p>Site inspection app — Phase 1 is being built.</p>
    <p><small>Environment: <?= e(config('app_env')) ?> · <?= e(date('j M Y, h:i a')) ?></small></p>
  </div>
</body>
</html>
