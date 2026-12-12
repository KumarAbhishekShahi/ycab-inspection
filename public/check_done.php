<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/views/layout.php';

// F08: thank-you page. Shows nothing that was submitted.
header('X-Robots-Tag: noindex, nofollow');
$whatsapp = (string) preg_replace('/\D/', '', (string) config('company_whatsapp', ''));

layout_header('Thank you');
?>
<div class="brand">
  <?php if (is_file(APP_ROOT . '/public/assets/brand/logo.png')): ?><img src="/assets/brand/logo.png" alt=""><?php endif; ?>
  <strong>YOGa Clean Air · Y-CAB</strong>
</div>
<div class="card">
  <h1>Thank you, we have your details</h1>
  <p>What happens next: our team looks at your answers and photos, then calls or messages you with a quote and next
    steps, or with times for a site visit.</p>
  <?php if ($whatsapp !== ''): ?><p><a class="button" href="https://wa.me/<?= e($whatsapp) ?>">Message us on WhatsApp</a></p><?php endif; ?>
</div>
<?php
?>
<script src="/assets/check.js?v=<?= e(filemtime(APP_ROOT . '/public/assets/check.js')) ?>" defer></script>
<?php
layout_footer();
