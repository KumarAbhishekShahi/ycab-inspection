<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/views/layout.php';

$admin = require_role('admin');

/** Random temporary password, shown to the admin once. */
function temp_password(): string
{
    return rtrim(strtr(base64_encode(random_bytes(12)), '+/', '-_'), '=');
}

$errors = [];
$form = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'engineer'];

if (is_post()) {
    csrf_check();
    $action = input($_POST, 'action');

    if ($action === 'add') {
        $form['name']  = input($_POST, 'name');
        $form['email'] = mb_strtolower(input($_POST, 'email'));
        $form['phone'] = substr((string) preg_replace('/\D/', '', input($_POST, 'phone')), -10);
        $form['role']  = input($_POST, 'role');

        if ($form['name'] === '' || mb_strlen($form['name']) > 100) {
            $errors['name'] = 'Enter a name (up to 100 characters).';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 150) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($form['phone'] !== '' && strlen($form['phone']) !== 10) {
            $errors['phone'] = 'Enter a 10-digit phone number or leave it empty.';
        }
        if (!isset(options('roles')[$form['role']])) {
            $errors['role'] = 'Choose a role.';
        }

        if (!$errors) {
            $password = temp_password();
            try {
                db()->prepare('INSERT INTO users (name, email, phone, role, password_hash) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$form['name'], $form['email'], $form['phone'] ?: null, $form['role'], password_hash($password, PASSWORD_DEFAULT)]);
                audit('user_add', $admin['id'], 'user', (int) db()->lastInsertId(), $form['role']);
                $_SESSION['flash'] = ['text' => 'Added ' . $form['email'] . '.', 'password' => $password];
                redirect('/admin/users.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }
                $errors['email'] = 'A user with this email already exists.';
            }
        }
    } elseif ($action === 'deactivate' || $action === 'reset') {
        $stmt = db()->prepare('SELECT id, email FROM users WHERE id = ?');
        $stmt->execute([(int) input($_POST, 'id')]);
        $target = $stmt->fetch();
        // Own account is excluded: an admin must not lock themself out.
        if (!$target || (int) $target['id'] === $admin['id']) {
            forbid();
        }
        $id = (int) $target['id'];

        if ($action === 'deactivate') {
            db()->prepare('UPDATE users SET active = 0 WHERE id = ?')->execute([$id]);
            audit('user_deactivate', $admin['id'], 'user', $id);
            $_SESSION['flash'] = ['text' => 'Deactivated ' . $target['email'] . '.'];
        } else {
            $password = temp_password();
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            db()->prepare('DELETE FROM login_attempts WHERE username = ?')->execute([mb_strtolower($target['email'])]);
            audit('password_reset', $admin['id'], 'user', $id);
            $_SESSION['flash'] = ['text' => 'New password for ' . $target['email'] . '.', 'password' => $password];
        }
        redirect('/admin/users.php');
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$users = db()->query('SELECT id, name, email, phone, role, active FROM users ORDER BY active DESC, name')->fetchAll();

layout_header('Users', $admin);
?>
<h1>Users</h1>
<?php if ($flash): ?>
  <div class="alert notice" role="status">
    <?= e($flash['text']) ?>
    <?php if (isset($flash['password'])): ?><br>Temporary password: <code><?= e($flash['password']) ?></code><br>Shown once. Share it privately.<?php endif; ?>
  </div>
<?php endif; ?>

<div class="card">
  <h2>Add user</h2>
  <form method="post" action="/admin/users.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <?php foreach (['name' => ['Name', 'text'], 'email' => ['Email', 'email'], 'phone' => ['Phone (optional)', 'tel']] as $field => [$label, $type]): ?>
      <label for="<?= e($field) ?>"><?= e($label) ?></label>
      <input type="<?= e($type) ?>" id="<?= e($field) ?>" name="<?= e($field) ?>" value="<?= e($form[$field]) ?>" <?= $field === 'phone' ? '' : 'required' ?>>
      <?php if (isset($errors[$field])): ?><div class="alert"><?= e($errors[$field]) ?></div><?php endif; ?>
    <?php endforeach; ?>
    <label for="role">Role</label>
    <select id="role" name="role">
      <?php foreach (options('roles') as $code => $label): ?>
        <option value="<?= e($code) ?>" <?= $form['role'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($errors['role'])): ?><div class="alert"><?= e($errors['role']) ?></div><?php endif; ?>
    <div class="actions"><button>Add user</button></div>
  </form>
</div>

<?php foreach ($users as $u): ?>
  <div class="card">
    <strong><?= e($u['name']) ?></strong> · <?= e(option_label('roles', $u['role'])) ?><?= $u['active'] ? '' : ' · Deactivated' ?>
    <div class="muted"><?= e($u['email']) ?><?= $u['phone'] ? ' · ' . e($u['phone']) : '' ?></div>
    <?php if ((int) $u['id'] !== $admin['id']): ?>
      <div class="actions">
        <?php foreach (['reset' => 'Reset password'] + ($u['active'] ? ['deactivate' => 'Deactivate'] : []) as $action => $label): ?>
          <form method="post" action="/admin/users.php" onsubmit="return confirm('Are you sure?')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= e($action) ?>">
            <input type="hidden" name="id" value="<?= e($u['id']) ?>">
            <button class="secondary"><?= e($label) ?></button>
          </form>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php
layout_footer();
