<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and is admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get statistics
$stats = [
    'users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'courses' => $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn(),
    'enrollments' => $pdo->query("SELECT COUNT(*) FROM enrollments")->fetchColumn(),
];

// Get recent users
$recent_users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Get recent courses
$recent_courses = $pdo->query("SELECT c.*, u.name as instructor_name 
                              FROM courses c 
                              LEFT JOIN users u ON c.instructor_id = u.id 
                              ORDER BY c.created_at DESC LIMIT 5")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - LMS</title>
    <link rel="stylesheet" href="../../assets/css/admin.css">
</head>
<body>
    <div class="admin-container">
        <nav class="admin-sidebar">
            <div class="admin-brand">
                <h2>Admin Panel</h2>
            </div>
            <ul>
                <li><a href="../../index.php">Back to Site</a></li>
                <li class="active"><a href="dashboard.php">Dashboard</a></li>
                <li><a href="users.php">Manage Users</a></li>
                <li><a href="courses.php">Manage Courses</a></li>
                <li><a href="enrollments.php">Enrollments</a></li>
                <li><a href="settings.php">Settings</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </nav>

        <main class="admin-content">
            <header class="admin-header">
                <h1>Admin Dashboard</h1>
                <div class="admin-user">
                    Welcome, <?php echo $_SESSION['user_name']; ?>
                </div>
            </header>

            <div class="admin-stats">
                <div class="stat-box">
                    <h3>Total Users</h3>
                    <p><?php echo $stats['users']; ?></p>
                </div>
                <div class="stat-box">
                    <h3>Total Courses</h3>
                    <p><?php echo $stats['courses']; ?></p>
                </div>
                <div class="stat-box">
                    <h3>Total Enrollments</h3>
                    <p><?php echo $stats['enrollments']; ?></p>
                </div>
            </div>

            <div class="admin-panels">
                <div class="panel">
                    <h2>Recent Users</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $user): ?>
                            <tr>
                                <td><?php echo $user['name']; ?></td>
                                <td><?php echo $user['email']; ?></td>
                                <td><?php echo ucfirst($user['role']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <a href="users.php" class="view-all">View All Users</a>
                </div>

                <div class="panel">
                    <h2>Recent Courses</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Instructor</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_courses as $course): ?>
                            <tr>
                                <td><?php echo $course['title']; ?></td>
                                <td><?php echo $course['instructor_name']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($course['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <a href="courses.php" class="view-all">View All Courses</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>