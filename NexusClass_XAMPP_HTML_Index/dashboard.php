<?php
require 'config/database.php';
require 'config/helpers.php';
require 'partials.php';
// Require login and read the current user's ID and role.
require_login();

$uid = user_id();
$role = user_role();

// Load the teacher's classes with student and assignment counts.
if ($role === 'teacher') {
    $stmt = $pdo->prepare("
        SELECT c.*,
        (SELECT COUNT(*) FROM class_members cm WHERE cm.class_id=c.id) AS student_count,
        (SELECT COUNT(*) FROM assignments a WHERE a.class_id=c.id) AS assignment_count
        FROM classes c
        WHERE c.teacher_id=?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$uid]);
    $classes = $stmt->fetchAll();

    // Find the latest submissions in the teacher's classes that still need a grade.
    $stmt = $pdo->prepare("
        SELECT s.id submission_id, u.name student_name, a.title assignment_title, c.name class_name, s.submitted_at
        FROM submissions s
        JOIN users u ON u.id=s.student_id
        JOIN assignments a ON a.id=s.assignment_id
        JOIN classes c ON c.id=a.class_id
        LEFT JOIN grades g ON g.submission_id=s.id
        WHERE c.teacher_id=? AND g.id IS NULL
        ORDER BY s.submitted_at DESC LIMIT 8
    ");
    $stmt->execute([$uid]);
    $needsGrading = $stmt->fetchAll();
} else {
    // Load classes the student joined and count assignments due today or later.
    $stmt = $pdo->prepare("
        SELECT c.*, u.name teacher_name,
        (SELECT COUNT(*) FROM assignments a WHERE a.class_id=c.id AND a.due_date >= CURDATE()) AS upcoming_count
        FROM class_members cm
        JOIN classes c ON c.id=cm.class_id
        JOIN users u ON u.id=c.teacher_id
        WHERE cm.student_id=?
        ORDER BY cm.joined_at DESC
    ");
    $stmt->execute([$uid]);
    $classes = $stmt->fetchAll();

    // Derive each student's dashboard status and include any recorded score.
    $stmt = $pdo->prepare("
        SELECT a.id, a.title, a.due_date, c.name class_name,
            CASE
                WHEN s.id IS NOT NULL THEN IF(g.id IS NOT NULL,'graded','turned_in')
                WHEN a.due_date < NOW() THEN 'missing'
                ELSE 'assigned'
            END AS status,
            g.score, a.points
        FROM class_members cm
        JOIN assignments a ON a.class_id=cm.class_id
        JOIN classes c ON c.id=a.class_id
        LEFT JOIN submissions s ON s.assignment_id=a.id AND s.student_id=?
        LEFT JOIN grades g ON g.submission_id=s.id
        WHERE cm.student_id=?
        ORDER BY a.due_date ASC
        LIMIT 10
    ");
    $stmt->execute([$uid, $uid]);
    $assignments = $stmt->fetchAll();
}

// Show the user's name and a Create Class or Join Class link for their role.
page_top('Dashboard');
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(ucfirst($role)) ?> Dashboard</p>
        <h1>Hello, <?= e($_SESSION['user']['name']) ?></h1>
        <p class="muted">Here is what is happening in your classes.</p>
    </div>
    <div>
        <?php if ($role === 'teacher'): ?>
            <a class="btn btn-primary" href="create_class.php">+ Create Class</a>
        <?php else: ?>
            <a class="btn btn-primary" href="join_class.php">Join Class</a>
        <?php endif; ?>
    </div>
</div>

<?php /* Render links to each class and show the role-specific class details. */ ?>
<section>
    <div class="section-title"><h2>My Classes</h2></div>
    <div class="card-grid">
        <?php if (!$classes): ?>
            <div class="empty-card">
                <h3>No classes yet</h3>
                <p><?= $role === 'teacher' ? 'Create your first class.' : 'Join a class using your teacher’s class code.' ?></p>
            </div>
        <?php endif; ?>
        <?php foreach ($classes as $c): ?>
            <a class="class-card" href="class.php?id=<?= (int)$c['id'] ?>">
                <div class="class-card-top">
                    <span class="course-code"><?= e($c['subject'] ?: 'COURSE') ?></span>
                    <h3><?= e($c['name']) ?></h3>
                    <p><?= e($c['section'] ?: 'No section') ?></p>
                </div>
                <div class="class-card-body">
                    <?php if ($role === 'teacher'): ?>
                        <span><?= (int)$c['student_count'] ?> students</span>
                        <span><?= (int)$c['assignment_count'] ?> assignments</span>
                    <?php else: ?>
                        <span>Teacher: <?= e($c['teacher_name']) ?></span>
                        <span><?= (int)$c['upcoming_count'] ?> upcoming</span>
                    <?php endif; ?>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php /* Link the teacher's ungraded submissions to grade_submission.php. */ ?>
<?php if ($role === 'teacher'): ?>
<section class="panel">
    <div class="section-title"><h2>Needs Grading</h2></div>
    <?php if (!$needsGrading): ?>
        <p class="muted">Nothing needs grading right now.</p>
    <?php else: ?>
        <div class="list">
            <?php foreach ($needsGrading as $x): ?>
                <a class="list-row" href="grade_submission.php?id=<?= (int)$x['submission_id'] ?>">
                    <div>
                        <strong><?= e($x['assignment_title']) ?></strong>
                        <small><?= e($x['student_name']) ?> • <?= e($x['class_name']) ?></small>
                    </div>
                    <span>Grade →</span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php else: ?>
<?php /* Show students their assignment links, due dates, statuses, and scores. */ ?>
<section class="panel">
    <div class="section-title"><h2>Assignments</h2></div>
    <?php if (!$assignments): ?>
        <p class="muted">No assignments yet.</p>
    <?php else: ?>
        <div class="list">
            <?php foreach ($assignments as $a): ?>
                <a class="list-row" href="assignment.php?id=<?= (int)$a['id'] ?>">
                    <div>
                        <strong><?= e($a['title']) ?></strong>
                        <small><?= e($a['class_name']) ?> • Due <?= e(date('M j, Y g:i A', strtotime($a['due_date']))) ?></small>
                    </div>
                    <div>
                        <?= status_badge($a['status']) ?>
                        <?php if ($a['score'] !== null): ?>
                            <span class="score"><?= e($a['score']) ?>/<?= e($a['points']) ?></span>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php page_bottom(); ?>
