<?php
require 'config/database.php';
require 'config/helpers.php';
require 'partials.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
is_logged_in();

// Move the token out of the URL before rendering a page containing any resources.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token'])) {
    $token = $_GET['token'];
    unset($_SESSION['password_reset_token_hash']);
    if (is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        $_SESSION['password_reset_token_hash'] = hash('sha256', $token);
    }
    redirect('reset_password.php');
}

$tokenHash = $_SESSION['password_reset_token_hash'] ?? '';
$valid = false;
if ($tokenHash !== '') {
    $stmt = $pdo->prepare("
        SELECT 1 FROM password_reset_tokens WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP()
    ");
    $stmt->execute([$tokenHash]);
    $valid = (bool)$stmt->fetchColumn();
}

if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!is_string($password) || strlen($password) < 6 || strlen($password) > 72 || str_contains($password, "\0")) {
        flash('Choose a password between 6 and 72 bytes long.', 'error');
        redirect('reset_password.php');
    }
    if ($password !== $confirm) {
        flash('The passwords do not match.', 'error');
        redirect('reset_password.php');
    }

    // Change the password, consume the link, and expire older sessions in one statement.
    $stmt = $pdo->prepare("
        UPDATE users u
        JOIN password_reset_tokens r ON r.user_id = u.id
        SET u.password_hash = ?, r.token_hash = NULL, r.expires_at = UTC_TIMESTAMP(),
            r.password_version = r.password_version + 1
        WHERE r.token_hash = ? AND r.expires_at > UTC_TIMESTAMP()
    ");
    $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $tokenHash]);
    unset($_SESSION['password_reset_token_hash']);

    if ($stmt->rowCount() > 0) {
        unset($_SESSION['user'], $_SESSION['csrf_token']);
        session_regenerate_id(true);
        flash('Your password was changed. Log in with your new password.');
        redirect('login.php');
    }
    redirect('reset_password.php');
}

page_top('Reset password');
?>
<section class="auth-wrap">
    <div class="auth-card">
        <div class="logo-mark">NC</div>
        <h1>Reset password</h1>
        <?php if ($valid): ?>
            <form action="reset_password.php" method="post" class="form-stack">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label>New password
                    <input type="password" name="password" autocomplete="new-password" minlength="6" maxlength="72" required>
                </label>
                <label>Confirm new password
                    <input type="password" name="confirm_password" autocomplete="new-password" minlength="6" maxlength="72" required>
                </label>
                <button class="btn btn-primary" type="submit">Change password</button>
            </form>
        <?php else: ?>
            <p class="muted">This reset link is invalid, expired, or already used.</p>
            <p><a href="forgot_password.php">Request a new reset link</a></p>
        <?php endif; ?>
        <p class="auth-switch"><a href="index.html">Back to login</a></p>
    </div>
</section>
<?php page_bottom(); ?>
