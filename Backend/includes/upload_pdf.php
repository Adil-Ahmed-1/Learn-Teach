<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireAdmin();

// Fix: direct query instead of undefined function
 $courses = $pdo->query("SELECT * FROM courses ORDER BY title ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf_file'])) {
    $course_id = $_POST['course_id'];
    $title = trim($_POST['title']);
    
    if (empty($course_id) || empty($title)) {
        $error = "Please fill in all required fields.";
    } else {
        $allowed = ['pdf'];
        $filename = time() . '_' . $_FILES['pdf_file']['name'];
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (!in_array($extension, $allowed)) {
            $error = "Only PDF files are allowed.";
        } elseif ($_FILES['pdf_file']['size'] > 10 * 1024 * 1024) {
            $error = "File size must be under 10MB.";
        } else {
            $targetPath = '../assets/uploads/pdfs/';
            if (!file_exists($targetPath)) {
                mkdir($targetPath, 0777, true);
            }
            
            if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], $targetPath . $filename)) {
                $stmt = $pdo->prepare("INSERT INTO pdf_materials (course_id, title, file_path, uploaded_by) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$course_id, $title, 'pdfs/' . $filename, $_SESSION['user_id']])) {
                    $success = "PDF uploaded successfully!";
                } else {
                    $error = "Failed to save PDF record in database.";
                }
            } else {
                $error = "Failed to upload PDF file. Check folder permissions.";
            }
        }
    }
}

 $totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
 $totalCourses = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();

// Get existing PDFs for this page
 $existingPdfs = $pdo->query("
    SELECT pm.*, c.title as course_title 
    FROM pdf_materials pm 
    JOIN courses c ON pm.course_id = c.id 
    ORDER BY pm.id DESC LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload PDF - Web-Teach Admin</title>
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
            --pdf-color: #ef4444;
            --pdf-bg: #fef2f2;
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
        .sidebar-brand {
            padding: 26px 22px 22px;
            display: flex; align-items: center; gap: 12px;
        }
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
        .nav-label {
            font-size: 10px; font-weight: 700; color: #4a4a6a;
            text-transform: uppercase; letter-spacing: 1.5px;
            padding: 18px 12px 8px;
        }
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
        .nav-badge {
            margin-left: auto; background: var(--accent); color: #fff;
            font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 6px;
        }
        .sidebar-bottom {
            padding: 16px 14px;
            border-top: 1px solid rgba(255,255,255,0.06);
        }
        .sidebar-user-card {
            display: flex; align-items: center; gap: 11px;
            padding: 10px 12px; border-radius: var(--radius-sm);
            background: rgba(255,255,255,0.04);
        }
        .sidebar-avatar {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, #06b6d4, var(--accent));
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 700; font-size: 14px;
        }
        .sidebar-user-name { color: #e0e0f0; font-size: 13px; font-weight: 600; }
        .sidebar-user-role { color: #6b6b8d; font-size: 11px; }

        .sidebar-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.4); z-index: 99;
        }
        .sidebar-overlay.open { display: block; }

        /* ========== MAIN ========== */
        .main {
            margin-left: 260px;
            padding: 28px 32px 60px;
            max-width: 900px;
        }

        /* ========== TOPBAR ========== */
        .page-top {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 32px;
        }
        .page-top-left { display: flex; align-items: center; gap: 14px; }
        .mobile-toggle {
            display: none; width: 40px; height: 40px; border-radius: var(--radius-sm);
            border: 1px solid var(--border); background: var(--bg-card);
            color: var(--text-body); align-items: center; justify-content: center;
            cursor: pointer; font-size: 18px;
        }
        .page-title h1 {
            font-size: 24px; font-weight: 800; letter-spacing: -0.5px;
        }
        .page-title p {
            font-size: 13px; color: var(--text-muted); margin-top: 3px;
        }
        .breadcrumb {
            display: flex; align-items: center; gap: 6px;
            font-size: 12px; color: var(--text-muted);
        }
        .breadcrumb a {
            color: var(--accent); text-decoration: none; font-weight: 600;
            transition: opacity 0.2s;
        }
        .breadcrumb a:hover { opacity: 0.7; }
        .breadcrumb i { font-size: 8px; }

        /* ========== FORM CARD ========== */
        .form-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 24px;
        }
        .form-card-header {
            padding: 22px 28px;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 12px;
        }
        .form-card-header-icon {
            width: 40px; height: 40px; border-radius: 10px;
            background: var(--pdf-bg);
            color: var(--pdf-color);
            display: flex; align-items: center; justify-content: center;
            font-size: 16px;
        }
        .form-card-header h2 { font-size: 15px; font-weight: 700; }
        .form-card-header p { font-size: 12px; color: var(--text-muted); margin-top: 1px; }
        .form-card-body { padding: 32px 28px 36px; }

        /* ========== ALERTS ========== */
        .alert {
            display: flex; align-items: center; gap: 12px;
            padding: 14px 18px; border-radius: var(--radius-sm);
            margin-bottom: 24px; font-size: 13.5px; font-weight: 500;
            animation: alertSlide 0.4s ease-out;
        }
        .alert--success { background: var(--success-bg); border: 1px solid var(--success-border); color: #065f46; }
        .alert--error { background: var(--error-bg); border: 1px solid var(--error-border); color: #991b1b; }
        .alert i { font-size: 18px; flex-shrink: 0; }
        .alert__close {
            margin-left: auto; background: none; border: none;
            color: inherit; opacity: 0.4; cursor: pointer;
            font-size: 13px; padding: 4px; transition: opacity 0.2s;
        }
        .alert__close:hover { opacity: 1; }

        /* ========== FORM ========== */
        .form-group { margin-bottom: 24px; }
        .form-label {
            display: flex; align-items: center; gap: 6px;
            font-size: 13px; font-weight: 600; color: var(--text-dark);
            margin-bottom: 8px;
        }
        .form-label .req { color: var(--error); font-size: 14px; margin-left: 2px; }
        .form-label i { font-size: 12px; color: var(--text-muted); }

        .form-input,
        .form-select {
            width: 100%;
            background: var(--bg);
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 13px 16px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 14px; font-weight: 400;
            color: var(--text-dark);
            transition: all 0.25s ease;
            outline: none;
            appearance: none;
            -webkit-appearance: none;
        }
        .form-input::placeholder { color: var(--text-muted); }
        .form-input:hover,
        .form-select:hover { border-color: #d0d0e0; }
        .form-input:focus,
        .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
            background: #fff;
        }

        /* Custom select wrapper */
        .select-wrapper {
            position: relative;
        }
        .select-wrapper::after {
            content: '\f107';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            right: 16px; top: 50%; transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 13px;
            pointer-events: none;
        }
        .form-select {
            padding-right: 42px;
            cursor: pointer;
        }
        .form-select option {
            background: #fff;
            color: var(--text-dark);
            padding: 8px;
        }

        .form-hint {
            font-size: 11.5px; color: var(--text-muted); margin-top: 6px;
            display: flex; align-items: center; gap: 4px;
        }
        .form-hint i { font-size: 10px; }

        /* ========== FILE UPLOAD ========== */
        .file-upload {
            position: relative;
            border: 2px dashed var(--border);
            border-radius: var(--radius-sm);
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: var(--bg);
        }
        .file-upload:hover {
            border-color: var(--pdf-color);
            background: var(--pdf-bg);
        }
        .file-upload.dragover {
            border-color: var(--pdf-color);
            background: rgba(239,68,68,0.04);
            transform: scale(1.005);
        }
        .file-upload.has-file {
            border-color: var(--success);
            border-style: solid;
            background: var(--success-bg);
        }
        .file-upload input[type="file"] {
            position: absolute; inset: 0; opacity: 0; cursor: pointer;
        }
        .file-upload__icon {
            width: 60px; height: 60px; border-radius: 16px;
            display: inline-flex; align-items: center; justify-content: center;
            background: var(--pdf-bg);
            color: var(--pdf-color);
            font-size: 24px;
            margin-bottom: 16px;
            transition: all 0.3s ease;
        }
        .file-upload:hover .file-upload__icon {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(239,68,68,0.15);
        }
        .file-upload.has-file .file-upload__icon {
            background: #d1fae5;
            color: var(--success);
        }
        .file-upload__text {
            font-size: 14px; color: var(--text-body);
            font-weight: 500; line-height: 1.6;
        }
        .file-upload__text strong { color: var(--pdf-color); font-weight: 600; }
        .file-upload__hint {
            font-size: 12px; color: var(--text-muted); margin-top: 6px;
        }
        .file-upload__fileinfo {
            display: none; margin-top: 16px;
            background: rgba(255,255,255,0.8);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 14px 18px;
            text-align: left;
        }
        .file-upload.has-file .file-upload__fileinfo { display: flex; align-items: center; gap: 14px; }
        .file-upload.has-file .text-default { display: none; }
        .file-upload.has-file .text-selected { display: block; }
        .text-selected { display: none; }

        .fileinfo-icon {
            width: 42px; height: 42px; border-radius: 10px;
            background: var(--pdf-bg);
            color: var(--pdf-color);
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; flex-shrink: 0;
        }
        .file-upload.has-file .fileinfo-icon {
            background: #d1fae5;
            color: var(--success);
        }
        .fileinfo-name {
            font-size: 13px; font-weight: 600; color: var(--text-dark);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            max-width: 300px;
        }
        .fileinfo-size {
            font-size: 11px; color: var(--text-muted); margin-top: 2px;
            font-family: 'JetBrains Mono', monospace;
        }

        /* ========== DIVIDER & BUTTONS ========== */
        .form-divider { height: 1px; background: var(--border); margin: 28px 0; }

        .form-actions { display: flex; align-items: center; gap: 12px; }

        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 14px; font-weight: 600;
            padding: 13px 28px; border-radius: var(--radius-sm);
            border: none; cursor: pointer;
            transition: all 0.25s ease;
            text-decoration: none;
            position: relative; overflow: hidden;
        }
        .btn i { font-size: 13px; }

        .btn--primary {
            background: var(--accent); color: #fff;
            box-shadow: 0 2px 8px rgba(99,102,241,0.3);
        }
        .btn--primary:hover {
            background: var(--accent-hover);
            box-shadow: 0 4px 16px rgba(99,102,241,0.35);
            transform: translateY(-1px);
        }
        .btn--primary:active {
            transform: translateY(0);
            box-shadow: 0 1px 4px rgba(99,102,241,0.3);
        }

        .btn--danger-outline {
            background: var(--bg-card); color: var(--pdf-color);
            border: 1.5px solid rgba(239,68,68,0.2);
        }
        .btn--danger-outline:hover {
            background: var(--pdf-bg);
            border-color: rgba(239,68,68,0.4);
        }

        .btn--ghost {
            background: var(--bg-card); color: var(--text-body);
            border: 1.5px solid var(--border);
        }
        .btn--ghost:hover {
            color: var(--text-dark); border-color: #d0d0e0; background: #fafafe;
        }

        .btn--loading .btn__text { visibility: hidden; }
        .btn--loading .btn__spinner { display: block; }
        .btn__spinner {
            display: none; position: absolute;
            width: 20px; height: 20px;
            border: 2.5px solid rgba(255,255,255,0.3);
            border-top-color: #fff; border-radius: 50%;
            animation: spin 0.6s linear infinite;
        }

        /* ========== EXISTING PDFS TABLE ========== */
        .table-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        .table-card-header {
            padding: 18px 24px;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 10px;
            font-size: 15px; font-weight: 700;
        }
        .table-card-header i { color: var(--text-muted); font-size: 14px; }

        .pdf-table { width: 100%; border-collapse: collapse; }
        .pdf-table thead th {
            padding: 12px 24px;
            font-size: 11px; font-weight: 700;
            color: var(--text-muted); text-transform: uppercase;
            letter-spacing: 1px; text-align: left;
            background: rgba(0,0,0,0.015);
            border-bottom: 1px solid var(--border);
        }
        .pdf-table tbody td {
            padding: 14px 24px; font-size: 13px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }
        .pdf-table tbody tr { transition: background 0.15s; }
        .pdf-table tbody tr:hover { background: #fafafe; }
        .pdf-table tbody tr:last-child td { border-bottom: none; }

        .pdf-name-cell {
            display: flex; align-items: center; gap: 12px;
        }
        .pdf-mini-icon {
            width: 36px; height: 36px; border-radius: 8px;
            background: var(--pdf-bg); color: var(--pdf-color);
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; flex-shrink: 0;
        }
        .pdf-name-text { font-weight: 600; color: var(--text-dark); }
        .pdf-course-tag {
            display: inline-block; font-size: 11px; font-weight: 600;
            padding: 3px 10px; border-radius: 6px;
            background: var(--accent-light); color: var(--accent);
        }
        .pdf-date {
            font-size: 12px; color: var(--text-muted);
            font-family: 'JetBrains Mono', monospace;
        }

        .btn-sm {
            padding: 6px 12px; font-size: 12px; border-radius: 7px;
        }

        .empty-table {
            padding: 50px 24px; text-align: center;
            color: var(--text-muted); font-size: 13px;
        }
        .empty-table i {
            font-size: 32px; margin-bottom: 12px; display: block; opacity: 0.25;
        }

        /* ========== ANIMATIONS ========== */
        @keyframes alertSlide {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .anim { animation: fadeUp 0.45s ease-out forwards; opacity: 0; }
        .d1 { animation-delay: 0.03s; }
        .d2 { animation-delay: 0.08s; }
        .d3 { animation-delay: 0.13s; }
        .d4 { animation-delay: 0.18s; }
        .d5 { animation-delay: 0.23s; }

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
            .pdf-table thead th,
            .pdf-table tbody td { padding: 10px 14px; }
            .fileinfo-name { max-width: 160px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <div style="display:flex;">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <div class="brand-icon">L</div>
                <div>
                    <div class="brand-name">Web-Teach</div>
                    <div class="brand-sub">Admin Panel</div>
                </div>
            </div>
            <nav class="sidebar-nav">
                <div class="nav-label">Overview</div>
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-th-large"></i> Dashboard
                </a>
                <div class="nav-label">Content</div>
                <a href="add_course.php" class="nav-link">
                    <i class="fas fa-plus-circle"></i> Add Course
                </a>
                <a href="upload_pdf.php" class="nav-link active">
                    <i class="fas fa-file-arrow-up"></i> Upload PDF
                </a>
                <a href="add_quiz.php" class="nav-link">
                    <i class="fas fa-circle-question"></i> Add Quiz
                </a>
                <div class="nav-label">Management</div>
                <a href="manage_students.php" class="nav-link">
                    <i class="fas fa-users"></i> Students
                    <span class="nav-badge"><?= $totalStudents ?></span>
                </a>
                <a href="send_email.php" class="nav-link">
                    <i class="fas fa-paper-plane"></i> Send Email
                </a>
                <div class="nav-label">Account</div>
                <a href="../logout.php" class="nav-link">
                    <i class="fas fa-arrow-right-from-bracket"></i> Logout
                </a>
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
                    <button class="mobile-toggle" onclick="toggleSidebar()" aria-label="Menu">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="page-title">
                        <div class="breadcrumb">
                            <a href="dashboard.php">Dashboard</a>
                            <i class="fas fa-chevron-right"></i>
                            <span>Upload PDF</span>
                        </div>
                        <h1 style="margin-top:6px;">Upload PDF Material</h1>
                        <p>Attach PDF files to your courses for students to download</p>
                    </div>
                </div>
            </div>

            <!-- Upload Form -->
            <div class="form-card anim d2">
                <div class="form-card-header">
                    <div class="form-card-header-icon">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <div>
                        <h2>Upload New PDF</h2>
                        <p>Select a course and attach a PDF file</p>
                    </div>
                </div>

                <div class="form-card-body">
                    <?php if(isset($success)): ?>
                    <div class="alert alert--success">
                        <i class="fas fa-check-circle"></i>
                        <span><?= $success ?></span>
                        <button class="alert__close" onclick="this.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <?php endif; ?>

                    <?php if(isset($error)): ?>
                    <div class="alert alert--error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?= $error ?></span>
                        <button class="alert__close" onclick="this.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" id="pdfForm">

                        <!-- Course Select -->
                        <div class="form-group anim d2">
                            <label class="form-label">
                                <i class="fas fa-book-open"></i>
                                Select Course <span class="req">*</span>
                            </label>
                            <div class="select-wrapper">
                                <select name="course_id" class="form-select" required id="courseSelect">
                                    <option value="">Choose a course...</option>
                                    <?php foreach($courses as $course): ?>
                                        <option value="<?= $course['id'] ?>" <?= (isset($_POST['course_id']) && $_POST['course_id'] == $course['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($course['title']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php if(empty($courses)): ?>
                                <div class="form-hint" style="color:var(--error);">
                                    <i class="fas fa-triangle-exclamation"></i>
                                    No courses found. <a href="add_course.php" style="color:var(--accent);font-weight:600;">Create one first</a>.
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- PDF Title -->
                        <div class="form-group anim d3">
                            <label class="form-label">
                                <i class="fas fa-heading"></i>
                                PDF Title <span class="req">*</span>
                            </label>
                            <input
                                type="text"
                                name="title"
                                class="form-input"
                                placeholder="e.g. Chapter 1 - Introduction"
                                required
                                maxlength="150"
                                id="titleInput"
                                value="<?= isset($_POST['title']) ? htmlspecialchars($_POST['title']) : '' ?>"
                            >
                            <div class="form-hint">
                                <i class="fas fa-info-circle"></i>
                                A descriptive name helps students find the right material
                            </div>
                        </div>

                        <!-- File Upload -->
                        <div class="form-group anim d4">
                            <label class="form-label">
                                <i class="fas fa-file-arrow-up"></i>
                                PDF File <span class="req">*</span>
                            </label>
                            <div class="file-upload" id="fileUpload">
                                <input type="file" name="pdf_file" accept=".pdf" required id="fileInput">
                                <div class="file-upload__icon">
                                    <i class="fas fa-cloud-arrow-up"></i>
                                </div>
                                <div class="file-upload__text text-default">
                                    <strong>Click to upload</strong> or drag and drop
                                </div>
                                <div class="file-upload__text text-selected">
                                    <strong>File selected</strong> — click to change
                                </div>
                                <div class="file-upload__hint">PDF files only (max 10MB)</div>
                                <div class="file-upload__fileinfo">
                                    <div class="fileinfo-icon">
                                        <i class="fas fa-file-pdf"></i>
                                    </div>
                                    <div>
                                        <div class="fileinfo-name" id="fileName">document.pdf</div>
                                        <div class="fileinfo-size" id="fileSize">0 KB</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-divider"></div>

                        <!-- Actions -->
                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary" id="submitBtn">
                                <span class="btn__text"><i class="fas fa-upload"></i> Upload PDF</span>
                                <span class="btn__spinner"></span>
                            </button>
                            <a href="dashboard.php" class="btn btn--ghost">
                                <i class="fas fa-arrow-left"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Existing PDFs -->
            <div class="table-card anim d5">
                <div class="table-card-header">
                    <i class="fas fa-folder-open"></i>
                    Recent Uploads
                </div>
                <?php if(!empty($existingPdfs)): ?>
                <table class="pdf-table">
                    <thead>
                        <tr>
                            <th>File</th>
                            <th>Course</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($existingPdfs as $pdf): ?>
                        <tr>
                            <td>
                                <div class="pdf-name-cell">
                                    <div class="pdf-mini-icon">
                                        <i class="fas fa-file-pdf"></i>
                                    </div>
                                    <span class="pdf-name-text"><?= htmlspecialchars($pdf['title']) ?></span>
                                </div>
                            </td>
                            <td><span class="pdf-course-tag"><?= htmlspecialchars($pdf['course_title']) ?></span></td>
                            <td><span class="pdf-date"><?= date('M d, Y', strtotime($pdf['created_at'] ?? 'now')) ?></span></td>
                            <td>
                                <a href="../assets/uploads/<?= $pdf['file_path'] ?>" target="_blank" class="btn btn--ghost btn-sm">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="delete_pdf.php?id=<?= $pdf['id'] ?>" class="btn btn--danger-outline btn-sm" onclick="return confirm('Delete this PDF?')">
                                    <i class="fas fa-trash-can"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-table">
                    <i class="fas fa-file-circle-plus"></i>
                    <p>No PDFs uploaded yet. Use the form above to get started.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // File upload
        const fileUpload = document.getElementById('fileUpload');
        const fileInput = document.getElementById('fileInput');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');

        ['dragenter', 'dragover'].forEach(evt => {
            fileUpload.addEventListener(evt, e => { e.preventDefault(); fileUpload.classList.add('dragover'); });
        });
        ['dragleave', 'drop'].forEach(evt => {
            fileUpload.addEventListener(evt, e => { e.preventDefault(); fileUpload.classList.remove('dragover'); });
        });
        fileUpload.addEventListener('drop', e => {
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                handleFile(e.dataTransfer.files[0]);
            }
        });
        fileInput.addEventListener('change', () => {
            if (fileInput.files.length) handleFile(fileInput.files[0]);
        });

        function formatSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(1) + ' MB';
        }

        function handleFile(file) {
            if (file.type !== 'application/pdf') {
                fileUpload.classList.remove('has-file');
                alert('Only PDF files are allowed.');
                fileInput.value = '';
                return;
            }
            if (file.size > 10 * 1024 * 1024) {
                fileUpload.classList.remove('has-file');
                alert('File size must be under 10MB.');
                fileInput.value = '';
                return;
            }
            fileName.textContent = file.name;
            fileSize.textContent = formatSize(file.size);
            fileUpload.classList.add('has-file');
        }

        // Submit loading
        const pdfForm = document.getElementById('pdfForm');
        const submitBtn = document.getElementById('submitBtn');
        pdfForm.addEventListener('submit', () => {
            submitBtn.classList.add('btn--loading');
            submitBtn.disabled = true;
        });

        // Auto-dismiss alerts
        document.querySelectorAll('.alert').forEach(a => {
            setTimeout(() => {
                a.style.transition = 'all 0.4s ease';
                a.style.opacity = '0';
                a.style.transform = 'translateY(-8px)';
                setTimeout(() => a.remove(), 400);
            }, 6000);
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