<?php
require 'config/database.php';
require 'config/helpers.php';
require 'partials.php';
// Require the teacher role before opening the grading page.
require_role('teacher');

// Load the submission, student, assignment points, class owner, and any existing grade.
$submissionId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT s.*, u.name student_name, u.email student_email,
           a.title assignment_title, a.points, a.class_id,
           c.name class_name, c.teacher_id,
           g.id grade_id, g.score, g.feedback
    FROM submissions s
    JOIN users u ON u.id=s.student_id
    JOIN assignments a ON a.id=s.assignment_id
    JOIN classes c ON c.id=a.class_id
    LEFT JOIN grades g ON g.submission_id=s.id
    WHERE s.id=?
");
$stmt->execute([$submissionId]);
$s = $stmt->fetch();

// Allow grading only for the teacher who owns this class.
if (!$s || (int)$s['teacher_id'] !== user_id()) exit('Access denied.');

// Read the score and feedback sent by the Return Grade form after checking its token.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $score = (float)($_POST['score'] ?? 0);
    $feedback = trim($_POST['feedback'] ?? '');

    // Reject any score below zero or above the assignment's maximum points.
    if ($score < 0 || $score > (float)$s['points']) {
        flash('Score must be between 0 and ' . $s['points'] . '.', 'error');
    } else {
        if ($s['grade_id']) {
            // Update the score, feedback, and grading timestamp when a grade already exists.
            $stmt = $pdo->prepare("UPDATE grades SET score=?, feedback=?, graded_at=NOW() WHERE id=?");
            $stmt->execute([$score, $feedback, $s['grade_id']]);
        } else {
            // Insert the first grade for this submission.
            $stmt = $pdo->prepare("INSERT INTO grades (submission_id,teacher_id,score,feedback) VALUES (?,?,?,?)");
            $stmt->execute([$submissionId, user_id(), $score, $feedback]);
        }
        // Mark the submission as graded, confirm the save, and return to the assignment.
        $pdo->prepare("UPDATE submissions SET status='graded' WHERE id=?")->execute([$submissionId]);
        flash('Grade returned to student.');
        redirect('assignment.php?id=' . (int)$s['assignment_id']);
    }
}

page_top('Grade Submission');
?>
<?php /* Show the student's submitted answer, file, or link for review before grading. */ ?>
<div class="page-head">
    <div>
        <a class="back-link" href="assignment.php?id=<?= (int)$s['assignment_id'] ?>">← Back to assignment</a>
        <h1><?= e($s['student_name']) ?></h1>
        <p class="muted"><?= e($s['assignment_title']) ?> • <?= e($s['class_name']) ?></p>
    </div>
</div>

<div class="two-col">
    <section class="panel">
        <h2>Submission</h2>
        <p><strong>Status:</strong> <?= status_badge($s['status']) ?></p>
        <p><strong>Submitted:</strong> <?= e(date('M j, Y g:i A', strtotime($s['submitted_at']))) ?></p>

        <?php if ($s['text_answer']): ?>
            <h3>Text Answer</h3>
            <div class="answer-box"><?= nl2br(e($s['text_answer'])) ?></div>
        <?php endif; ?>

        <?php if ($s['link_url']): ?>
            <p><a class="btn" target="_blank" rel="noopener" href="<?= e($s['link_url']) ?>">Open Submitted Link</a></p>
        <?php endif; ?>

        <?php if ($s['file_path']): ?>
            <p><a class="btn" target="_blank" href="<?= e($s['file_path']) ?>">Open Submitted File</a></p>
        <?php endif; ?>
    </section>

<?php /* Display the grading form with the maximum score and any saved grade and feedback. */ ?>
    <section class="panel">
        <h2>Grade</h2>
        <form method="post" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= $submissionId ?>">
            <label>Score (max <?= e($s['points']) ?>)
                <input type="number" name="score" min="0" max="<?= e($s['points']) ?>" step="0.01" value="<?= e($s['score'] ?? '') ?>" placeholder="e.g. 45" required>
            </label>
            <label>Teacher Feedback
                <textarea name="feedback" placeholder="Write feedback for the student..."><?= e($s['feedback'] ?? '') ?></textarea>
            </label>
            <button class="btn btn-primary" type="submit">Return Grade</button>
        </form>
    </section>
</div>
<?php page_bottom(); ?>
