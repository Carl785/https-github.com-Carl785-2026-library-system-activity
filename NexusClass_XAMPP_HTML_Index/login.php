<?php
// Load the shared code and send signed-in users straight to the dashboard.
require 'config/database.php';
require 'config/helpers.php';
require 'partials.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

// Read and validate the email and password from the login form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        flash('Please enter a valid email and password.', 'error');
        redirect('login.php');
    }

    // Use a prepared query to find the account by email.
    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.email, u.password_hash, u.role,
               COALESCE(r.password_version, 0) AS password_version
        FROM users u
        LEFT JOIN password_reset_tokens r ON r.user_id = u.id
        WHERE u.email = ?
        LIMIT 1
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Check the password hash, start the signed-in session, or show an error.
    if ($user && password_verify($password, $user['password_hash'])) {
        unset($user['password_hash']);

        session_regenerate_id(true);
        $_SESSION['user'] = $user;

        redirect('dashboard.php');
    }

    flash('Invalid email or password.', 'error');
}

// Render the fallback login page and submit new attempts to this route.
page_top('Login');
?>

<section class="auth-wrap">
    <div class="auth-card">

        <div class="logo-mark">NC</div>

        <h1>Welcome back</h1>

        <p class="muted">
            Log in to access Nexus Class.
        </p>

        <form action="login.php" method="POST" class="form-stack">

<?php /* Show the fields expected by the POST handler and links to home and registration. */ ?>
            <label>
                Email
                <input
                    type="email"
                    name="email"
                    placeholder="you@example.com"
                    required
                >
            </label>

            <label>
                Password
                <input
                    type="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                >
            </label>

            <button class="btn btn-primary" type="submit">
                Log In
            </button>

        </form>

        <p class="auth-switch"><a href="forgot_password.php">Forgot password?</a></p>

        <p class="auth-switch">
            <a href="index.html">← Back to home</a>
            <br><br>
            No account yet?
            <a href="register.php">Create one</a>
        </p>

    </div>
</section>

<?php page_bottom(); ?>
