<?php
require_once '../Backend/includes/config.php';
require_once '../Backend/includes/functions.php';
requireAdmin();

// --- GET COURSE ID ---
 $courseId = intval($_GET['id'] ?? 0);
if ($courseId <= 0) {
    header('Location: add_course.php');
    exit;
}

// --- FETCH COURSE ---
 $stmt = $pdo->prepare("SELECT c.*, u.name as creator_name FROM courses c LEFT JOIN users u ON c.created_by = u.id WHERE c.id = ?");
 $stmt->execute([$courseId]);
 $course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: add_course.php');
    exit;
}

// --- STATS ---
 $enrolledCount = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE course_id = ?");
 $enrolledCount->execute([$courseId]);
 $totalEnrolled = $enrolledCount->fetchColumn();

 $pdfCount = $pdo->prepare("SELECT COUNT(*) FROM pdfs WHERE course_id = ?");
 $pdfCount->execute([$courseId]);
 $totalPdfs = $pdfCount->fetchColumn();

// --- FETCH ENROLLED STUDENTS ---
 $studentsStmt = $pdo->prepare("
    SELECT e.enrolled_at, u.id, u.name, u.email 
    FROM enrollments e 
    JOIN users u ON e.user_id = u.id 
    WHERE e.course_id = ? 
    ORDER BY e.enrolled_at DESC
");
 $studentsStmt->execute([$courseId]);
 $students = $studentsStmt->fetchAll(PDO::FETCH_ASSOC);

// --- FETCH PDFS ---
 $pdfsStmt = $pdo->prepare("SELECT * FROM pdfs WHERE course_id = ? ORDER BY id DESC");
 $pdfsStmt->execute([$courseId]);
 $pdfs = $pdfsStmt->fetchAll(PDO::FETCH_ASSOC);

// --- HANDLE DELETE PDF ---
if (isset($_GET['delete_pdf']) && is_numeric($_GET['delete_pdf'])) {
    $pdfId = intval($_GET['delete_pdf']);
    $pdfFile = $pdo->prepare("SELECT file_name FROM pdfs WHERE id = ? AND course_id = ?");
    $pdfFile->execute([$pdfId, $courseId]);
    $file = $pdfFile->fetchColumn();
    
    if ($file && file_exists('../assets/pdfs/' . $file)) {
        unlink('../assets/pdfs/' . $file);
    }
    
    $del = $pdo->prepare("DELETE FROM pdfs WHERE id = ? AND course_id = ?");
    $del->execute([$pdfId, $courseId]);
    header("Location: course_details.php?id=$courseId&tab=materials&pdf_deleted=1");
    exit;
}

// --- HANDLE DELETE COURSE ---
if (isset($_GET['delete_course']) && $_GET['delete_course'] == 'confirm') {
    // Delete PDFs files
    foreach ($pdfs as $pdf) {
        if (!empty($pdf['file_name']) && file_exists('../assets/pdfs/' . $pdf['file_name'])) {
            unlink('../assets/pdfs/' . $pdf['file_name']);
        }
    }
    // Delete course image
    if (!empty($course['image']) && file_exists('../assets/uploads/' . $course['image'])) {
        unlink('../assets/uploads/' . $course['image']);
    }
    // Delete from DB
    $pdo->prepare("DELETE FROM enrollments WHERE course_id = ?")->execute([$courseId]);
    $pdo->prepare("DELETE FROM pdfs WHERE course_id = ?")->execute([$courseId]);
    $pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$courseId]);
    
    header("Location: add_course.php?course_deleted=1");
    exit;
}

// --- HANDLE REMOVE STUDENT ---
if (isset($_GET['remove_student']) && is_numeric($_GET['remove_student'])) {
    $studentId = intval($_GET['remove_student']);
    $rem = $pdo->prepare("DELETE FROM enrollments WHERE course_id = ? AND user_id = ?");
    $rem->execute([$courseId, $studentId]);
    header("Location: course_details.php?id=$courseId&tab=students&student_removed=1");
    exit;
}

// --- ACTIVE TAB ---
 $activeTab = $_GET['tab'] ?? 'overview';
if (!in_array($activeTab, ['overview', 'materials', 'students'])) {
    $activeTab = 'overview';
}

// --- SIDEBAR STATS ---
 $totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
 $totalCourses = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($course['title']) ?> - Course Details</title>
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
            --error: #ef4444;
            --error-bg: #fef2f2;
            --warning: #f59e0b;
            --warning-bg: #fffbeb;
            --warning-border: #fde68a;
            --info: #3b82f6;
            --info-bg: #eff6ff;
            --info-border: #bfdbfe;
            --shadow: 0 1px 3px rgba(0,0,0,0.04), 0 4px 12px rgba(0,0,0,0.03);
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

        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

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
        .nav-label {
            font-size: 10px; font-weight: 700; color: #4a4a6a;
            text-transform: uppercase; letter-spacing: 1.5px; padding: 18px 12px 8px;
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
        .sidebar-bottom { padding: 16px 14px; border-top: 1px solid rgba(255,255,255,0.06); }
        .sidebar-user-card {
            display: flex; align-items: center; gap: 11px;
            padding: 10px 12px; border-radius: var(--radius-sm); background: rgba(255,255,255,0.04);
        }
        .sidebar-avatar {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, #06b6d4, var(--accent));
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 700; font-size: 14px;
        }
        .sidebar-user-name { color: #e0e0f0; font-size: 13px; font-weight: 600; }
        .sidebar-user-role { color: #6b6b8d; font-size: 11px; }
        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); z-index: 99; }
        .sidebar-overlay.open { display: block; }

        /* ========== MAIN ========== */
        .main { margin-left: 260px; padding: 28px 32px 60px; }

        /* ========== TOPBAR ========== */
        .page-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 28px; }
        .page-top-left { display: flex; align-items: center; gap: 14px; }
        .mobile-toggle {
            display: none; width: 40px; height: 40px; border-radius: var(--radius-sm);
            border: 1px solid var(--border); background: var(--bg-card);
            color: var(--text-body); align-items: center; justify-content: center;
            cursor: pointer; font-size: 18px;
        }
        .page-title h1 { font-size: 24px; font-weight: 800; letter-spacing: -0.5px; }
        .page-title p { font-size: 13px; color: var(--text-muted); margin-top: 4px; }
        .breadcrumb { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--text-muted); flex-wrap: wrap; }
        .breadcrumb a { color: var(--accent); text-decoration: none; font-weight: 600; }
        .breadcrumb i { font-size: 8px; }

        /* ========== BACK BTN ========== */
        .back-btn {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--text-body); text-decoration: none;
            font-size: 13px; font-weight: 600;
            padding: 9px 16px; border-radius: 8px;
            border: 1px solid var(--border); background: var(--bg-card);
            transition: all 0.2s;
        }
        .back-btn:hover { color: var(--accent); border-color: var(--accent); background: var(--accent-light); }
        .back-btn i { font-size: 11px; transition: transform 0.2s; }
        .back-btn:hover i { transform: translateX(-2px); }

        /* ========== COURSE HERO ========== */
        .course-hero {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); box-shadow: var(--shadow);
            overflow: hidden; margin-bottom: 24px;
            animation: fadeUp 0.5s ease;
        }
        .course-hero__inner {
            display: flex; gap: 0;
        }
        .course-hero__image {
            width: 320px; min-height: 220px; flex-shrink: 0;
            background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
            display: flex; align-items: center; justify-content: center;
            position: relative; overflow: hidden;
        }
        .course-hero__image img {
            width: 100%; height: 100%; object-fit: cover;
        }
        .course-hero__image--placeholder {
            display: flex; flex-direction: column;
            align-items: center; gap: 10px; color: var(--accent); opacity: 0.5;
        }
        .course-hero__image--placeholder i { font-size: 40px; }
        .course-hero__image--placeholder span { font-size: 12px; font-weight: 600; }
        .course-hero__content {
            flex: 1; padding: 32px;
            display: flex; flex-direction: column; justify-content: center;
        }
        .course-hero__badge {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 11px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1px; color: var(--success);
            background: var(--success-bg); padding: 5px 12px;
            border-radius: 20px; width: fit-content; margin-bottom: 14px;
        }
        .course-hero__badge i { font-size: 9px; }
        .course-hero__title {
            font-size: 26px; font-weight: 800; line-height: 1.3;
            letter-spacing: -0.5px; margin-bottom: 12px;
        }
        .course-hero__desc {
            font-size: 14px; color: var(--text-body); line-height: 1.7;
            margin-bottom: 20px; max-width: 560px;
        }
        .course-hero__meta {
            display: flex; flex-wrap: wrap; gap: 20px; margin-bottom: 24px;
        }
        .meta-item {
            display: flex; align-items: center; gap: 8px;
            font-size: 13px; color: var(--text-muted);
        }
        .meta-item i { font-size: 13px; color: var(--accent); width: 16px; text-align: center; }
        .meta-item strong { color: var(--text-dark); font-weight: 600; }
        .course-hero__actions { display: flex; gap: 10px; flex-wrap: wrap; }

        /* ========== STATS ========== */
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }
        .stat-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 22px 24px;
            box-shadow: var(--shadow);
            display: flex; align-items: center; gap: 16px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .stat-icon {
            width: 50px; height: 50px; border-radius: 12px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center; font-size: 19px;
        }
        .stat-icon--purple { background: var(--accent-light); color: var(--accent); }
        .stat-icon--green { background: #ecfdf5; color: var(--success); }
        .stat-icon--blue { background: var(--info-bg); color: var(--info); }
        .stat-value { font-size: 28px; font-weight: 800; line-height: 1; }
        .stat-label { font-size: 12px; color: var(--text-muted); font-weight: 500; margin-top: 4px; }

        /* ========== CARDS ========== */
        .form-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); box-shadow: var(--shadow);
            overflow: hidden; margin-bottom: 24px;
            animation: fadeUp 0.5s ease 0.1s both;
        }
        .form-card-header {
            padding: 20px 28px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .form-card-header-left { display: flex; align-items: center; gap: 12px; }
        .form-card-header-icon {
            width: 38px; height: 38px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center; font-size: 15px;
        }
        .form-card-header-icon--purple { background: var(--accent-light); color: var(--accent); }
        .form-card-header-icon--green { background: #ecfdf5; color: var(--success); }
        .form-card-header-icon--blue { background: var(--info-bg); color: var(--info); }
        .form-card-header-icon--red { background: var(--error-bg); color: var(--error); }
        .form-card-header h2 { font-size: 16px; font-weight: 700; }
        .form-card-header p { font-size: 12px; color: var(--text-muted); margin-top: 2px; }
        .form-card-body { padding: 28px; }

        /* ========== TABS ========== */
        .tabs {
            display: flex; gap: 4px; padding: 4px;
            background: var(--bg); border-radius: var(--radius-sm);
            margin-bottom: 24px;
        }
        .tab-btn {
            flex: 1; padding: 11px 20px; border: none;
            background: transparent; border-radius: 8px;
            font-family: inherit; font-size: 13.5px; font-weight: 600;
            color: var(--text-muted); cursor: pointer;
            transition: all 0.25s ease;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .tab-btn:hover { color: var(--text-body); }
        .tab-btn.active { background: var(--bg-card); color: var(--text-dark); box-shadow: 0 1px 3px rgba(0,0,0,0.06); }
        .tab-btn i { font-size: 14px; }
        .tab-content { display: none; animation: fadeIn 0.3s ease; }
        .tab-content.active { display: block; }
        .tab-badge {
            background: var(--accent); color: #fff;
            font-size: 10px; font-weight: 700; padding: 1px 7px;
            border-radius: 6px; min-width: 18px; text-align: center;
        }
        .tab-btn.active .tab-badge { background: var(--accent); }

        /* ========== ALERTS ========== */
        .alert {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 14px 18px; border-radius: var(--radius-sm);
            margin-bottom: 20px; font-size: 13.5px; font-weight: 500;
            animation: alertSlide 0.4s ease-out; line-height: 1.5;
        }
        .alert i { font-size: 18px; flex-shrink: 0; margin-top: 1px; }
        .alert--success { background: var(--success-bg); border: 1px solid #a7f3d0; color: #065f46; }
        .alert--error { background: var(--error-bg); border: 1px solid #fecaca; color: #991b1b; }
        .alert--info { background: var(--info-bg); border: 1px solid var(--info-border); color: #1e40af; }
        .alert__close {
            margin-left: auto; background: none; border: none;
            color: inherit; opacity: 0.4; cursor: pointer; padding: 2px;
            font-size: 13px; transition: opacity 0.2s; flex-shrink: 0;
        }
        .alert__close:hover { opacity: 0.8; }

        /* ========== TABLE ========== */
        .table-responsive { width: 100%; overflow-x: auto; }
        .custom-table { width: 100%; border-collapse: collapse; font-size: 14px; text-align: left; }
        .custom-table th {
            background: #f8fafc; color: var(--text-body);
            font-weight: 600; font-size: 11.5px; text-transform: uppercase;
            letter-spacing: 0.5px; padding: 14px 16px;
            border-bottom: 1px solid var(--border);
        }
        .custom-table td {
            padding: 14px 16px; border-bottom: 1px solid #f1f5f9;
            color: var(--text-dark); vertical-align: middle;
        }
        .custom-table tr:last-child td { border-bottom: none; }
        .custom-table tr:hover td { background-color: #fcfcfe; }

        .student-info { display: flex; align-items: center; gap: 12px; }
        .student-avatar {
            width: 38px; height: 38px; border-radius: 10px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; font-weight: 700; color: #fff;
        }
        .student-name { font-size: 13.5px; font-weight: 600; }
        .student-email { font-size: 12px; color: var(--text-muted); }

        .pdf-info { display: flex; align-items: center; gap: 12px; }
        .pdf-icon {
            width: 40px; height: 40px; border-radius: 8px; flex-shrink: 0;
            background: #fef2f2; color: var(--error);
            display: flex; align-items: center; justify-content: center; font-size: 16px;
        }
        .pdf-name { font-size: 13.5px; font-weight: 600; }
        .pdf-size { font-size: 12px; color: var(--text-muted); }

        .action-btns { display: flex; gap: 6px; }
        .action-btn {
            width: 32px; height: 32px; border-radius: 7px;
            display: flex; align-items: center; justify-content: center;
            border: 1px solid var(--border); background: #fff;
            color: var(--text-muted); cursor: pointer; transition: 0.2s;
            text-decoration: none; font-size: 13px;
        }
        .action-btn:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-light); }
        .action-btn.delete:hover { border-color: var(--error); color: var(--error); background: var(--error-bg); }
        .action-btn.download:hover { border-color: var(--success); color: var(--success); background: var(--success-bg); }

        .empty-state { text-align: center; padding: 48px 20px; color: var(--text-muted); }
        .empty-state i { font-size: 32px; margin-bottom: 12px; display: block; opacity: 0.4; }
        .empty-state p { font-size: 14px; margin-bottom: 16px; }

        /* ========== BUTTONS ========== */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            font-size: 14px; font-weight: 600; padding: 13px 26px;
            border-radius: var(--radius-sm); border: none; cursor: pointer;
            transition: 0.2s; text-decoration: none; font-family: inherit;
            position: relative; overflow: hidden;
        }
        .btn--primary { background: var(--accent); color: #fff; box-shadow: 0 4px 12px rgba(99,102,241,0.25); }
        .btn--primary:hover { background: var(--accent-hover); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(99,102,241,0.3); }
        .btn--success { background: var(--success); color: #fff; box-shadow: 0 4px 12px rgba(16,185,129,0.25); }
        .btn--success:hover { background: #059669; transform: translateY(-1px); }
        .btn--ghost { background: #fff; color: var(--text-body); border: 1.5px solid var(--border); }
        .btn--ghost:hover { border-color: #cbd5e1; background: #f8fafc; }
        .btn--danger { background: var(--error); color: #fff; box-shadow: 0 4px 12px rgba(239,68,68,0.25); }
        .btn--danger:hover { background: #dc2626; transform: translateY(-1px); }
        .btn-sm { padding: 9px 16px; font-size: 13px; }

        /* ========== INFO GRID (Overview Tab) ========== */
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .info-item {
            padding: 18px 20px; background: var(--bg);
            border-radius: var(--radius-sm); border: 1px solid var(--border);
        }
        .info-item__label {
            font-size: 11px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.8px; color: var(--text-muted); margin-bottom: 6px;
        }
        .info-item__value { font-size: 15px; font-weight: 600; color: var(--text-dark); }
        .info-item--full { grid-column: 1 / -1; }
        .info-item__value--desc { font-weight: 400; font-size: 14px; color: var(--text-body); line-height: 1.7; }

        /* ========== DELETE MODAL ========== */
        .modal-overlay {
            display: none; position: fixed; inset: 0; z-index: 1000;
            background: rgba(0,0,0,0.5); backdrop-filter: blur(4px);
            align-items: center; justify-content: center;
            animation: fadeIn 0.2s ease;
        }
        .modal-overlay.open { display: flex; }
        .modal-box {
            background: var(--bg-card); border-radius: var(--radius);
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            width: 420px; max-width: 90vw; overflow: hidden;
            animation: modalSlide 0.3s ease;
        }
        .modal-header { padding: 28px 28px 0; text-align: center; }
        .modal-icon {
            width: 56px; height: 56px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 24px; margin-bottom: 16px;
        }
        .modal-icon--danger { background: var(--error-bg); color: var(--error); }
        .modal-icon--warning { background: var(--warning-bg); color: var(--warning); }
        .modal-title { font-size: 18px; font-weight: 700; margin-bottom: 8px; }
        .modal-desc { font-size: 14px; color: var(--text-body); line-height: 1.6; }
        .modal-desc strong { color: var(--text-dark); }
        .modal-footer { padding: 20px 28px 28px; display: flex; gap: 10px; }
        .modal-footer .btn { flex: 1; }

        /* ========== TOAST ========== */
        .toast-container {
            position: fixed; top: 24px; right: 24px; z-index: 2000;
            display: flex; flex-direction: column; gap: 10px;
        }
        .toast {
            display: flex; align-items: center; gap: 12px;
            padding: 14px 20px; border-radius: var(--radius-sm);
            background: var(--bg-card); border: 1px solid var(--border);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
            font-size: 13.5px; font-weight: 500;
            animation: toastIn 0.4s ease; min-width: 280px; max-width: 400px;
        }
        .toast--success { border-left: 4px solid var(--success); }
        .toast--success i { color: var(--success); }
        .toast--error { border-left: 4px solid var(--error); }
        .toast--error i { color: var(--error); }
        .toast i { font-size: 18px; flex-shrink: 0; }
        .toast__msg { flex: 1; line-height: 1.4; }
        .toast__close {
            background: none; border: none; color: var(--text-muted);
            cursor: pointer; padding: 4px; font-size: 12px; transition: color 0.2s;
        }
        .toast__close:hover { color: var(--text-dark); }
        .toast.removing { animation: toastOut 0.3s ease forwards; }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 1024px) {
            .course-hero__inner { flex-direction: column; }
            .course-hero__image { width: 100%; min-height: 180px; }
            .info-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0; padding: 20px 16px 40px; }
            .mobile-toggle { display: flex; }
            .form-card-header { flex-direction: column; align-items: flex-start; gap: 10px; }
            .page-top { flex-direction: column; align-items: flex-start; gap: 10px; }
            .stats-row { grid-template-columns: 1fr; }
            .tabs { flex-direction: column; }
            .course-hero__title { font-size: 20px; }
            .modal-footer { flex-direction: column-reverse; }
        }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes alertSlide { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes modalSlide { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        @keyframes toastIn { from { opacity: 0; transform: translateX(40px); } to { opacity: 1; transform: translateX(0); } }
        @keyframes toastOut { to { opacity: 0; transform: translateX(40px); } }
    </style>
</head>
<body>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- Delete Course Modal -->
    <div class="modal-overlay" id="deleteCourseModal">
        <div class="modal-box">
            <div class="modal-header">
                <div class="modal-icon modal-icon--danger">
                    <i class="fas fa-trash-can"></i>
                </div>
                <div class="modal-title">Delete This Course?</div>
                <div class="modal-desc">
                    This will permanently delete <strong><?= htmlspecialchars($course['title']) ?></strong>,
                    all its materials (<?= $totalPdfs ?> PDFs), and unenroll
                    <strong><?= $totalEnrolled ?> students</strong>. This cannot be undone.
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn--ghost" onclick="closeModal('deleteCourseModal')">Cancel</button>
                <a href="course_details.php?id=<?= $courseId ?>&delete_course=confirm" class="btn btn--danger">
                    <i class="fas fa-trash"></i> Yes, Delete
                </a>
            </div>
        </div>
    </div>

    <!-- Remove Student Modal -->
    <div class="modal-overlay" id="removeStudentModal">
        <div class="modal-box">
            <div class="modal-header">
                <div class="modal-icon modal-icon--warning">
                    <i class="fas fa-user-minus"></i>
                </div>
                <div class="modal-title">Remove Student?</div>
                <div class="modal-desc" id="removeStudentDesc">
                    This student will be unenrolled from this course.
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn--ghost" onclick="closeModal('removeStudentModal')">Cancel</button>
                <a href="#" class="btn btn--danger" id="removeStudentConfirm">
                    <i class="fas fa-user-minus"></i> Remove
                </a>
            </div>
        </div>
    </div>

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <div class="layout" style="display:flex;">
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
                <a href="dashboard.php" class="nav-link"><i class="fas fa-th-large"></i> Dashboard</a>
                <div class="nav-label">Content</div>
                <a href="add_course.php" class="nav-link active"><i class="fas fa-graduation-cap"></i> Courses</a>
                <a href="upload_pdf.php" class="nav-link"><i class="fas fa-file-arrow-up"></i> Upload PDF</a>
                <div class="nav-label">Marketing</div>
                <a href="email_marketing.php" class="nav-link"><i class="fas fa-envelope-open-text"></i> Email Marketing</a>
                <div class="nav-label">Management</div>
                <a href="manage_students.php" class="nav-link">
                    <i class="fas fa-users"></i> Students
                    <span class="nav-badge"><?= $totalStudents ?></span>
                </a>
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
            <div class="page-top">
                <div class="page-top-left">
                    <button class="mobile-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                    <div class="page-title">
                        <div class="breadcrumb">
                            <a href="dashboard.php">Dashboard</a>
                            <i class="fas fa-chevron-right"></i>
                            <a href="add_course.php">Courses</a>
                            <i class="fas fa-chevron-right"></i>
                            <span>Course Details</span>
                        </div>
                        <h1>Course Details</h1>
                        <p>View and manage course information, materials, and students</p>
                    </div>
                </div>
                <a href="add_course.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> All Courses
                </a>
            </div>

            <!-- Course Hero -->
            <div class="course-hero">
                <div class="course-hero__inner">
                    <div class="course-hero__image">
                        <?php if(!empty($course['image'])): ?>
                            <img src="../assets/uploads/<?= $course['image'] ?>" alt="<?= htmlspecialchars($course['title']) ?>">
                        <?php else: ?>
                            <div class="course-hero__image--placeholder">
                                <i class="fas fa-image"></i>
                                <span>No Image</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="course-hero__content">
                        <div class="course-hero__badge">
                            <i class="fas fa-circle"></i> Active Course
                        </div>
                        <h2 class="course-hero__title"><?= htmlspecialchars($course['title']) ?></h2>
                        <p class="course-hero__desc">
                            <?= htmlspecialchars($course['description']) ?>
                        </p>
                        <div class="course-hero__meta">
                            <div class="meta-item">
                                <i class="fas fa-calendar"></i>
                                Created: <strong><?= date('M d, Y', strtotime($course['created_at'])) ?></strong>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-user-pen"></i>
                                By: <strong><?= htmlspecialchars($course['creator_name'] ?? 'Admin') ?></strong>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-hashtag"></i>
                                ID: <strong>#<?= $course['id'] ?></strong>
                            </div>
                        </div>
                        <div class="course-hero__actions">
                            <a href="edit_course.php?id=<?= $course['id'] ?>" class="btn btn--primary btn-sm">
                                <i class="fas fa-pen"></i> Edit Course
                            </a>
                            <button class="btn btn--danger btn-sm" onclick="openModal('deleteCourseModal')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-icon stat-icon--purple"><i class="fas fa-users"></i></div>
                    <div>
                        <div class="stat-value"><?= $totalEnrolled ?></div>
                        <div class="stat-label">Enrolled Students</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon stat-icon--red"><i class="fas fa-file-pdf"></i></div>
                    <div>
                        <div class="stat-value"><?= $totalPdfs ?></div>
                        <div class="stat-label">PDF Materials</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon stat-icon--green"><i class="fas fa-clock"></i></div>
                    <div>
                        <div class="stat-value"><?= date('M d', strtotime($course['created_at'])) ?></div>
                        <div class="stat-label">Date Created</div>
                    </div>
                </div>
            </div>

            <!-- Tabs Card -->
            <div class="form-card">
                <div class="form-card-body" style="padding-bottom:8px;">
                    <!-- Tabs -->
                    <div class="tabs">
                        <button class="tab-btn <?= $activeTab === 'overview' ? 'active' : '' ?>" onclick="switchTab('overview')">
                            <i class="fas fa-circle-info"></i> Overview
                        </button>
                        <button class="tab-btn <?= $activeTab === 'materials' ? 'active' : '' ?>" onclick="switchTab('materials')">
                            <i class="fas fa-file-pdf"></i> Materials
                            <span class="tab-badge"><?= $totalPdfs ?></span>
                        </button>
                        <button class="tab-btn <?= $activeTab === 'students' ? 'active' : '' ?>" onclick="switchTab('students')">
                            <i class="fas fa-users"></i> Students
                            <span class="tab-badge"><?= $totalEnrolled ?></span>
                        </button>
                    </div>
                </div>

                <!-- ===== TAB: Overview ===== -->
                <div class="tab-content <?= $activeTab === 'overview' ? 'active' : '' ?>" id="tab-overview">
                    <div class="form-card-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-item__label">Course Title</div>
                                <div class="info-item__value"><?= htmlspecialchars($course['title']) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item__label">Course ID</div>
                                <div class="info-item__value">#<?= $course['id'] ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item__label">Created By</div>
                                <div class="info-item__value"><?= htmlspecialchars($course['creator_name'] ?? 'Admin') ?> (ID: <?= $course['created_by'] ?>)</div>
                            </div>
                            <div class="info-item">
                                <div class="info-item__label">Created At</div>
                                <div class="info-item__value"><?= date('F d, Y \a\t h:i A', strtotime($course['created_at'])) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item__label">Total Materials</div>
                                <div class="info-item__value"><?= $totalPdfs ?> PDF file<?= $totalPdfs !== 1 ? 's' : '' ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item__label">Total Enrolled</div>
                                <div class="info-item__value"><?= $totalEnrolled ?> student<?= $totalEnrolled !== 1 ? 's' : '' ?></div>
                            </div>
                            <div class="info-item info-item--full">
                                <div class="info-item__label">Description</div>
                                <div class="info-item__value info-item__value--desc"><?= nl2br(htmlspecialchars($course['description'])) ?></div>
                            </div>
                            <?php if(!empty($course['image'])): ?>
                            <div class="info-item info-item--full">
                                <div class="info-item__label">Course Image</div>
                                <div style="margin-top:8px;">
                                    <img src="../assets/uploads/<?= $course['image'] ?>" style="max-height:200px; border-radius:10px; border:1px solid var(--border);" alt="Course Image">
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- ===== TAB: Materials ===== -->
                <div class="tab-content <?= $activeTab === 'materials' ? 'active' : '' ?>" id="tab-materials">
                    <div class="form-card-body" style="padding-top:0;">
                        <?php if(isset($_GET['pdf_deleted'])): ?>
                        <div class="alert alert--success" style="margin-top:20px;">
                            <i class="fas fa-check-circle"></i>
                            <span>PDF deleted successfully.</span>
                            <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                        </div>
                        <?php endif; ?>

                        <?php if(count($pdfs) > 0): ?>
                        <div class="table-responsive">
                            <table class="custom-table">
                                <thead>
                                    <tr>
                                        <th>File</th>
                                        <th>Uploaded</th>
                                        <th style="text-align:right;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        $avatarColors = [
                                            'linear-gradient(135deg, #ef4444, #f87171)',
                                            'linear-gradient(135deg, #f59e0b, #fbbf24)',
                                            'linear-gradient(135deg, #6366f1, #818cf8)',
                                        ];
                                    ?>
                                    <?php foreach($pdfs as $i => $pdf): ?>
                                    <tr>
                                        <td>
                                            <div class="pdf-info">
                                                <div class="pdf-icon" style="background:<?= $avatarColors[$i % 3] ?>20; color:<?= $avatarColors[$i % 3] == 'linear-gradient(135deg, #ef4444, #f87171)' ? '#ef4444' : ($avatarColors[$i % 3] == 'linear-gradient(135deg, #f59e0b, #fbbf24)' ? '#f59e0b' : '#6366f1') ?>;">
                                                    <i class="fas fa-file-pdf"></i>
                                                </div>
                                                <div>
                                                    <div class="pdf-name"><?= htmlspecialchars($pdf['title'] ?: $pdf['file_name']) ?></div>
                                                    <div class="pdf-size"><?= htmlspecialchars($pdf['file_name']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span style="font-size:13px; color:var(--text-body);"><?= date('M d, Y', strtotime($pdf['created_at'])) ?></span></td>
                                        <td style="text-align:right;">
                                            <div class="action-btns" style="justify-content:flex-end;">
                                                <a href="../assets/pdfs/<?= $pdf['file_name'] ?>" target="_blank" class="action-btn download" title="Download"><i class="fas fa-download"></i></a>
                                                <a href="course_details.php?id=<?= $courseId ?>&tab=materials&delete_pdf=<?= $pdf['id'] ?>" class="action-btn delete" title="Delete" onclick="return confirm('Delete this PDF?');"><i class="fas fa-trash"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-file-circle-plus"></i>
                            <p>No PDF materials uploaded yet</p>
                            <a href="upload_pdf.php?course_id=<?= $courseId ?>" class="btn btn--primary btn-sm">
                                <i class="fas fa-plus"></i> Upload PDF
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ===== TAB: Students ===== -->
                <div class="tab-content <?= $activeTab === 'students' ? 'active' : '' ?>" id="tab-students">
                    <div class="form-card-body" style="padding-top:0;">
                        <?php if(isset($_GET['student_removed'])): ?>
                        <div class="alert alert--success" style="margin-top:20px;">
                            <i class="fas fa-check-circle"></i>
                            <span>Student removed from course.</span>
                            <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                        </div>
                        <?php endif; ?>

                        <?php if(count($students) > 0): ?>
                        <div class="table-responsive">
                            <table class="custom-table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Email</th>
                                        <th>Enrolled On</th>
                                        <th style="text-align:right;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        $stuColors = [
                                            'linear-gradient(135deg, #6366f1, #818cf8)',
                                            'linear-gradient(135deg, #06b6d4, #22d3ee)',
                                            'linear-gradient(135deg, #10b981, #34d399)',
                                            'linear-gradient(135deg, #f59e0b, #fbbf24)',
                                            'linear-gradient(135deg, #ef4444, #f87171)',
                                            'linear-gradient(135deg, #8b5cf6, #a78bfa)',
                                            'linear-gradient(135deg, #ec4899, #f472b6)',
                                        ];
                                    ?>
                                    <?php foreach($students as $i => $stu): ?>
                                    <tr>
                                        <td>
                                            <div class="student-info">
                                                <div class="student-avatar" style="background:<?= $stuColors[$i % count($stuColors)] ?>;">
                                                    <?= strtoupper(substr($stu['name'] ?? $stu['email'], 0, 1)) ?>
                                                </div>
                                                <div class="student-name"><?= htmlspecialchars($stu['name'] ?? 'Unknown') ?></div>
                                            </div>
                                        </td>
                                        <td><span style="font-size:13px; color:var(--text-body);"><?= htmlspecialchars($stu['email']) ?></span></td>
                                        <td><span style="font-size:13px; color:var(--text-body);"><?= date('M d, Y', strtotime($stu['enrolled_at'])) ?></span></td>
                                        <td style="text-align:right;">
                                            <div class="action-btns" style="justify-content:flex-end;">
                                                <button class="action-btn delete" title="Remove Student" onclick="confirmRemoveStudent(<?= $stu['id'] ?>, '<?= htmlspecialchars(addslashes($stu['name'] ?? $stu['email'])) ?>')">
                                                    <i class="fas fa-user-minus"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-user-group"></i>
                            <p>No students enrolled in this course yet</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        // --- Tab Switching ---
        function switchTab(tab) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));

            const tabs = document.querySelectorAll('.tab-btn');
            if (tab === 'overview') { tabs[0].classList.add('active'); document.getElementById('tab-overview').classList.add('active'); }
            else if (tab === 'materials') { tabs[1].classList.add('active'); document.getElementById('tab-materials').classList.add('active'); }
            else if (tab === 'students') { tabs[2].classList.add('active'); document.getElementById('tab-students').classList.add('active'); }

            // Update URL without reload
            const url = new URL(window.location);
            url.searchParams.set('tab', tab);
            history.replaceState(null, '', url);
        }

        // --- Modals ---
        function openModal(id) {
            document.getElementById(id).classList.add('open');
        }
        function closeModal(id) {
            document.getElementById(id).classList.remove('open');
        }

        // Close modal on overlay click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) this.classList.remove('open');
            });
        });

        // Close modal on Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
            }
        });

        // --- Remove Student ---
        function confirmRemoveStudent(studentId, studentName) {
            document.getElementById('removeStudentDesc').innerHTML =
                `This will unenroll <strong>${studentName}</strong> from this course.`;
            document.getElementById('removeStudentConfirm').href =
                `course_details.php?id=<?= $courseId ?>&tab=students&remove_student=${studentId}`;
            openModal('removeStudentModal');
        }

        // --- Toast ---
        function showToast(type, message) {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast toast--${type}`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span class="toast__msg">${message}</span>
                <button class="toast__close" onclick="removeToast(this.parentElement)"><i class="fas fa-times"></i></button>
            `;
            container.appendChild(toast);
            setTimeout(() => removeToast(toast), 5000);
        }

        function removeToast(toast) {
            if (!toast || toast.classList.contains('removing')) return;
            toast.classList.add('removing');
            setTimeout(() => toast.remove(), 300);
        }

        // --- Mobile Sidebar ---
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('open');
        }
        function closeSidebar() {
            document.getElementById('sidebar').classList.remove('open');
            document.getElementById('sidebarOverlay').classList.remove('open');
        }
    </script>
</body>
</html>