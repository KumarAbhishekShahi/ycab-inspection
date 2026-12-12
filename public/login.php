<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/views/layout.php';

if (current_user() !== null) {
    redirect('/index.php');
}

$error = null;
$email = '';
if (is_post()) {
    csrf_check();
    $email = input($_POST, 'email');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $error = attempt_login($email, $password);
    if ($error === null) {
        redirect('/index.php');
    }
}

layout_header('Log in');
?>
<div class="auth">
  <div class="auth-brand">
    <h1>YOGa Clean Air</h1>
    <p>Y-CAB site inspections: capture the site, share the report, track to installation.</p>
  </div>
  <div class="auth-body">
    <?php if ($error !== null): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="/login.php">
      <?= csrf_field() ?>
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
      <label for="password">Password</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required>
      <div class="actions"><button>Log in</button></div>
    </form>
  </div>
</div>
<?php
layout_footer();
