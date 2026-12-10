<?php
// Start a PHP session only when one is not already active.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Read app.json for the name, upload rules, and timezone. The README lists its exact settings lines.
$configFile = __DIR__ . '/app.json';
$APP_CONFIG = file_exists($configFile)
    ? json_decode(file_get_contents($configFile), true)
    : ['app_name' => 'Nexus Class', 'max_upload_mb' => 10, 'allowed_extensions' => ['pdf','docx','pptx','txt','png','jpg','jpeg']];

date_default_timezone_set($APP_CONFIG['timezone'] ?? 'Asia/Manila');

// Escape values before inserting them into HTML.
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Send a redirect header and stop processing the current request.
function redirect(string $url): void {
    header("Location: {$url}");
    exit;
}

// Check that the user is signed in and enforce an expected role when required.
function is_logged_in(): bool {
    global $pdo;

    if (empty($_SESSION['user'])) {
        return false;
    }

    $stmt = $pdo->prepare("
        SELECT COALESCE(r.password_version, 0)
        FROM users u
        LEFT JOIN password_reset_tokens r ON r.user_id = u.id
        WHERE u.id = ?
    ");
    $stmt->execute([$_SESSION['user']['id']]);
    $version = $stmt->fetchColumn();
    if ($version !== false && (int)$version === (int)($_SESSION['user']['password_version'] ?? 0)) {
        return true;
    }

    unset($_SESSION['user']);
    return false;
}

function require_login(): void {
    if (!is_logged_in()) redirect('login.php');
}

function require_role(string $role): void {
    require_login();
    if (($_SESSION['user']['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('<h2>403 Forbidden</h2><p>You do not have permission to view this page.</p>');
    }
}

// Read the signed-in user's ID and role from the session.
function user_id(): int {
    return (int)($_SESSION['user']['id'] ?? 0);
}

function user_role(): string {
    return $_SESSION['user']['role'] ?? '';
}

// Create a session token and verify it on form requests that call verify_csrf().
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sent = $_POST['csrf_token'] ?? '';
        if (!is_string($sent) || $sent === '' || !hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
            http_response_code(403);
            exit('Invalid or expired form token. Refresh the page and try again.');
        }
    }
}

// Store a message in the session, display it once, and then clear it.
function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function render_flash(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        echo '<div class="flash '.e($f['type']).'">'.e($f['message']).'</div>';
        unset($_SESSION['flash']);
    }
}

// Generate the eight-character join code used for a new class.
function generate_class_code(): string {
    return strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
}

// Convert a stored assignment status into a styled label.
function status_badge(string $status): string {
    $label = strtoupper(str_replace('_', ' ', $status));
    return '<span class="badge badge-'.e(strtolower($status)).'">'.e($label).'</span>';
}

// Check whether a file was included and enforce the configured size and extension rules.
function save_uploaded_file(array $file, string $folder): ?string {
    global $APP_CONFIG;

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed.');
    }

    $maxBytes = ((int)($APP_CONFIG['max_upload_mb'] ?? 10)) * 1024 * 1024;
    if (($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('File is too large.');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = $APP_CONFIG['allowed_extensions'] ?? [];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('File type is not allowed.');
    }

    // Generate a safe filename, store the file in its uploads folder, and return its relative path.
    $safeName = bin2hex(random_bytes(12)) . '.' . $ext;
    $base = dirname(__DIR__) . '/uploads/' . $folder;
    if (!is_dir($base)) mkdir($base, 0775, true);

    $target = $base . '/' . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('Could not save uploaded file.');
    }

    return 'uploads/' . $folder . '/' . $safeName;
}

// Check teacher ownership or student enrollment before serving protected class features.
function teacher_owns_class(PDO $pdo, int $classId, int $teacherId): bool {
    $s = $pdo->prepare("SELECT COUNT(*) FROM classes WHERE id=? AND teacher_id=?");
    $s->execute([$classId, $teacherId]);
    return (bool)$s->fetchColumn();
}

function student_in_class(PDO $pdo, int $classId, int $studentId): bool {
    $s = $pdo->prepare("SELECT COUNT(*) FROM class_members WHERE class_id=? AND student_id=?");
    $s->execute([$classId, $studentId]);
    return (bool)$s->fetchColumn();
}
?>
