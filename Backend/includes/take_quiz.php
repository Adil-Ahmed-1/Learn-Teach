<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLogin();

$course_id = $_GET['course_id'] ?? 0;
$course = getCourse($course_id);

if (!$course) {
    die("Course not found.");
}

// Check if user already passed
if (hasCompletedQuiz($_SESSION['user_id'], $course_id)) {
    header("Location: certificate.php?course_id=$course_id");
    exit();
}

$questions = getQuizQuestions($course_id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $score = 0;
    $total = count($questions);
    
    foreach ($questions as $index => $question) {
        $user_answer = $_POST['q' . $question['id']] ?? '';
        if ($user_answer === $question['correct_answer']) {
            $score++;
        }
    }
    
    saveQuizResult($_SESSION['user_id'], $course_id, $score, $total);
    header("Location: quiz-result.php?course_id=$course_id");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz: <?= htmlspecialchars($course['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3>Quiz: <?= htmlspecialchars($course['title']) ?></h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <?php foreach($questions as $index => $q): ?>
                                <div class="mb-4 p-3 border rounded">
                                    <h5><?= ($index+1) ?>. <?= htmlspecialchars($q['question']) ?></h5>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="q<?= $q['id'] ?>" value="A" required>
                                        <label class="form-check-label">A. <?= htmlspecialchars($q['option_a']) ?></label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="q<?= $q['id'] ?>" value="B">
                                        <label class="form-check-label">B. <?= htmlspecialchars($q['option_b']) ?></label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="q<?= $q['id'] ?>" value="C">
                                        <label class="form-check-label">C. <?= htmlspecialchars($q['option_c']) ?></label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="q<?= $q['id'] ?>" value="D">
                                        <label class="form-check-label">D. <?= htmlspecialchars($q['option_d']) ?></label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <button type="submit" class="btn btn-success btn-lg">Submit Quiz</button>
                            <a href="course-details.php?id=<?= $course_id ?>" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>