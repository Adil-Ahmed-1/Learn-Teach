<?php
// includes/functions.php
require_once 'config.php';

// Get all courses
function getAllCourses() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM courses ORDER BY created_at DESC");
    return $stmt->fetchAll();
}

// Get course by ID
function getCourse($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Get PDFs for a course
function getCoursePDFs($course_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM pdf_materials WHERE course_id = ? ORDER BY uploaded_at DESC");
    $stmt->execute([$course_id]);
    return $stmt->fetchAll();
}

// Get quiz questions for a course
function getQuizQuestions($course_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM quizzes WHERE course_id = ?");
    $stmt->execute([$course_id]);
    return $stmt->fetchAll();
}

// Check if user has completed quiz
function hasCompletedQuiz($user_id, $course_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM quiz_results WHERE user_id = ? AND course_id = ? AND passed = 1");
    $stmt->execute([$user_id, $course_id]);
    return $stmt->rowCount() > 0;
}

// Generate certificate code
function generateCertificateCode() {
    return 'CERT-' . strtoupper(uniqid()) . '-' . date('Ymd');
}

// Save quiz result
function saveQuizResult($user_id, $course_id, $score, $total) {
    global $pdo;
    $percentage = ($score / $total) * 100;
    $passed = $percentage >= 60; // 60% passing score
    $certificate_code = $passed ? generateCertificateCode() : null;
    
    $stmt = $pdo->prepare("INSERT INTO quiz_results (user_id, course_id, score, total_questions, percentage, passed, certificate_code) VALUES (?, ?, ?, ?, ?, ?, ?)");
    return $stmt->execute([$user_id, $course_id, $score, $total, $percentage, $passed, $certificate_code]);
}

// Check if user is enrolled in course
function isEnrolled($user_id, $course_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$user_id, $course_id]);
    return $stmt->rowCount() > 0;
}

// Enroll user in course
function enrollUser($user_id, $course_id) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)");
    return $stmt->execute([$user_id, $course_id]);
}


?>