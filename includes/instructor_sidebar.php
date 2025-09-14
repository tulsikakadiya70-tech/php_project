<nav class="instructor-sidebar">
    <div class="instructor-brand">
        <h2>Instructor Panel</h2>
        <div class="user-info">
            <img src="<?php 
                if (!empty($user['profile_image'])) {
                    echo '../../' . $user['profile_image'];
                } else {
                    echo '../../assets/images/default-avatar.jpg';
                }
            ?>" alt="User Avatar">
            <h3><?php echo $_SESSION['user_name']; ?></h3>
        </div>
    </div>
    <ul>
        <li><a href="../../index.php">Back to Site</a></li>
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="profile.php">My Profile</a></li>
        <li><a href="manage_courses.php">My Courses</a></li>
        <li><a href="students.php">My Students</a></li>
        <li><a href="../logout.php">Logout</a></li>
    </ul>
</nav>