<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireAdmin();

 $courses = $pdo->query("SELECT * FROM courses ORDER BY title ASC")->fetchAll();

// ========== SINGLE QUIZ SUBMIT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['single_submit'])) {
    $course_id = $_POST['course_id'] ?? '';
    $question = trim($_POST['question'] ?? '');
    $option_a = trim($_POST['option_a'] ?? '');
    $option_b = trim($_POST['option_b'] ?? '');
    $option_c = trim($_POST['option_c'] ?? '');
    $option_d = trim($_POST['option_d'] ?? '');
    $correct_answer = $_POST['correct_answer'] ?? '';
    
    if (empty($course_id) || empty($question) || empty($option_a) || empty($option_b) || 
        empty($option_c) || empty($option_d) || empty($correct_answer)) {
        $error = "Please fill in all fields.";
    } elseif (!in_array($correct_answer, ['A','B','C','D'])) {
        $error = "Correct answer must be A, B, C, or D.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO quizzes (course_id, question, option_a, option_b, option_c, option_d, correct_answer) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$course_id, $question, $option_a, $option_b, $option_c, $option_d, $correct_answer])) {
            $success = "Question added successfully!";
        } else {
            $error = "Failed to add question.";
        }
    }
}

// ========== CSV IMPORT ==========
 $csvResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csv_submit'])) {
    $csv_course_id = $_POST['csv_course_id'] ?? '';
    
    if (empty($csv_course_id)) {
        $csvError = "Please select a course first.";
    } elseif (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== 0) {
        $csvError = "Please select a CSV file to upload.";
    } else {
        $file = $_FILES['csv_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if ($ext !== 'csv') {
            $csvError = "Only CSV files are allowed.";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $csvError = "File size must be under 5MB.";
        } else {
            $handle = fopen($file['tmp_name'], 'r');
            if ($handle === false) {
                $csvError = "Failed to read the CSV file.";
            } else {
                $rowNum = 0;
                $inserted = 0;
                $skipped = 0;
                $errors = [];
                
                $stmt = $pdo->prepare("INSERT INTO quizzes (course_id, question, option_a, option_b, option_c, option_d, correct_answer) VALUES (?, ?, ?, ?, ?, ?, ?)");
                
                while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                    $rowNum++;
                    
                    // Skip header row (first row)
                    if ($rowNum === 1) {
                        $firstCell = strtolower(trim($data[0] ?? ''));
                        if (in_array($firstCell, ['question', 'questions', 'q', '#', 'id', 'sr', 's.no', 's.no.'])) {
                            continue; // this is a header, skip
                        }
                    }
                    
                    // Need at least 6 columns: question, opt_a, opt_b, opt_c, opt_d, correct_answer
                    if (count($data) < 6) {
                        $skipped++;
                        $errors[] = "Row $rowNum: Not enough columns (need 6, got " . count($data) . ")";
                        continue;
                    }
                    
                    $q = trim($data[0] ?? '');
                    $a = trim($data[1] ?? '');
                    $b = trim($data[2] ?? '');
                    $c = trim($data[3] ?? '');
                    $d = trim($data[4] ?? '');
                    $ans = strtoupper(trim($data[5] ?? ''));
                    
                    // Validate
                    if (empty($q) || empty($a) || empty($b) || empty($c) || empty($d) || empty($ans)) {
                        $skipped++;
                        $errors[] = "Row $rowNum: Empty fields found";
                        continue;
                    }
                    
                    if (!in_array($ans, ['A', 'B', 'C', 'D'])) {
                        $skipped++;
                        $errors[] = "Row $rowNum: Invalid answer '$ans' (must be A, B, C, or D)";
                        continue;
                    }
                    
                    if ($stmt->execute([$csv_course_id, $q, $a, $b, $c, $d, $ans])) {
                        $inserted++;
                    } else {
                        $skipped++;
                        $errors[] = "Row $rowNum: Database insert failed";
                    }
                }
                
                fclose($handle);
                
                $csvResult = [
                    'total' => $rowNum - ($rowNum > 0 && in_array(strtolower(trim(file($file['tmp_name'])[0])), ['question', 'questions', 'q', '#', 'id']) ? 1 : 0),
                    'inserted' => $inserted,
                    'skipped' => $skipped,
                    'errors' => $errors
                ];
            }
        }
    }
}

 $totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
 $totalCourses = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
 $recentQuizzes = $pdo->query("
    SELECT q.*, c.title as course_title 
    FROM quizzes q 
    JOIN courses c ON q.course_id = c.id 
    ORDER BY q.id DESC LIMIT 5
")->fetchAll();
 $quizCount = $pdo->query("SELECT COUNT(*) FROM quizzes")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Quiz - Web-Teach Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg: #f4f5fa;
            --bg-card: #ffffff;
            --sidebar-bg: #1e1e2d;
            --sidebar-active: rgba(99,102,241,0.15);
            --accent: #6366f1;
            --accent-hover: #5558e6;
            --accent-light: #eef2ff;
            --text-dark: #1a1a2e;
            --text-body: #555770;
            --text-muted: #9a9ab0;
            --border: #e8e8f0;
            --success: #10b981;
            --success-bg: #ecfdf5;
            --success-border: #a7f3d0;
            --error: #ef4444;
            --error-bg: #fef2f2;
            --error-border: #fecaca;
            --quiz-color: #8b5cf6;
            --quiz-bg: #f5f3ff;
            --csv-color: #06b6d4;
            --csv-bg: #ecfeff;
            --csv-border: #a5f3fc;
            --opt-a: #6366f1;
            --opt-b: #06b6d4;
            --opt-c: #f59e0b;
            --opt-d: #ec4899;
            --opt-a-bg: #eef2ff;
            --opt-b-bg: #ecfeff;
            --opt-c-bg: #fffbeb;
            --opt-d-bg: #fdf2f8;
            --shadow: 0 1px 3px rgba(0,0,0,0.04), 0 4px 12px rgba(0,0,0,0.03);
            --shadow-hover: 0 4px 12px rgba(0,0,0,0.08), 0 8px 24px rgba(0,0,0,0.06);
            --radius: 14px;
            --radius-sm: 10px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text-dark);
            min-height: 100vh;
            overflow-x: hidden;
        }

        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #ccc; border-radius: 10px; }

        /* ========== SIDEBAR ========== */
        .sidebar {
            width: 260px; min-height: 100vh;
            background: var(--sidebar-bg);
            position: fixed; left: 0; top: 0; z-index: 100;
            display: flex; flex-direction: column;
            transition: transform 0.3s ease;
        }
        .sidebar-brand { padding: 26px 22px 22px; display: flex; align-items: center; gap: 12px; }
        .brand-icon {
            width: 40px; height: 40px; border-radius: 12px;
            background: linear-gradient(135deg, var(--accent), #818cf8);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 800; font-size: 17px;
            box-shadow: 0 4px 12px rgba(99,102,241,0.4);
        }
        .brand-name { color: #fff; font-size: 17px; font-weight: 700; }
        .brand-sub { color: #6b6b8d; font-size: 11px; font-weight: 500; }
        .sidebar-nav { flex: 1; padding: 12px 14px; overflow-y: auto; }
        .nav-label { font-size: 10px; font-weight: 700; color: #4a4a6a; text-transform: uppercase; letter-spacing: 1.5px; padding: 18px 12px 8px; }
        .nav-link {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 14px; border-radius: var(--radius-sm);
            color: #8b8baa; text-decoration: none;
            font-size: 13.5px; font-weight: 500;
            transition: all 0.2s ease; margin-bottom: 2px;
        }
        .nav-link:hover { color: #c8c8e0; background: rgba(255,255,255,0.04); }
        .nav-link.active { color: #fff; background: var(--sidebar-active); }
        .nav-link.active i { color: var(--accent); }
        .nav-link i { width: 20px; text-align: center; font-size: 15px; }
        .nav-badge { margin-left: auto; background: var(--accent); color: #fff; font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 6px; }
        .sidebar-bottom { padding: 16px 14px; border-top: 1px solid rgba(255,255,255,0.06); }
        .sidebar-user-card { display: flex; align-items: center; gap: 11px; padding: 10px 12px; border-radius: var(--radius-sm); background: rgba(255,255,255,0.04); }
        .sidebar-avatar { width: 36px; height: 36px; border-radius: 10px; background: linear-gradient(135deg, #06b6d4, var(--accent)); display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 700; font-size: 14px; }
        .sidebar-user-name { color: #e0e0f0; font-size: 13px; font-weight: 600; }
        .sidebar-user-role { color: #6b6b8d; font-size: 11px; }
        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); z-index: 99; }
        .sidebar-overlay.open { display: block; }

        /* ========== MAIN ========== */
        .main { margin-left: 260px; padding: 28px 32px 60px; max-width: 920px; }

        /* ========== TOPBAR ========== */
        .page-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 32px; }
        .page-top-left { display: flex; align-items: center; gap: 14px; }
        .mobile-toggle { display: none; width: 40px; height: 40px; border-radius: var(--radius-sm); border: 1px solid var(--border); background: var(--bg-card); color: var(--text-body); align-items: center; justify-content: center; cursor: pointer; font-size: 18px; }
        .page-title h1 { font-size: 24px; font-weight: 800; letter-spacing: -0.5px; }
        .page-title p { font-size: 13px; color: var(--text-muted); margin-top: 3px; }
        .breadcrumb { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--text-muted); }
        .breadcrumb a { color: var(--accent); text-decoration: none; font-weight: 600; transition: opacity 0.2s; }
        .breadcrumb a:hover { opacity: 0.7; }
        .breadcrumb i { font-size: 8px; }
        .stat-pills { display: flex; gap: 10px; }
        .stat-pill { display: flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 20px; background: var(--bg-card); border: 1px solid var(--border); font-size: 12px; font-weight: 600; color: var(--text-body); }
        .stat-pill i { font-size: 12px; }
        .stat-pill .val { color: var(--text-dark); font-family: 'JetBrains Mono', monospace; }

        /* ========== TAB SWITCHER ========== */
        .tab-switcher {
            display: flex; gap: 4px; padding: 4px;
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-sm); margin-bottom: 24px;
            box-shadow: var(--shadow);
        }
        .tab-btn {
            flex: 1; padding: 12px 20px; border: none; border-radius: 8px;
            font-family: inherit; font-size: 13.5px; font-weight: 600;
            cursor: pointer; transition: all 0.25s ease;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            background: transparent; color: var(--text-muted);
        }
        .tab-btn:hover { color: var(--text-body); background: var(--bg); }
        .tab-btn.active { background: var(--accent); color: #fff; box-shadow: 0 2px 8px rgba(99,102,241,0.3); }
        .tab-btn i { font-size: 14px; }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        /* ========== FORM CARD ========== */
        .form-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; margin-bottom: 24px; }
        .form-card-header { padding: 22px 28px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 12px; }
        .form-card-header-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 16px; }
        .form-card-header-icon--quiz { background: var(--quiz-bg); color: var(--quiz-color); }
        .form-card-header-icon--csv { background: var(--csv-bg); color: var(--csv-color); }
        .form-card-header h2 { font-size: 15px; font-weight: 700; }
        .form-card-header p { font-size: 12px; color: var(--text-muted); margin-top: 1px; }
        .form-card-body { padding: 32px 28px 36px; }

        /* ========== ALERTS ========== */
        .alert { display: flex; align-items: center; gap: 12px; padding: 14px 18px; border-radius: var(--radius-sm); margin-bottom: 24px; font-size: 13.5px; font-weight: 500; animation: alertSlide 0.4s ease-out; }
        .alert--success { background: var(--success-bg); border: 1px solid var(--success-border); color: #065f46; }
        .alert--error { background: var(--error-bg); border: 1px solid var(--error-border); color: #991b1b; }
        .alert i { font-size: 18px; flex-shrink: 0; }
        .alert__close { margin-left: auto; background: none; border: none; color: inherit; opacity: 0.4; cursor: pointer; font-size: 13px; padding: 4px; transition: opacity 0.2s; }
        .alert__close:hover { opacity: 1; }
        .alert__link { color: inherit; font-weight: 700; text-decoration: underline; margin-left: 6px; }

        /* ========== CSV RESULT CARD ========== */
        .csv-result { margin-bottom: 24px; }
        .csv-result-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 16px; }
        .csv-stat { text-align: center; padding: 16px; border-radius: var(--radius-sm); }
        .csv-stat--ok { background: var(--success-bg); border: 1px solid var(--success-border); }
        .csv-stat--skip { background: #fffbeb; border: 1px solid #fde68a; }
        .csv-stat--total { background: var(--accent-light); border: 1px solid #c7d2fe; }
        .csv-stat-val { font-size: 28px; font-weight: 800; }
        .csv-stat--ok .csv-stat-val { color: var(--success); }
        .csv-stat--skip .csv-stat-val { color: #f59e0b; }
        .csv-stat--total .csv-stat-val { color: var(--accent); }
        .csv-stat-lbl { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 4px; }
        .csv-stat--ok .csv-stat-lbl { color: #065f46; }
        .csv-stat--skip .csv-stat-lbl { color: #92400e; }
        .csv-stat--total .csv-stat-lbl { color: #3730a3; }

        .csv-errors { background: var(--error-bg); border: 1px solid var(--error-border); border-radius: var(--radius-sm); overflow: hidden; }
        .csv-errors-header { padding: 12px 18px; font-size: 12px; font-weight: 700; color: #991b1b; border-bottom: 1px solid var(--error-border); display: flex; align-items: center; gap: 8px; }
        .csv-errors-list { max-height: 200px; overflow-y: auto; padding: 8px 0; }
        .csv-errors-list div { padding: 6px 18px; font-size: 12px; color: #b91c1c; font-family: 'JetBrains Mono', monospace; }

        /* ========== FORM ========== */
        .form-group { margin-bottom: 24px; }
        .form-label { display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: var(--text-dark); margin-bottom: 8px; }
        .form-label .req { color: var(--error); font-size: 14px; margin-left: 2px; }
        .form-label i { font-size: 12px; color: var(--text-muted); }
        .form-input, .form-textarea, .form-select {
            width: 100%; background: var(--bg); border: 1.5px solid var(--border);
            border-radius: var(--radius-sm); padding: 13px 16px;
            font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 400;
            color: var(--text-dark); transition: all 0.25s ease; outline: none;
            appearance: none; -webkit-appearance: none;
        }
        .form-input::placeholder, .form-textarea::placeholder { color: var(--text-muted); }
        .form-input:hover, .form-textarea:hover, .form-select:hover { border-color: #d0d0e0; }
        .form-input:focus, .form-textarea:focus, .form-select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(99,102,241,0.1); background: #fff; }
        .form-textarea { resize: vertical; min-height: 90px; line-height: 1.7; }
        .select-wrapper { position: relative; }
        .select-wrapper::after { content: '\f107'; font-family: 'Font Awesome 6 Free'; font-weight: 900; position: absolute; right: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 13px; pointer-events: none; }
        .form-select { padding-right: 42px; cursor: pointer; }
        .form-select option { background: #fff; color: var(--text-dark); }
        .form-hint { font-size: 11.5px; color: var(--text-muted); margin-top: 6px; display: flex; align-items: center; gap: 4px; }
        .form-hint i { font-size: 10px; }

        /* ========== OPTIONS GRID ========== */
        .options-section-label { font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
        .options-section-label i { color: var(--quiz-color); font-size: 14px; }
        .options-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 28px; }
        .option-card { position: relative; border: 2px solid var(--border); border-radius: var(--radius-sm); padding: 16px 18px; transition: all 0.25s ease; cursor: default; }
        .option-card-header { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
        .option-letter { width: 30px; height: 30px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800; color: #fff; flex-shrink: 0; }
        .option-card:nth-child(1) .option-letter { background: var(--opt-a); }
        .option-card:nth-child(2) .option-letter { background: var(--opt-b); }
        .option-card:nth-child(3) .option-letter { background: var(--opt-c); }
        .option-card:nth-child(4) .option-letter { background: var(--opt-d); }
        .option-card-label { font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }
        .option-card input { width: 100%; border: none; outline: none; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 500; color: var(--text-dark); background: transparent; padding: 0; }
        .option-card input::placeholder { color: var(--text-muted); }
        .option-card:nth-child(1) { background: var(--opt-a-bg); border-color: rgba(99,102,241,0.15); }
        .option-card:nth-child(2) { background: var(--opt-b-bg); border-color: rgba(6,182,212,0.15); }
        .option-card:nth-child(3) { background: var(--opt-c-bg); border-color: rgba(245,158,11,0.15); }
        .option-card:nth-child(4) { background: var(--opt-d-bg); border-color: rgba(236,72,153,0.15); }
        .option-card:nth-child(1):focus-within { border-color: var(--opt-a); box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }
        .option-card:nth-child(2):focus-within { border-color: var(--opt-b); box-shadow: 0 0 0 3px rgba(6,182,212,0.1); }
        .option-card:nth-child(3):focus-within { border-color: var(--opt-c); box-shadow: 0 0 0 3px rgba(245,158,11,0.1); }
        .option-card:nth-child(4):focus-within { border-color: var(--opt-d); box-shadow: 0 0 0 3px rgba(236,72,153,0.1); }

        /* ========== CORRECT ANSWER ========== */
        .correct-section { margin-bottom: 28px; }
        .correct-options { display: flex; gap: 12px; flex-wrap: wrap; }
        .correct-opt { display: flex; align-items: center; gap: 10px; padding: 12px 20px; border: 2px solid var(--border); border-radius: var(--radius-sm); cursor: pointer; transition: all 0.25s ease; background: var(--bg); user-select: none; }
        .correct-opt:hover { border-color: #d0d0e0; background: #fafafe; }
        .correct-opt input { display: none; }
        .correct-opt-dot { width: 20px; height: 20px; border-radius: 50%; border: 2px solid var(--border); display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; flex-shrink: 0; }
        .correct-opt-dot::after { content: ''; width: 10px; height: 10px; border-radius: 50%; background: transparent; transition: all 0.25s ease; }
        .correct-opt-label { font-size: 13px; font-weight: 600; color: var(--text-body); transition: color 0.25s; }
        .correct-opt:nth-child(1).selected { border-color: var(--opt-a); background: var(--opt-a-bg); }
        .correct-opt:nth-child(1).selected .correct-opt-dot { border-color: var(--opt-a); }
        .correct-opt:nth-child(1).selected .correct-opt-dot::after { background: var(--opt-a); }
        .correct-opt:nth-child(1).selected .correct-opt-label { color: var(--opt-a); }
        .correct-opt:nth-child(2).selected { border-color: var(--opt-b); background: var(--opt-b-bg); }
        .correct-opt:nth-child(2).selected .correct-opt-dot { border-color: var(--opt-b); }
        .correct-opt:nth-child(2).selected .correct-opt-dot::after { background: var(--opt-b); }
        .correct-opt:nth-child(2).selected .correct-opt-label { color: var(--opt-b); }
        .correct-opt:nth-child(3).selected { border-color: var(--opt-c); background: var(--opt-c-bg); }
        .correct-opt:nth-child(3).selected .correct-opt-dot { border-color: var(--opt-c); }
        .correct-opt:nth-child(3).selected .correct-opt-dot::after { background: var(--opt-c); }
        .correct-opt:nth-child(3).selected .correct-opt-label { color: var(--opt-c); }
        .correct-opt:nth-child(4).selected { border-color: var(--opt-d); background: var(--opt-d-bg); }
        .correct-opt:nth-child(4).selected .correct-opt-dot { border-color: var(--opt-d); }
        .correct-opt:nth-child(4).selected .correct-opt-dot::after { background: var(--opt-d); }
        .correct-opt:nth-child(4).selected .correct-opt-label { color: var(--opt-d); }

        /* ========== CSV UPLOAD ZONE ========== */
        .csv-upload-zone {
            border: 2px dashed var(--border); border-radius: var(--radius-sm);
            padding: 40px 20px; text-align: center; cursor: pointer;
            transition: all 0.3s ease; background: var(--bg); margin-bottom: 20px;
        }
        .csv-upload-zone:hover { border-color: var(--csv-color); background: var(--csv-bg); }
        .csv-upload-zone.dragover { border-color: var(--csv-color); background: rgba(6,182,212,0.06); transform: scale(1.003); }
        .csv-upload-zone.has-file { border-color: var(--success); border-style: solid; background: var(--success-bg); }
        .csv-upload-zone input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
        .csv-upload-zone { position: relative; overflow: hidden; }
        .csv-upload-icon { width: 56px; height: 56px; border-radius: 14px; display: inline-flex; align-items: center; justify-content: center; background: var(--csv-bg); color: var(--csv-color); font-size: 22px; margin-bottom: 14px; transition: all 0.3s ease; }
        .csv-upload-zone:hover .csv-upload-icon { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(6,182,212,0.2); }
        .csv-upload-zone.has-file .csv-upload-icon { background: #d1fae5; color: var(--success); }
        .csv-upload-text { font-size: 14px; color: var(--text-body); font-weight: 500; line-height: 1.6; }
        .csv-upload-text strong { color: var(--csv-color); font-weight: 600; }
        .csv-upload-hint { font-size: 12px; color: var(--text-muted); margin-top: 6px; }
        .csv-file-info { display: none; margin-top: 14px; background: rgba(255,255,255,0.8); border: 1px solid var(--border); border-radius: 10px; padding: 14px 18px; text-align: left; }
        .csv-upload-zone.has-file .csv-file-info { display: flex; align-items: center; gap: 14px; }
        .csv-upload-zone.has-file .csv-text-default { display: none; }
        .csv-upload-zone.has-file .csv-text-selected { display: block; }
        .csv-text-selected { display: none; }
        .csv-file-icon { width: 42px; height: 42px; border-radius: 10px; background: var(--csv-bg); color: var(--csv-color); display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
        .csv-upload-zone.has-file .csv-file-icon { background: #d1fae5; color: var(--success); }
        .csv-file-name { font-size: 13px; font-weight: 600; color: var(--text-dark); }
        .csv-file-size { font-size: 11px; color: var(--text-muted); margin-top: 2px; font-family: 'JetBrains Mono', monospace; }

        /* CSV Format Preview */
        .csv-format-box {
            background: var(--bg); border: 1px solid var(--border); border-radius: var(--radius-sm);
            padding: 18px 20px; margin-bottom: 24px;
        }
        .csv-format-box h4 { font-size: 12px; font-weight: 700; color: var(--text-dark); margin-bottom: 12px; display: flex; align-items: center; gap: 6px; }
        .csv-format-box h4 i { color: var(--csv-color); }
        .csv-format-table { width: 100%; border-collapse: collapse; font-size: 11.5px; font-family: 'JetBrains Mono', monospace; }
        .csv-format-table th { padding: 6px 10px; background: var(--accent-light); color: var(--accent); font-weight: 700; text-align: left; border: 1px solid var(--border); }
        .csv-format-table td { padding: 6px 10px; border: 1px solid var(--border); color: var(--text-body); }
        .csv-format-table tr:last-child td { background: #fafafe; }

        /* ========== DIVIDER & BUTTONS ========== */
        .form-divider { height: 1px; background: var(--border); margin: 28px 0; }
        .form-actions { display: flex; align-items: center; gap: 12px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; padding: 13px 28px; border-radius: var(--radius-sm); border: none; cursor: pointer; transition: all 0.25s ease; text-decoration: none; position: relative; overflow: hidden; }
        .btn i { font-size: 13px; }
        .btn--primary { background: var(--accent); color: #fff; box-shadow: 0 2px 8px rgba(99,102,241,0.3); }
        .btn--primary:hover { background: var(--accent-hover); box-shadow: 0 4px 16px rgba(99,102,241,0.35); transform: translateY(-1px); }
        .btn--primary:active { transform: translateY(0); }
        .btn--csv { background: var(--csv-color); color: #fff; box-shadow: 0 2px 8px rgba(6,182,212,0.3); }
        .btn--csv:hover { background: #0891b2; box-shadow: 0 4px 16px rgba(6,182,212,0.35); transform: translateY(-1px); }
        .btn--csv:active { transform: translateY(0); }
        .btn--ghost { background: var(--bg-card); color: var(--text-body); border: 1.5px solid var(--border); }
        .btn--ghost:hover { color: var(--text-dark); border-color: #d0d0e0; background: #fafafe; }
        .btn--loading .btn__text { visibility: hidden; }
        .btn--loading .btn__spinner { display: block; }
        .btn__spinner { display: none; position: absolute; width: 20px; height: 20px; border: 2.5px solid rgba(255,255,255,0.3); border-top-color: #fff; border-radius: 50%; animation: spin 0.6s linear infinite; }

        /* ========== TABLE ========== */
        .table-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; }
        .table-card-header { padding: 18px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 10px; font-size: 15px; font-weight: 700; }
        .table-card-header i { color: var(--text-muted); font-size: 14px; }
        .quiz-table { width: 100%; border-collapse: collapse; }
        .quiz-table thead th { padding: 12px 24px; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; text-align: left; background: rgba(0,0,0,0.015); border-bottom: 1px solid var(--border); }
        .quiz-table tbody td { padding: 14px 24px; font-size: 13px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        .quiz-table tbody tr { transition: background 0.15s; }
        .quiz-table tbody tr:hover { background: #fafafe; }
        .quiz-table tbody tr:last-child td { border-bottom: none; }
        .question-text { font-weight: 600; color: var(--text-dark); max-width: 350px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; }
        .correct-badge { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 7px; font-size: 12px; font-weight: 800; color: #fff; }
        .correct-badge.badge-a { background: var(--opt-a); }
        .correct-badge.badge-b { background: var(--opt-b); }
        .correct-badge.badge-c { background: var(--opt-c); }
        .correct-badge.badge-d { background: var(--opt-d); }
        .course-tag { display: inline-block; font-size: 11px; font-weight: 600; padding: 3px 10px; border-radius: 6px; background: var(--accent-light); color: var(--accent); }
        .btn-danger-sm { background: transparent; color: #ef4444; border: 1px solid rgba(239,68,68,0.2); padding: 6px 10px; border-radius: 7px; font-size: 12px; cursor: pointer; transition: all 0.2s; font-family: inherit; }
        .btn-danger-sm:hover { background: #fef2f2; border-color: rgba(239,68,68,0.4); }
        .empty-table { padding: 50px 24px; text-align: center; color: var(--text-muted); font-size: 13px; }
        .empty-table i { font-size: 32px; margin-bottom: 12px; display: block; opacity: 0.25; }

        /* ========== ANIMATIONS ========== */
        @keyframes alertSlide { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        .anim { animation: fadeUp 0.45s ease-out forwards; opacity: 0; }
        .d1 { animation-delay: 0.03s; } .d2 { animation-delay: 0.08s; } .d3 { animation-delay: 0.13s; }
        .d4 { animation-delay: 0.18s; } .d5 { animation-delay: 0.23s; } .d6 { animation-delay: 0.28s; }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0; padding: 20px 16px 40px; }
            .mobile-toggle { display: flex; }
            .form-card-body { padding: 24px 20px 28px; }
            .form-actions { flex-direction: column; }
            .btn { width: 100%; }
            .page-top { flex-direction: column; gap: 12px; align-items: flex-start; }
            .options-grid { grid-template-columns: 1fr; }
            .correct-options { flex-direction: column; }
            .stat-pills { flex-wrap: wrap; }
            .csv-result-stats { grid-template-columns: 1fr; }
            .csv-format-table { font-size: 10px; }
            .csv-format-table th, .csv-format-table td { padding: 4px 6px; }
        }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; } }
    </style>
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <div style="display:flex;">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <div class="brand-icon">W</div>
                <div>
                    <div class="brand-name">Web-Teach</div>
                    <div class="brand-sub">Admin Panel</div>
                </div>
            </div>
            <nav class="sidebar-nav">
                <div class="nav-label">Overview</div>
                <a href="dashboard.php" class="nav-link"><i class="fas fa-th-large"></i> Dashboard</a>
                <div class="nav-label">Content</div>
                <a href="add_course.php" class="nav-link"><i class="fas fa-plus-circle"></i> Add Course</a>
                <a href="upload_pdf.php" class="nav-link"><i class="fas fa-file-arrow-up"></i> Upload PDF</a>
                <a href="add_quiz.php" class="nav-link active"><i class="fas fa-circle-question"></i> Add Quiz</a>
                <div class="nav-label">Management</div>
                <a href="manage_students.php" class="nav-link"><i class="fas fa-users"></i> Students <span class="nav-badge"><?= $totalStudents ?></span></a>
                <a href="send_email.php" class="nav-link"><i class="fas fa-paper-plane"></i> Send Email</a>
                <div class="nav-label">Account</div>
                <a href="../logout.php" class="nav-link"><i class="fas fa-arrow-right-from-bracket"></i> Logout</a>
            </nav>
            <div class="sidebar-bottom">
                <div class="sidebar-user-card">
                    <div class="sidebar-avatar">A</div>
                    <div>
                        <div class="sidebar-user-name">Admin</div>
                        <div class="sidebar-user-role">Super Admin</div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main -->
        <div class="main">
            <!-- Topbar -->
            <div class="page-top anim d1">
                <div class="page-top-left">
                    <button class="mobile-toggle" onclick="toggleSidebar()" aria-label="Menu"><i class="fas fa-bars"></i></button>
                    <div class="page-title">
                        <div class="breadcrumb">
                            <a href="dashboard.php">Dashboard</a>
                            <i class="fas fa-chevron-right"></i>
                            <span>Add Quiz</span>
                        </div>
                        <h1 style="margin-top:6px;">Quiz Manager</h1>
                        <p>Add questions manually or import via CSV file</p>
                    </div>
                </div>
                <div class="stat-pills anim d2">
                    <div class="stat-pill"><i class="fas fa-circle-question" style="color:var(--quiz-color)"></i> Total: <span class="val"><?= $quizCount ?></span></div>
                    <div class="stat-pill"><i class="fas fa-book-open" style="color:var(--accent)"></i> Courses: <span class="val"><?= $totalCourses ?></span></div>
                </div>
            </div>

            <!-- Tab Switcher -->
            <div class="tab-switcher anim d2">
                <button class="tab-btn active" onclick="switchTab('single')" id="tabSingle">
                    <i class="fas fa-pen-to-square"></i> Add Single
                </button>
                <button class="tab-btn" onclick="switchTab('csv')" id="tabCsv">
                    <i class="fas fa-file-csv"></i> CSV Import
                </button>
            </div>

            <!-- ============ SINGLE QUESTION TAB ============ -->
            <div class="tab-panel active" id="panelSingle">
                <div class="form-card anim d3">
                    <div class="form-card-header">
                        <div class="form-card-header-icon form-card-header-icon--quiz"><i class="fas fa-pen-to-square"></i></div>
                        <div>
                            <h2>Question Details</h2>
                            <p>Write the question and provide four answer options</p>
                        </div>
                    </div>
                    <div class="form-card-body">
                        <?php if(isset($success)): ?>
                        <div class="alert alert--success">
                            <i class="fas fa-check-circle"></i>
                            <span><?= $success ?></span>
                            <a href="add_quiz.php" class="alert__link">Add another</a>
                            <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                        </div>
                        <?php endif; ?>
                        <?php if(isset($error)): ?>
                        <div class="alert alert--error">
                            <i class="fas fa-exclamation-circle"></i>
                            <span><?= $error ?></span>
                            <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                        </div>
                        <?php endif; ?>

                        <form method="POST" id="singleForm">
                            <input type="hidden" name="single_submit" value="1">

                            <div class="form-group">
                                <label class="form-label"><i class="fas fa-book-open"></i> Select Course <span class="req">*</span></label>
                                <div class="select-wrapper">
                                    <select name="course_id" class="form-select" required>
                                        <option value="">Choose a course...</option>
                                        <?php foreach($courses as $course): ?>
                                            <option value="<?= $course['id'] ?>" <?= (isset($_POST['course_id']) && $_POST['course_id'] == $course['id']) ? 'selected' : '' ?>><?= htmlspecialchars($course['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php if(empty($courses)): ?>
                                    <div class="form-hint" style="color:var(--error);"><i class="fas fa-triangle-exclamation"></i> No courses found. <a href="add_course.php" style="color:var(--accent);font-weight:600;">Create one first</a>.</div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label class="form-label"><i class="fas fa-message"></i> Question <span class="req">*</span></label>
                                <textarea name="question" class="form-textarea" placeholder="Type your question here..." required maxlength="1000"><?= isset($_POST['question']) ? htmlspecialchars($_POST['question']) : '' ?></textarea>
                            </div>

                            <div>
                                <div class="options-section-label"><i class="fas fa-list-check"></i> Answer Options <span class="req">*</span></div>
                                <div class="options-grid">
                                    <div class="option-card">
                                        <div class="option-card-header"><div class="option-letter">A</div><span class="option-card-label">Option A</span></div>
                                        <input type="text" name="option_a" placeholder="Enter option A..." required value="<?= isset($_POST['option_a']) ? htmlspecialchars($_POST['option_a']) : '' ?>">
                                    </div>
                                    <div class="option-card">
                                        <div class="option-card-header"><div class="option-letter">B</div><span class="option-card-label">Option B</span></div>
                                        <input type="text" name="option_b" placeholder="Enter option B..." required value="<?= isset($_POST['option_b']) ? htmlspecialchars($_POST['option_b']) : '' ?>">
                                    </div>
                                    <div class="option-card">
                                        <div class="option-card-header"><div class="option-letter">C</div><span class="option-card-label">Option C</span></div>
                                        <input type="text" name="option_c" placeholder="Enter option C..." required value="<?= isset($_POST['option_c']) ? htmlspecialchars($_POST['option_c']) : '' ?>">
                                    </div>
                                    <div class="option-card">
                                        <div class="option-card-header"><div class="option-letter">D</div><span class="option-card-label">Option D</span></div>
                                        <input type="text" name="option_d" placeholder="Enter option D..." required value="<?= isset($_POST['option_d']) ? htmlspecialchars($_POST['option_d']) : '' ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="correct-section">
                                <div class="options-section-label"><i class="fas fa-check-double"></i> Correct Answer <span class="req">*</span></div>
                                <div class="correct-options" id="correctOptions">
                                    <label class="correct-opt" data-value="A"><input type="radio" name="correct_answer" value="A" required <?= (isset($_POST['correct_answer']) && $_POST['correct_answer'] === 'A') ? 'checked' : '' ?>><span class="correct-opt-dot"></span><span class="correct-opt-label">Option A</span></label>
                                    <label class="correct-opt" data-value="B"><input type="radio" name="correct_answer" value="B" <?= (isset($_POST['correct_answer']) && $_POST['correct_answer'] === 'B') ? 'checked' : '' ?>><span class="correct-opt-dot"></span><span class="correct-opt-label">Option B</span></label>
                                    <label class="correct-opt" data-value="C"><input type="radio" name="correct_answer" value="C" <?= (isset($_POST['correct_answer']) && $_POST['correct_answer'] === 'C') ? 'checked' : '' ?>><span class="correct-opt-dot"></span><span class="correct-opt-label">Option C</span></label>
                                    <label class="correct-opt" data-value="D"><input type="radio" name="correct_answer" value="D" <?= (isset($_POST['correct_answer']) && $_POST['correct_answer'] === 'D') ? 'checked' : '' ?>><span class="correct-opt-dot"></span><span class="correct-opt-label">Option D</span></label>
                                </div>
                            </div>

                            <div class="form-divider"></div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn--primary" id="submitBtn"><span class="btn__text"><i class="fas fa-plus"></i> Add Question</span><span class="btn__spinner"></span></button>
                                <a href="dashboard.php" class="btn btn--ghost"><i class="fas fa-arrow-left"></i> Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ============ CSV IMPORT TAB ============ -->
            <div class="tab-panel" id="panelCsv">
                <!-- CSV Error -->
                <?php if(isset($csvError)): ?>
                <div class="alert alert--error" style="margin-bottom:24px;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= $csvError ?></span>
                    <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                </div>
                <?php endif; ?>

                <!-- CSV Result -->
                <?php if($csvResult !== null): ?>
                <div class="csv-result">
                    <div class="csv-result-stats">
                        <div class="csv-stat csv-stat--total">
                            <div class="csv-stat-val"><?= $csvResult['total'] ?></div>
                            <div class="csv-stat-lbl">Total Rows</div>
                        </div>
                        <div class="csv-stat csv-stat--ok">
                            <div class="csv-stat-val"><?= $csvResult['inserted'] ?></div>
                            <div class="csv-stat-lbl">Imported</div>
                        </div>
                        <div class="csv-stat csv-stat--skip">
                            <div class="csv-stat-val"><?= $csvResult['skipped'] ?></div>
                            <div class="csv-stat-lbl">Skipped</div>
                        </div>
                    </div>
                    <?php if(!empty($csvResult['errors'])): ?>
                    <div class="csv-errors">
                        <div class="csv-errors-header"><i class="fas fa-triangle-exclamation"></i> <?= count($csvResult['errors']) ?> error(s) found</div>
                        <div class="csv-errors-list">
                            <?php foreach(array_slice($csvResult['errors'], 0, 20) as $err): ?>
                                <div><?= htmlspecialchars($err) ?></div>
                            <?php endforeach; ?>
                            <?php if(count($csvResult['errors']) > 20): ?>
                                <div>...and <?= count($csvResult['errors']) - 20 ?> more errors</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="form-card anim d3">
                    <div class="form-card-header">
                        <div class="form-card-header-icon form-card-header-icon--csv"><i class="fas fa-file-csv"></i></div>
                        <div>
                            <h2>Import from CSV</h2>
                            <p>Upload a CSV file with questions for a selected course</p>
                        </div>
                    </div>
                    <div class="form-card-body">
                        <!-- CSV Format Guide -->
                        <div class="csv-format-box">
                            <h4><i class="fas fa-info-circle"></i> Expected CSV Format</h4>
                            <table class="csv-format-table">
                                <tr>
                                    <th>question</th>
                                    <th>option_a</th>
                                    <th>option_b</th>
                                    <th>option_c</th>
                                    <th>option_d</th>
                                    <th>correct</th>
                                </tr>
                                <tr>
                                    <td>What is PHP?</td>
                                    <td>Server-side</td>
                                    <td>Client-side</td>
                                    <td>Database</td>
                                    <td>Markup</td>
                                    <td>A</td>
                                </tr>
                                <tr>
                                    <td>HTML stands for?</td>
                                    <td>Hyper Text...</td>
                                    <td>High Tech...</td>
                                    <td>Home Tool...</td>
                                    <td>Hyperlink...</td>
                                    <td>A</td>
                                </tr>
                            </table>
                        </div>

                        <form method="POST" enctype="multipart/form-data" id="csvForm">
                            <input type="hidden" name="csv_submit" value="1">

                            <!-- Course Select -->
                            <div class="form-group">
                                <label class="form-label"><i class="fas fa-book-open"></i> Import to Course <span class="req">*</span></label>
                                <div class="select-wrapper">
                                    <select name="csv_course_id" class="form-select" required id="csvCourseSelect">
                                        <option value="">Choose a course...</option>
                                        <?php foreach($courses as $course): ?>
                                            <option value="<?= $course['id'] ?>" <?= (isset($_POST['csv_course_id']) && $_POST['csv_course_id'] == $course['id']) ? 'selected' : '' ?>><?= htmlspecialchars($course['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-hint"><i class="fas fa-info-circle"></i> All questions from the CSV will be assigned to this course</div>
                            </div>

                            <!-- CSV Upload -->
                            <div class="form-group">
                                <label class="form-label"><i class="fas fa-file-csv"></i> CSV File <span class="req">*</span></label>
                                <div class="csv-upload-zone" id="csvUpload">
                                    <input type="file" name="csv_file" accept=".csv" required id="csvFileInput">
                                    <div class="csv-upload-icon"><i class="fas fa-cloud-arrow-up"></i></div>
                                    <div class="csv-upload-text csv-text-default">
                                        <strong>Click to upload</strong> or drag and drop
                                    </div>
                                    <div class="csv-upload-text csv-text-selected">
                                        <strong>File selected</strong> — click to change
                                    </div>
                                    <div class="csv-upload-hint">CSV files only (max 5MB)</div>
                                    <div class="csv-file-info">
                                        <div class="csv-file-icon"><i class="fas fa-file-csv"></i></div>
                                        <div>
                                            <div class="csv-file-name" id="csvFileName">questions.csv</div>
                                            <div class="csv-file-size" id="csvFileSize">0 KB</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-divider"></div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn--csv" id="csvSubmitBtn">
                                    <span class="btn__text"><i class="fas fa-file-import"></i> Import Questions</span>
                                    <span class="btn__spinner"></span>
                                </button>
                                <a href="dashboard.php" class="btn btn--ghost"><i class="fas fa-arrow-left"></i> Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Recent Questions -->
            <div class="table-card anim d6">
                <div class="table-card-header"><i class="fas fa-clock-rotate-left"></i> Recent Questions</div>
                <?php if(!empty($recentQuizzes)): ?>
                <table class="quiz-table">
                    <thead>
                        <tr><th>Question</th><th>Answer</th><th>Course</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($recentQuizzes as $q): ?>
                        <tr>
                            <td><span class="question-text" title="<?= htmlspecialchars($q['question']) ?>"><?= htmlspecialchars($q['question']) ?></span></td>
                            <td><span class="correct-badge badge-<?= strtolower($q['correct_answer']) ?>"><?= $q['correct_answer'] ?></span></td>
                            <td><span class="course-tag"><?= htmlspecialchars($q['course_title']) ?></span></td>
                            <td><a href="delete_quiz.php?id=<?= $q['id'] ?>" class="btn-danger-sm" onclick="return confirm('Delete this question?')"><i class="fas fa-trash-can"></i></a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-table"><i class="fas fa-circle-question"></i><p>No questions added yet.</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Tab switching
        function switchTab(tab) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
            if (tab === 'single') {
                document.getElementById('tabSingle').classList.add('active');
                document.getElementById('panelSingle').classList.add('active');
            } else {
                document.getElementById('tabCsv').classList.add('active');
                document.getElementById('panelCsv').classList.add('active');
            }
        }

        // Correct answer selector
        const correctOpts = document.querySelectorAll('.correct-opt');
        correctOpts.forEach(opt => {
            const radio = opt.querySelector('input[type="radio"]');
            if (radio.checked) opt.classList.add('selected');
            opt.addEventListener('click', () => {
                correctOpts.forEach(o => o.classList.remove('selected'));
                opt.classList.add('selected');
                radio.checked = true;
            });
        });

        // CSV file upload
        const csvUpload = document.getElementById('csvUpload');
        const csvFileInput = document.getElementById('csvFileInput');
        const csvFileName = document.getElementById('csvFileName');
        const csvFileSize = document.getElementById('csvFileSize');

        ['dragenter', 'dragover'].forEach(e => csvUpload.addEventListener(e, ev => { ev.preventDefault(); csvUpload.classList.add('dragover'); }));
        ['dragleave', 'drop'].forEach(e => csvUpload.addEventListener(e, ev => { ev.preventDefault(); csvUpload.classList.remove('dragover'); }));
        csvUpload.addEventListener('drop', e => {
            if (e.dataTransfer.files.length) { csvFileInput.files = e.dataTransfer.files; handleCsvFile(e.dataTransfer.files[0]); }
        });
        csvFileInput.addEventListener('change', () => { if (csvFileInput.files.length) handleCsvFile(csvFileInput.files[0]); });

        function formatSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(1) + ' MB';
        }

        function handleCsvFile(file) {
            if (!file.name.toLowerCase().endsWith('.csv')) {
                csvUpload.classList.remove('has-file');
                alert('Only CSV files are allowed.');
                csvFileInput.value = '';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                csvUpload.classList.remove('has-file');
                alert('File size must be under 5MB.');
                csvFileInput.value = '';
                return;
            }
            csvFileName.textContent = file.name;
            csvFileSize.textContent = formatSize(file.size);
            csvUpload.classList.add('has-file');
        }

        // Submit loading
        document.getElementById('singleForm')?.addEventListener('submit', () => {
            const btn = document.getElementById('submitBtn');
            btn.classList.add('btn--loading'); btn.disabled = true;
        });
        document.getElementById('csvForm')?.addEventListener('submit', () => {
            const btn = document.getElementById('csvSubmitBtn');
            btn.classList.add('btn--loading'); btn.disabled = true;
        });

        // Auto-dismiss alerts
        document.querySelectorAll('.alert').forEach(a => {
            setTimeout(() => { a.style.transition = 'all 0.4s ease'; a.style.opacity = '0'; a.style.transform = 'translateY(-8px)'; setTimeout(() => a.remove(), 400); }, 8000);
        });

        // Mobile sidebar
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('open');
            document.body.style.overflow = document.getElementById('sidebar').classList.contains('open') ? 'hidden' : '';
        }
        function closeSidebar() {
            document.getElementById('sidebar').classList.remove('open');
            document.getElementById('sidebarOverlay').classList.remove('open');
            document.body.style.overflow = '';
        }
    </script>
</body>
</html>