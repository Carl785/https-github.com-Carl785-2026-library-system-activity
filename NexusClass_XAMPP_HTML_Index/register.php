<?php
// Load the shared code and redirect users who already signed in.
require 'config/database.php';
require 'config/helpers.php';
require 'partials.php';

if (is_logged_in()) redirect('dashboard.php');

// Check the form token and validate the account fields and role.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || !in_array($role, ['student','teacher'], true)) {
        flash('Please complete all fields correctly. Password must be at least 6 characters.', 'error');
    } else {
        // Save the new account with a hashed password or report a database error.
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
            flash('Account created successfully. You can now log in.');
            redirect('index.html');
        } catch (PDOException $e) {
            flash('That email is already registered.', 'error');
        }
    }
}

// Render the signup page and include the CSRF token in its POST form.
page_top('Register');
?>
<section class="auth-wrap">
    <div class="auth-card">
        <div class="logo-mark">NC</div>
        <h1>Create your account</h1>
        <p class="muted">Choose Student or Teacher and start using Nexus Class.</p>
        <form method="post" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<?php /* Collect the name, email, password, and student or teacher role. */ ?>
            <label>Full Name
                <input name="name" placeholder="e.g. Carl Cedrick Pensader" required>
            </label>
            <label>Email
                <input type="email" name="email" placeholder="you@example.com" required>
            </label>
            <label>Password
                <input type="password" name="password" placeholder="At least 6 characters" minlength="6" required>
            </label>
            <label>Role
                <select name="role" required>
                    <option value="">Select your role</option>
                    <option value="student">Student</option>
                    <option value="teacher">Teacher</option>
                </select>
            </label>
            <button class="btn btn-primary" type="submit">Create Account</button>
        </form>
        <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
    </div>
</section>
<?php page_bottom(); ?>
