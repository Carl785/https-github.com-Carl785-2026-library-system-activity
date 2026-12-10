<?php
// Read the configured app name and current user for the page header.
function page_top(string $title): void {
    global $APP_CONFIG;
    $app = $APP_CONFIG['app_name'] ?? 'Nexus Class';
    $user = $_SESSION['user'] ?? null;
?>
<?php /* Render the document header, shared stylesheet, and app link. */ ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($title) ?> - <?= e($app) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="brand"><a href="<?= $user ? 'dashboard.php' : 'index.html' ?>"><?= e($app) ?></a></div>
<?php /* Show signed-in users their role-specific navigation and profile information. */ ?>
    <?php if ($user): ?>
        <nav class="nav">
            <a href="dashboard.php">Dashboard</a>
            <?php if ($user['role'] === 'teacher'): ?>
                <a href="create_class.php">Create Class</a>
            <?php else: ?>
                <a href="join_class.php">Join Class</a>
            <?php endif; ?>
            <a href="logout.php">Logout</a>
        </nav>
        <div class="user-chip">
            <span><?= e($user['name']) ?></span>
            <small><?= e(ucfirst($user['role'])) ?></small>
        </div>
    <?php endif; ?>
</header>
<?php /* Open the main content area and render any pending flash message. */ ?>
<main class="container">
    <?php render_flash(); ?>
<?php
}

// Close the page layout and render the shared footer.
function page_bottom(): void {
?>
</main>
<footer class="footer">Nexus Class • Student & Teacher Classroom System</footer>
</body>
</html>
<?php
}
?>
