<?php
require 'config/database.php';
require 'config/helpers.php';
require 'partials.php';
// Require the teacher role and verify ownership of the selected class.
require_role('teacher');

$classId = (int)($_GET['class_id'] ?? $_POST['class_id'] ?? 0);
if (!teacher_owns_class($pdo, $classId, user_id())) exit('Invalid class.');

// Check the token and read the title, optional description, and link.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $link = trim($_POST['link_url'] ?? '');
    $filePath = null;

    if ($title === '') {
        flash('Material title is required.', 'error');
    } else {
        // Save the uploaded file if supplied and require at least a file or a link.
        try {
            if (!empty($_FILES['material_file']['name'])) {
                $filePath = save_uploaded_file($_FILES['material_file'], 'materials');
            }
            if (!$filePath && !$link) {
                flash('Add either a file or a link.', 'error');
            } else {
                // Insert the material with its file path and/or link and return to the class page.
                $stmt = $pdo->prepare("INSERT INTO materials (class_id,teacher_id,title,description,file_path,link_url) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$classId, user_id(), $title, $description, $filePath, $link ?: null]);
                flash('Material added.');
                redirect('class.php?id=' . $classId);
            }
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'error');
        }
    }
}

page_top('Add Material');
?>
<?php /* Render the multipart form for the teacher's resource. */ ?>
<div class="form-card">
    <h1>Add Material</h1>
    <form method="post" enctype="multipart/form-data" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <label>Title
            <input name="title" placeholder="e.g. Chapter 1 Networking" required>
        </label>
        <label>Description
            <textarea name="description" placeholder="Optional description"></textarea>
        </label>
        <label>File
            <input type="file" name="material_file" accept=".pdf,.docx,.pptx,.txt,.png,.jpg,.jpeg">
        </label>
        <div class="or">OR</div>
        <label>Link
            <input type="url" name="link_url" placeholder="https://example.com/resource">
        </label>
        <button class="btn btn-primary" type="submit">Add Material</button>
    </form>
</div>
<?php page_bottom(); ?>
