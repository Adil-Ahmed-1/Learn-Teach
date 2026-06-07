<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLogin();

// First install: composer require dompdf/dompdf
require_once 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$course_id = $_GET['course_id'] ?? 0;
$course = getCourse($course_id);

if (!$course) {
    die("Course not found.");
}

// Get quiz result
$stmt = $pdo->prepare("SELECT * FROM quiz_results WHERE user_id = ? AND course_id = ? AND passed = 1");
$stmt->execute([$_SESSION['user_id'], $course_id]);
$result = $stmt->fetch();

if (!$result) {
    die("You haven't completed this course yet.");
}

// Generate certificate HTML
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Certificate of Completion</title>
    <style>
        @page {
            size: landscape;
            margin: 2cm;
        }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            background: white;
        }
        .certificate {
            border: 15px solid #4CAF50;
            padding: 30px;
            text-align: center;
            background: white;
        }
        h1 {
            color: #4CAF50;
            font-size: 48px;
            margin-top: 40px;
        }
        .student-name {
            font-size: 36px;
            font-weight: bold;
            margin: 30px 0;
            color: #333;
        }
        .course-name {
            font-size: 28px;
            color: #667eea;
            margin: 20px 0;
        }
        .date {
            margin: 30px 0;
            font-size: 18px;
        }
        .certificate-code {
            margin-top: 40px;
            font-size: 14px;
            color: #666;
        }
        .signature {
            margin-top: 50px;
            border-top: 1px solid #ddd;
            padding-top: 20px;
            width: 300px;
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>
<body>
    <div class="certificate">
        <h1>🎓 Certificate of Completion</h1>
        <p>This certificate is proudly presented to</p>
        <div class="student-name">' . htmlspecialchars($_SESSION['user_name']) . '</div>
        <p>for successfully completing the course</p>
        <div class="course-name">' . htmlspecialchars($course['title']) . '</div>
        <div class="date">
            Completion Date: ' . date('F d, Y', strtotime($result['completed_at'])) . '<br>
            Score: ' . $result['score'] . '/' . $result['total_questions'] . ' (' . $result['percentage'] . '%)
        </div>
        <div class="signature">
            LearnHub Education Platform
        </div>
        <div class="certificate-code">
            Certificate Code: ' . $result['certificate_code'] . '
        </div>
    </div>
</body>
</html>';

$options = new Options();
$options->set('defaultFont', 'DejaVu Sans');
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

// Save certificate
$certificatePath = 'assets/uploads/certificates/cert_' . $result['certificate_code'] . '.pdf';
file_put_contents($certificatePath, $dompdf->output());

// Stream to browser
$dompdf->stream("certificate_" . $course['title'] . ".pdf", array("Attachment" => false));
?>