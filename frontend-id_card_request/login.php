<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_auth()) {
    redirect_by_role(current_role());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = trim((string) ($_POST['password'] ?? ''));

    if ($username === '' || $password === '') {
        flash_message('error', 'Enter both username and password.');
    } elseif (attempt_portal_login($username, $password)) {
        redirect_by_role(current_role());
    }
}

render_document_start('Login', 'login-body');
?>
<div class="login-scene">
  <form class="login-card" method="post" action="<?= html_escape(frontend_url('login.php')) ?>">
    <input type="text" name="username" placeholder="Email Address" value="<?= html_escape($_POST['username'] ?? '') ?>">
    <p class="login-hint">Use your registered portal email.</p>
    <input type="password" name="password" placeholder="Password">
    <p class="login-hint">Remember : Passwords are CASE SENSITIVE</p>
    <button class="login-button" type="submit">Sign In</button>
    <a class="login-footer-link" href="<?= html_escape(frontend_url('login.php')) ?>">Forgot Password?</a>
    <div class="login-demo-note">
      Sign in with your real account credentials linked to the backend database.
    </div>
  </form>
</div>
<?php render_document_end(); ?>

