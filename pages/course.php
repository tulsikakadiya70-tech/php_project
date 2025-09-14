<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

// Ensure user is logged in
require_login();

// Add after require_login()
// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Get course ID from URL
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch course details with instructor information
$stmt = $pdo->prepare("
    SELECT c.*, u.name as instructor_name, u.profile_image as instructor_image, 
           u.expertise as instructor_expertise,
           (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count
    FROM courses c
    JOIN users u ON c.instructor_id = u.id
    WHERE c.id = ?
");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

// Check if course exists
if (!$course) {
    header("Location: courses.php");
    exit();
}

// Check if user is enrolled
$stmt = $pdo->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$_SESSION['user_id'], $course_id]);
$is_enrolled = $stmt->fetch() !== false;

// Get course content (lessons/modules)
// Update the query to fetch sections and lessons
$stmt = $pdo->prepare("
    SELECT 
        s.id as section_id,
        s.title as section_title,
        s.order_number as section_order,
        l.id as lesson_id,
        l.title as lesson_title,
        l.type as lesson_type,
        l.description as lesson_description,
        l.duration as lesson_duration,
        l.file_path,
        l.video_url
    FROM sections s
    LEFT JOIN lessons l ON s.id = l.section_id
    WHERE s.course_id = ?
    ORDER BY s.order_number, l.order_number
");
$stmt->execute([$course_id]);
$content_data = $stmt->fetchAll();

// Organize content by sections
$organized_sections = [];
foreach ($content_data as $row) {
    if (!isset($organized_sections[$row['section_id']])) {
        $organized_sections[$row['section_id']] = [
            'id' => $row['section_id'],
            'title' => $row['section_title'],
            'order' => $row['section_order'],
            'lessons' => []
        ];
    }
    
    if ($row['lesson_id']) {
        $organized_sections[$row['section_id']]['lessons'][] = [
            'id' => $row['lesson_id'],
            'title' => $row['lesson_title'],
            'type' => $row['lesson_type'],
            'description' => $row['lesson_description'],
            'duration' => $row['lesson_duration'],
            'file_path' => $row['file_path'],
            'video_url' => $row['video_url']
        ];
    }
}

$page_title = $course['title'];
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($course['title']); ?> - LMS</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/course.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>

        <main class="content">
            <div class="course-header">
                <div class="course-banner">
                    <img src="<?php echo !empty($course['image_url']) ? '../' . $course['image_url'] : '../assets/images/default-course.jpg'; ?>" 
                         alt="<?php echo htmlspecialchars($course['title']); ?>">
                </div>
                <div class="course-info">
                    <h1><?php echo htmlspecialchars($course['title']); ?></h1>
                    <div class="course-meta">
                        <span><i class="fas fa-users"></i> <?php echo $course['student_count']; ?> students</span>
                        <span><i class="far fa-clock"></i> <?php echo htmlspecialchars($course['duration']); ?></span>
                        <span><i class="fas fa-signal"></i> <?php echo ucfirst(htmlspecialchars($course['level'])); ?></span>
                        <span><i class="fas fa-globe"></i> <?php echo htmlspecialchars($course['language'] ?? 'English'); ?></span>
                    </div>
                </div>
            </div>

            <div class="course-content">
                <div class="course-main">
                    <div class="course-description">
                        <h2>Course Description</h2>
                        <p><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                    </div>

                    <?php if ($is_enrolled): ?>
                        <div class="course-lessons">
                            <h2>Course Content</h2>
                            <div class="lesson-list">
                                <?php if (empty($organized_sections)): ?>
                                    <p class="no-content">No content available for this course yet.</p>
                                <?php else: ?>
                                    <?php foreach ($organized_sections as $section): ?>
                                        <div class="section-container">
                                            <div class="section-header">
                                                <h3>
                                                    <i class="fas fa-folder"></i>
                                                    <?php echo htmlspecialchars($section['title']); ?>
                                                </h3>
                                                <span class="lesson-count">
                                                    <?php echo count($section['lessons']); ?> lessons
                                                </span>
                                            </div>
                                            
                                            <div class="section-lessons">
                                                <?php foreach ($section['lessons'] as $index => $lesson): ?>
                                                    <div class="lesson-item" data-type="<?php echo $lesson['type']; ?>" 
                                                         data-video="<?php echo htmlspecialchars($lesson['video_url']); ?>"
                                                         data-file="<?php echo htmlspecialchars($lesson['file_path']); ?>">
                                                        <div class="lesson-header">
                                                            <div class="lesson-info">
                                                                <i class="fas fa-<?php echo getLessonIcon($lesson['type']); ?>"></i>
                                                                <span class="lesson-number"><?php echo ($index + 1); ?>.</span>
                                                                <h4><?php echo htmlspecialchars($lesson['title']); ?></h4>
                                                            </div>
                                                            <?php if ($lesson['duration']): ?>
                                                                <span class="duration">
                                                                    <i class="far fa-clock"></i>
                                                                    <?php echo htmlspecialchars($lesson['duration']); ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if ($lesson['type'] === 'video' && !empty($lesson['video_url'])): ?>
                                                            <div class="video-container">
                                                                <iframe src="<?php echo htmlspecialchars($lesson['video_url']); ?>" 
                                                                        frameborder="0" allowfullscreen></iframe>
                                                            </div>
                                                        <?php elseif ($lesson['type'] === 'pdf' && !empty($lesson['file_path'])): ?>
                                                            <div class="pdf-container">
                                                                <embed src="../<?php echo htmlspecialchars($lesson['file_path']); ?>" 
                                                                       type="application/pdf" width="100%" height="600px">
                                                            </div>
                                                        <?php elseif (!empty($lesson['description'])): ?>
                                                            <div class="lesson-description">
                                                                <?php echo htmlspecialchars($lesson['description']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="course-sidebar">
                    <div class="instructor-card">
                        <h2>Instructor</h2>
                        <div class="instructor-info">
                            <img src="<?php echo !empty($course['instructor_image']) ? '../' . $course['instructor_image'] : '../assets/images/default-avatar.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($course['instructor_name']); ?>">
                            <h3><?php echo htmlspecialchars($course['instructor_name']); ?></h3>
                            <p><?php echo htmlspecialchars($course['instructor_expertise']); ?></p>
                        </div>
                    </div>

                    <?php if (!$is_enrolled): ?>
                        <div class="enrollment-card">
                            <form action="enroll.php" method="POST">
                                <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                                <button type="submit" class="btn enroll-btn">
                                    <i class="fas fa-graduation-cap"></i> Enroll Now
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <?php if ($user['role'] === 'student'): ?>
                            <div class="completion-card">
                                <?php
                                $stmt = $pdo->prepare("
                                    SELECT * FROM course_completions 
                                    WHERE user_id = ? AND course_id = ?
                                ");
                                $stmt->execute([$_SESSION['user_id'], $course_id]);
                                $completion = $stmt->fetch();
                                
                                if ($completion): ?>
                                    <div class="completion-status completed">
                                        <i class="fas fa-check-circle"></i>
                                        <span>Completed on <?php echo date('M d, Y', strtotime($completion['completion_date'])); ?></span>
                                    </div>
                                <?php else: ?>
                                    <button id="completeBtn" class="btn complete-btn" data-course="<?php echo $course_id; ?>">
                                        <i class="fas fa-flag-checkered"></i> Mark as Completed
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>


    <script src="../assets/js/course.js"></script>
</body>
</html>

<?php
// Add this helper function after the requires
function getLessonIcon($type) {
    switch ($type) {
        case 'video':
            return 'video';
        case 'pdf':
            return 'file-pdf';
        case 'text':
            return 'file-alt';
        case 'quiz':
            return 'question-circle';
        default:
            return 'file';    }
        }
        ?>