<?php
require 'config/database.php';
require 'config/helpers.php';
require 'partials.php';
// Require login and load the class and teacher by the class ID in the URL.
require_login();

$classId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT c.*, u.name teacher_name FROM classes c JOIN users u ON u.id=c.teacher_id WHERE c.id=?");
$stmt->execute([$classId]);
$class = $stmt->fetch();
if (!$class) exit('Class not found.');

// Allow access for the teacher who owns the class or a student enrolled in it.
$allowed = user_role() === 'teacher'
    ? ((int)$class['teacher_id'] === user_id())
    : student_in_class($pdo, $classId, user_id());

if (!$allowed) {
    http_response_code(403);
    exit('You do not have access to this class.');
}

// Verify and save a teacher's announcement, then return to the class page.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && user_role() === 'teacher' && isset($_POST['announcement'])) {
    verify_csrf();
    $content = trim($_POST['announcement'] ?? '');
    if ($content !== '') {
        $s = $pdo->prepare("INSERT INTO announcements (class_id,teacher_id,content) VALUES (?,?,?)");
        $s->execute([$classId, user_id(), $content]);
        flash('Announcement posted.');
    }
    redirect('class.php?id=' . $classId);
}

// Load announcements from newest to oldest for the stream.
$stmt = $pdo->prepare("SELECT * FROM announcements WHERE class_id=? ORDER BY created_at DESC");
$stmt->execute([$classId]);
$announcements = $stmt->fetchAll();

// Load assignments in due-date order and count each one's submissions.
$stmt = $pdo->prepare("
    SELECT a.*,
    (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id=a.id) submission_count
    FROM assignments a
    WHERE a.class_id=?
    ORDER BY a.due_date ASC
");
$stmt->execute([$classId]);
$assignments = $stmt->fetchAll();

// Load class materials and the roster of enrolled students.
$stmt = $pdo->prepare("SELECT * FROM materials WHERE class_id=? ORDER BY created_at DESC");
$stmt->execute([$classId]);
$materials = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT u.id,u.name,u.email
    FROM class_members cm JOIN users u ON u.id=cm.student_id
    WHERE cm.class_id=? ORDER BY u.name
");
$stmt->execute([$classId]);
$students = $stmt->fetchAll();

page_top($class['name']);
?>
<?php /* Show class information and the code students use to join. */ ?>
<section class="class-hero">
    <div>
        <p class="eyebrow"><?= e($class['subject']) ?></p>
        <h1><?= e($class['name']) ?></h1>
        <p><?= e($class['section']) ?> • Teacher: <?= e($class['teacher_name']) ?></p>
        <?php if ($class['description']): ?><p class="class-desc"><?= e($class['description']) ?></p><?php endif; ?>
    </div>
    <div class="code-box">
        <small>CLASS CODE</small>
        <strong><?= e($class['class_code']) ?></strong>
    </div>
</section>

<div class="two-col">
    <div>
<?php /* Show the announcement form to the teacher. */ ?>
        <?php if (user_role() === 'teacher'): ?>
        <section class="panel">
            <h2>Post Announcement</h2>
            <form method="post" class="form-stack">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <textarea name="announcement" placeholder="Share an update with your class..." required></textarea>
                <button class="btn btn-primary" type="submit">Post Announcement</button>
            </form>
        </section>
        <?php endif; ?>

<?php /* Render the saved announcements with their authors and dates. */ ?>
        <section class="panel">
            <div class="section-title">
                <h2>Stream</h2>
            </div>
            <?php if (!$announcements): ?>
                <p class="muted">No announcements yet.</p>
            <?php endif; ?>
            <?php foreach ($announcements as $a): ?>
                <article class="post">
                    <div class="avatar"><?= e(strtoupper(substr($class['teacher_name'],0,1))) ?></div>
                    <div>
                        <strong><?= e($class['teacher_name']) ?></strong>
                        <small><?= e(date('M j, Y g:i A', strtotime($a['created_at']))) ?></small>
                        <p><?= nl2br(e($a['content'])) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    </div>

    <div>
<?php /* List the classwork and show the assignment creation link to the teacher. */ ?>
        <section class="panel">
            <div class="section-title">
                <h2>Classwork</h2>
                <?php if (user_role() === 'teacher'): ?>
                    <a class="btn btn-small btn-primary" href="create_assignment.php?class_id=<?= $classId ?>">+ Assignment</a>
                <?php endif; ?>
            </div>
            <?php if (!$assignments): ?><p class="muted">No assignments yet.</p><?php endif; ?>
            <div class="list">
            <?php foreach ($assignments as $a): ?>
                <a class="list-row" href="assignment.php?id=<?= (int)$a['id'] ?>">
                    <div>
                        <strong><?= e($a['title']) ?></strong>
                        <small>Due <?= e(date('M j, Y g:i A', strtotime($a['due_date']))) ?> • <?= e($a['points']) ?> pts</small>
                    </div>
                    <?php if (user_role() === 'teacher'): ?>
                        <span><?= (int)$a['submission_count'] ?> submitted</span>
                    <?php else: ?>
                        <span>Open →</span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            </div>
        </section>

<?php /* List materials and open the uploaded file if one is available, or the saved link. */ ?>
        <section class="panel">
            <div class="section-title">
                <h2>Materials</h2>
                <?php if (user_role() === 'teacher'): ?>
                    <a class="btn btn-small" href="upload_material.php?class_id=<?= $classId ?>">+ Material</a>
                <?php endif; ?>
            </div>
            <?php if (!$materials): ?><p class="muted">No materials yet.</p><?php endif; ?>
            <div class="list">
            <?php foreach ($materials as $m): ?>
                <div class="list-row">
                    <div>
                        <strong><?= e($m['title']) ?></strong>
                        <small><?= e($m['description']) ?></small>
                    </div>
                    <?php if ($m['file_path']): ?>
                        <a class="btn btn-small" href="<?= e($m['file_path']) ?>" target="_blank">Open</a>
                    <?php elseif ($m['link_url']): ?>
                        <a class="btn btn-small" href="<?= e($m['link_url']) ?>" target="_blank" rel="noopener">Open</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            </div>
        </section>

<?php /* Show the teacher and enrolled students in the People panel. */ ?>
        <section class="panel">
            <h2>People</h2>
            <p><strong>Teacher:</strong> <?= e($class['teacher_name']) ?></p>
            <p class="muted"><?= count($students) ?> student(s)</p>
            <?php if ($students): ?>
                <div class="people-grid">
                    <?php foreach ($students as $s): ?>
                        <div class="person">
                            <div class="avatar"><?= e(strtoupper(substr($s['name'],0,1))) ?></div>
                            <div><strong><?= e($s['name']) ?></strong><small><?= e($s['email']) ?></small></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php page_bottom(); ?>
