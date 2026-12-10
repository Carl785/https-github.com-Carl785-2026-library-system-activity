<?php
require 'config/database.php';
require 'config/helpers.php';
require 'partials.php';
// Limit class creation to the teacher role.
require_role('teacher');

// Check the form token and require a class name.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '') {
        flash('Class name is required.', 'error');
    } else {
        // Generate a join code and retry if it is already in use.
        do {
            $code = generate_class_code();
            $s = $pdo->prepare("SELECT COUNT(*) FROM classes WHERE class_code=?");
            $s->execute([$code]);
        } while ($s->fetchColumn());

        // Save the class under the current teacher and open the new class page.
        $stmt = $pdo->prepare("INSERT INTO classes (teacher_id,name,subject,section,description,class_code) VALUES (?,?,?,?,?,?)");
        $stmt->execute([user_id(), $name, $subject, $section, $description, $code]);
        flash("Class created. Class code: {$code}");
        redirect('class.php?id=' . $pdo->lastInsertId());
    }
}

page_top('Create Class');
?>
<?php /* Render the class creation form and send its fields to the POST handler. */ ?>
<div class="form-card">
    <h1>Create Class</h1>
    <p class="muted">A unique class code will be generated automatically.</p>
    <form method="post" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Class Name
            <input name="name" placeholder="e.g. Computer Networking" required>
        </label>
        <label>Subject / Course Code
            <input name="subject" placeholder="e.g. CS PC 322">
        </label>
        <label>Section
            <input name="section" placeholder="e.g. BSIT 3-B">
        </label>
        <label>Description
            <textarea name="description" placeholder="Short description of this class"></textarea>
        </label>
        <button class="btn btn-primary" type="submit">Create Class</button>
    </form>
</div>
<?php page_bottom(); ?>
