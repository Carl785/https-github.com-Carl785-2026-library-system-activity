<?php
require 'config/database.php';
require 'config/helpers.php';
require 'config/password_reset.php';
require 'partials.php';

header('Cache-Control: no-store');
is_logged_in();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = $_POST['email'] ?? '';
    $email = is_string($email) ? strtolower(trim($email)) : '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        flash('Enter a valid email address.', 'error');
        redirect('forgot_password.php');
    }

    $stmt = $pdo->prepare('SELECT id, email FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $account = $stmt->fetch();

    if ($account) {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);

        // Issue at most one new link per account per minute, even on concurrent requests.
        $stmt = $pdo->prepare("
            INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
            VALUES (?, ?, UTC_TIMESTAMP() + INTERVAL 30 MINUTE)
            ON DUPLICATE KEY UPDATE
                token_hash = IF(expires_at <= UTC_TIMESTAMP() + INTERVAL 29 MINUTE, ?, token_hash),
                expires_at = IF(expires_at <= UTC_TIMESTAMP() + INTERVAL 29 MINUTE,
                                UTC_TIMESTAMP() + INTERVAL 30 MINUTE, expires_at)
        ");
        $stmt->execute([$account['id'], $tokenHash, $tokenHash]);

        if ($stmt->rowCount() > 0 && !send_password_reset_link($account['email'], $token)) {
            $stmt = $pdo->prepare("
                UPDATE password_reset_tokens SET token_hash = NULL, expires_at = UTC_TIMESTAMP()
                WHERE token_hash = ?
            ");
            $stmt->execute([$tokenHash]);
            error_log('Nexus Class could not deliver a password reset email.');
        }
    }

    flash('If an account uses that email, you’ll receive a link to reset your password.');
    redirect('forgot_password.php');
}

page_top('Forgot password');
?>
<section class="auth-wrap">
    <div class="auth-card">
        <div class="logo-mark">NC</div>
        <h1>Forgot password?</h1>
        <p class="muted">Enter the email address you use to sign in.</p>
        <?php if (uses_local_password_reset_outbox()): ?>
            <p class="muted">On this XAMPP installation, open the reset email in <code>%TEMP%\nexusclass-reset-mail</code>.</p>
        <?php endif; ?>
        <form action="forgot_password.php" method="post" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label>Email
                <input type="email" name="email" autocomplete="email" maxlength="190" required>
            </label>
            <button class="btn btn-primary" type="submit">Send reset link</button>
        </form>
        <p class="auth-switch"><a href="index.html">Back to login</a></p>
    </div>
</section>
<?php page_bottom(); ?>
