<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

// Ensure user is instructor
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'instructor') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $course_id = $_POST['course_id'];
        $title = $_POST['title'];
        $order = $_POST['order'] ?? null;

        // Verify instructor owns the course
        $stmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND instructor_id = ?");
        $stmt->execute([$course_id, $_SESSION['user_id']]);
        if (!$stmt->fetch()) {
            throw new Exception('Unauthorized access to this course');
        }

        // If no order specified, put at the end
        if (!$order) {
            $stmt = $pdo->prepare("SELECT MAX(order_number) as max_order FROM sections WHERE course_id = ?");
            $stmt->execute([$course_id]);
            $result = $stmt->fetch();
            $order = ($result['max_order'] ?? 0) + 1;
        }

        $stmt = $pdo->prepare("INSERT INTO sections (course_id, title, order_number) VALUES (?, ?, ?)");
        $stmt->execute([$course_id, $title, $order]);

        echo json_encode([
            'success' => true,
            'message' => 'Section added successfully',
            'section_id' => $pdo->lastInsertId()
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
?>