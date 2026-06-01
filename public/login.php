<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

session_init();
if (is_logged_in()) redirect(BASE_URL . '/index.php');

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $stmt  = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($pass, $user['password_hash'])) {
        login_user($user);
        redirect(BASE_URL . '/index.php');
    }
    $error = 'Invalid email or password.';
}

layout_head('Log in');
?>
<div class="container" style="max-width:420px">
  <h2 class="mt-5 mb-4 text-center">Log in</h2>
  <?php if ($error): ?>
    <div class="alert alert-danger"><?= h($error) ?></div>
  <?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" required autofocus>
    </div>
    <div class="mb-3">
      <label class="form-label">Password</label>
      <input type="password" name="password" class="form-control" required>
    </div>
    <button class="btn btn-primary w-100">Log in</button>
  </form>
  <p class="text-center mt-3 text-muted small">
    Want to register an act? <a href="<?= BASE_URL ?>/register.php">Sign up here</a>.
  </p>
</div>
<?php layout_foot(); ?>
