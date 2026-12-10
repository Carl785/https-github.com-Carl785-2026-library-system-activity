<?php
require 'config/database.php';
require 'config/helpers.php';
require 'partials.php';
// Limit enrollment through this page to students.
require_role('student');

// Check the token, normalize the join code, and look up the class.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $code = strtoupper(trim($_POST['class_code'] ?? ''));

    $stmt = $pdo->prepare("SELECT id,name FROM classes WHERE class_code=?");
    $stmt->execute([$code]);
    $class = $stmt->fetch();

    if (!$class) {
        flash('Class code not found.', 'error');
    } else {
        // Save the student-to-class membership and redirect to the class page.
        try {
            $stmt = $pdo->prepare("INSERT INTO class_members (class_id,student_id) VALUES (?,?)");
            $stmt->execute([(int)$class['id'], user_id()]);
            flash('You joined ' . $class['name'] . '.');
        } catch (PDOException $e) {
            flash('You are already in this class.', 'error');
        }
        redirect('class.php?id=' . (int)$class['id']);
    }
}

page_top('Join Class');
?>
<?php /* Show the class-code form that sends the enrollment request. */ ?>
<div class="form-card narrow">
    <h1>Join a Class</h1>
    <p class="muted">Enter the class code provided by your teacher.</p>
    <form method="post" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Class Code
            <input name="class_code" placeholder="e.g. A1B2C3D4" maxlength="12" required>
        </label>
        <button class="btn btn-primary" type="submit">Join Class</button>
    </form>
</div>
<?php page_bottom(); ?>
