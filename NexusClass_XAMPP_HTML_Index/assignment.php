<?php
require 'config/database.php';
require 'config/helpers.php';
require 'partials.php';
// Require login and load the selected assignment with its class and teacher.
require_login();

$assignmentId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT a.*, c.name class_name, c.id class_id, c.teacher_id, u.name teacher_name
    FROM assignments a
    JOIN classes c ON c.id=a.class_id
    JOIN users u ON u.id=c.teacher_id
    WHERE a.id=?
");
$stmt->execute([$assignmentId]);
$a = $stmt->fetch();
if (!$a) exit('Assignment not found.');

// Allow the class owner or enrolled student to open the assignment.
$allowed = user_role() === 'teacher'
    ? ((int)$a['teacher_id'] === user_id())
    : student_in_class($pdo, (int)$a['class_id'], user_id());
if (!$allowed) exit('Access denied.');

// Read the student's text and link after checking the form token.
if (user_role() === 'student' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $text = trim($_POST['text_answer'] ?? '');
    $link = trim($_POST['link_url'] ?? '');
    $filePath = null;

    // Save the uploaded submission file if the student attached one.
    try {
        if (!empty($_FILES['submission_file']['name'])) {
            $filePath = save_uploaded_file($_FILES['submission_file'], 'submissions');
        }

        // Find earlier work by this student and set the status using the due date.
        $stmt = $pdo->prepare("SELECT id FROM submissions WHERE assignment_id=? AND student_id=?");
        $stmt->execute([$assignmentId, user_id()]);
        $existing = $stmt->fetchColumn();

        $status = strtotime($a['due_date']) < time() ? 'late' : 'turned_in';

        // Update the existing submission or insert a new one. Keep the old file unless replaced.
        if ($existing) {
            $stmt = $pdo->prepare("
                UPDATE submissions
                SET text_answer=?, link_url=?, file_path=COALESCE(?,file_path), status=?, submitted_at=NOW()
                WHERE id=? AND student_id=?
            ");
            $stmt->execute([$text, $link, $filePath, $status, $existing, user_id()]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO submissions (assignment_id,student_id,text_answer,link_url,file_path,status,submitted_at)
                VALUES (?,?,?,?,?,?,NOW())
            ");
            $stmt->execute([$assignmentId, user_id(), $text, $link, $filePath, $status]);
        }

        // Confirm the submission and reopen the assignment, or show an upload error.
        flash('Assignment submitted successfully.');
        redirect('assignment.php?id=' . $assignmentId);
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'error');
    }
}

// Load the signed-in student's submission and the grade tied to that row.
$submission = null;
$grade = null;
$submissions = [];
if (user_role() === 'student') {
    $stmt = $pdo->prepare("SELECT * FROM submissions WHERE assignment_id=? AND student_id=?");
    $stmt->execute([$assignmentId, user_id()]);
    $submission = $stmt->fetch();

    if ($submission) {
        $stmt = $pdo->prepare("SELECT * FROM grades WHERE submission_id=?");
        $stmt->execute([$submission['id']]);
        $grade = $stmt->fetch();
    }
} else {
    // Load all submissions and their grades for the teacher's view.
    $stmt = $pdo->prepare("
        SELECT s.*, u.name student_name, g.score, g.feedback, g.id grade_id
        FROM submissions s
        JOIN users u ON u.id=s.student_id
        LEFT JOIN grades g ON g.submission_id=s.id
        WHERE s.assignment_id=?
        ORDER BY s.submitted_at DESC
    ");
    $stmt->execute([$assignmentId]);
    $submissions = $stmt->fetchAll();
}

page_top($a['title']);
?>
<?php /* Display the assignment title, deadline, instructions, points, and optional attachment. */ ?>
<div class="page-head">
    <div>
        <a class="back-link" href="class.php?id=<?= (int)$a['class_id'] ?>">← <?= e($a['class_name']) ?></a>
        <h1><?= e($a['title']) ?></h1>
        <p class="muted">Teacher: <?= e($a['teacher_name']) ?></p>
    </div>
    <div class="due-card">
        <small>DUE</small>
        <strong><?= e(date('M j, Y', strtotime($a['due_date']))) ?></strong>
        <span><?= e(date('g:i A', strtotime($a['due_date']))) ?></span>
    </div>
</div>

<div class="two-col">
    <section class="panel">
        <h2>Instructions</h2>
        <p class="preline"><?= nl2br(e($a['instructions'] ?: 'No additional instructions.')) ?></p>
        <p><strong>Points:</strong> <?= e($a['points']) ?></p>
        <?php if ($a['attachment_path']): ?>
            <a class="btn" href="<?= e($a['attachment_path']) ?>" target="_blank">Open Attachment</a>
        <?php endif; ?>
    </section>

<?php /* Show the student's current submission, grade, and feedback if available. */ ?>
    <?php if (user_role() === 'student'): ?>
    <section class="panel">
        <h2>Your Work</h2>
        <?php if ($submission): ?>
            <p><?= status_badge($grade ? 'graded' : $submission['status']) ?></p>
            <p class="muted">Submitted <?= e(date('M j, Y g:i A', strtotime($submission['submitted_at']))) ?></p>
            <?php if ($submission['file_path']): ?><p><a href="<?= e($submission['file_path']) ?>" target="_blank">View submitted file</a></p><?php endif; ?>
            <?php if ($submission['link_url']): ?><p><a href="<?= e($submission['link_url']) ?>" target="_blank" rel="noopener">Open submitted link</a></p><?php endif; ?>
        <?php endif; ?>

        <?php if ($grade): ?>
            <div class="grade-box">
                <small>GRADE</small>
                <strong><?= e($grade['score']) ?> / <?= e($a['points']) ?></strong>
                <p><?= nl2br(e($grade['feedback'] ?: 'No feedback provided.')) ?></p>
            </div>
        <?php endif; ?>

<?php /* Send new or revised work to this route. The file input requires multipart encoding. */ ?>
        <form method="post" enctype="multipart/form-data" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label>Text Answer
                <textarea name="text_answer" placeholder="Type your answer here..."><?= e($submission['text_answer'] ?? '') ?></textarea>
            </label>
            <label>Link
                <input type="url" name="link_url" placeholder="https://example.com/your-work" value="<?= e($submission['link_url'] ?? '') ?>">
            </label>
            <label>File
                <input type="file" name="submission_file" accept=".pdf,.docx,.pptx,.txt,.png,.jpg,.jpeg">
            </label>
            <button class="btn btn-primary" type="submit" onclick="return confirm('Are you sure you want to turn in this assignment?')">
                <?= $submission ? 'Resubmit' : 'Turn In' ?>
            </button>
        </form>
    </section>
    <?php else: ?>
<?php /* List student submissions and link each row to its grading page. */ ?>
    <section class="panel">
        <h2>Student Submissions</h2>
        <?php if (empty($submissions)): ?><p class="muted">No submissions yet.</p><?php endif; ?>
        <div class="list">
            <?php foreach ($submissions as $s): ?>
                <a class="list-row" href="grade_submission.php?id=<?= (int)$s['id'] ?>">
                    <div>
                        <strong><?= e($s['student_name']) ?></strong>
                        <small><?= e(date('M j, Y g:i A', strtotime($s['submitted_at']))) ?></small>
                    </div>
                    <div>
                        <?= status_badge($s['grade_id'] ? 'graded' : $s['status']) ?>
                        <?php if ($s['grade_id']): ?><span class="score"><?= e($s['score']) ?>/<?= e($a['points']) ?></span><?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
<?php page_bottom(); ?>
