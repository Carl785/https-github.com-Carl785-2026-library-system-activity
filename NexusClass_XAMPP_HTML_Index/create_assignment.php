<?php
require 'config/database.php';
require 'config/helpers.php';
require 'partials.php';
// Require the teacher role and verify that they own the selected class.
require_role('teacher');

$classId = (int)($_GET['class_id'] ?? $_POST['class_id'] ?? 0);
if (!teacher_owns_class($pdo, $classId, user_id())) exit('Invalid class.');

// Validate the form token and read the title, points, instructions, and due date.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');
    $points = max(1, (int)($_POST['points'] ?? 100));
    $due = $_POST['due_date'] ?? '';

    if ($title === '' || $due === '') {
        flash('Title and due date are required.', 'error');
    } else {
        // Save an optional attachment, insert the assignment, and return to the class page.
        $filePath = null;
        try {
            if (!empty($_FILES['attachment']['name'])) {
                $filePath = save_uploaded_file($_FILES['attachment'], 'assignments');
            }
            $stmt = $pdo->prepare("INSERT INTO assignments (class_id,teacher_id,title,instructions,points,due_date,attachment_path) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$classId, user_id(), $title, $instructions, $points, $due, $filePath]);
            flash('Assignment created.');
            redirect('class.php?id=' . $classId);
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'error');
        }
    }
}

page_top('Create Assignment');
?>
<?php /* Render a multipart form for the assignment fields and optional file attachment. */ ?>
<div class="form-card">
    <h1>Create Assignment</h1>
    <form method="post" enctype="multipart/form-data" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <label>Title
            <input name="title" placeholder="e.g. Delay, Loss, and Throughput" required>
        </label>
        <label>Instructions
            <textarea name="instructions" placeholder="Explain what students need to do"></textarea>
        </label>
        <div class="form-row">
            <label>Points
                <input type="number" min="1" name="points" value="100" required>
            </label>
            <label>Due Date & Time
                <input type="datetime-local" name="due_date" required>
            </label>
        </div>
        <label>Attachment (optional)
            <input type="file" name="attachment" accept=".pdf,.docx,.pptx,.txt,.png,.jpg,.jpeg">
        </label>
        <button class="btn btn-primary" type="submit">Publish Assignment</button>
    </form>
</div>
<?php page_bottom(); ?>
