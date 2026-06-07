<?php
require_once '../Backend/includes/config.php';
require_once '../Backend/includes/functions.php';

// --- Student must be logged in ---
requireLogin();

// --- FETCH CURRENT USER INFO from database ---
 $currentUser = null;
try {
    $userStmt = $pdo->prepare("SELECT id, name, email FROM users WHERE id = ?");
    $userStmt->execute([$_SESSION['user_id']]);
    $currentUser = $userStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fallback: agar DB se na aaye toh session se le lo
 $studentName  = $currentUser['name']  ?? $_SESSION['name']  ?? 'Student';
 $studentEmail = $currentUser['email'] ?? $_SESSION['email'] ?? '';
 $studentInitial = strtoupper(substr($studentName, 0, 1));

// --- GET COURSE ID ---
 $courseId = intval($_GET['id'] ?? 0);
if ($courseId <= 0) {
    header('Location: courses.php');
    exit;
}

// --- FETCH COURSE ---
 $stmt = $pdo->prepare("SELECT c.*, u.name as creator_name FROM courses c LEFT JOIN users u ON c.created_by = u.id WHERE c.id = ?");
 $stmt->execute([$courseId]);
 $course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: courses.php');
    exit;
}

// --- CHECK IF ENROLLMENTS TABLE EXISTS, THEN CHECK ENROLLMENT ---
 $isEnrolled = false;
 $enrollment = null;
 $enrollSuccess = false;
 $totalEnrolled = 0;

try {
    $checkEnroll = $pdo->prepare("SELECT id, enrolled_at FROM enrollments WHERE course_id = ? AND user_id = ?");
    $checkEnroll->execute([$courseId, $_SESSION['user_id']]);
    $enrollment = $checkEnroll->fetch(PDO::FETCH_ASSOC);
    $isEnrolled = !!$enrollment;

    $enrolledCount = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE course_id = ?");
    $enrolledCount->execute([$courseId]);
    $totalEnrolled = $enrolledCount->fetchColumn();
} catch (PDOException $e) {}

// --- HANDLE ENROLL ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll'])) {
    if (!$isEnrolled) {
        try {
            $ins = $pdo->prepare("INSERT INTO enrollments (course_id, user_id) VALUES (?, ?)");
            $ins->execute([$courseId, $_SESSION['user_id']]);
            $isEnrolled = true;
            $enrollSuccess = true;
            $checkEnroll->execute([$courseId, $_SESSION['user_id']]);
            $enrollment = $checkEnroll->fetch(PDO::FETCH_ASSOC);

            $enrolledCount = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE course_id = ?");
            $enrolledCount->execute([$courseId]);
            $totalEnrolled = $enrolledCount->fetchColumn();
        } catch (PDOException $e) {}
    }
}

// --- HANDLE UNENROLL ---
if (isset($_GET['unenroll']) && $isEnrolled) {
    try {
        $pdo->prepare("DELETE FROM enrollments WHERE course_id = ? AND user_id = ?")->execute([$courseId, $_SESSION['user_id']]);
    } catch (PDOException $e) {}
    header("Location: course-details.php?id=$courseId&unenrolled=1");
    exit;
}

// --- FETCH PDFS (safe — table might not exist) ---
 $pdfs = [];
 $totalPdfs = 0;

try {
    $pdfsStmt = $pdo->prepare("SELECT * FROM pdfs WHERE course_id = ? ORDER BY id DESC");
    $pdfsStmt->execute([$courseId]);
    $pdfs = $pdfsStmt->fetchAll(PDO::FETCH_ASSOC);

    $pdfCount = $pdo->prepare("SELECT COUNT(*) FROM pdfs WHERE course_id = ?");
    $pdfCount->execute([$courseId]);
    $totalPdfs = $pdfCount->fetchColumn();
} catch (PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($course['title']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg: #f4f5fa;
            --bg-card: #ffffff;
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
            --warning: #f59e0b;
            --warning-bg: #fffbeb;
            --info: #3b82f6;
            --info-bg: #eff6ff;
            --info-border: #bfdbfe;
            --shadow: 0 1px 3px rgba(0,0,0,0.04), 0 4px 12px rgba(0,0,0,0.03);
            --shadow-lg: 0 8px 30px rgba(0,0,0,0.08);
            --radius: 16px;
            --radius-sm: 10px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text-dark);
            min-height: 100vh;
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

        /* ========== NAVBAR ========== */
        .navbar {
            position: sticky; top: 0; z-index: 100;
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            padding: 0 32px; height: 64px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .navbar-left { display: flex; align-items: center; gap: 24px; }
        .navbar-logo {
            display: flex; align-items: center; gap: 10px;
            text-decoration: none; color: var(--text-dark);
        }
        .navbar-logo-icon {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, var(--accent), #818cf8);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 800; font-size: 15px;
            box-shadow: 0 3px 10px rgba(99,102,241,0.3);
        }
        .navbar-logo span { font-size: 17px; font-weight: 700; }
        .navbar-links { display: flex; gap: 4px; }
        .navbar-link {
            padding: 8px 16px; border-radius: 8px;
            font-size: 13.5px; font-weight: 500;
            color: var(--text-body); text-decoration: none;
            transition: all 0.2s;
        }
        .navbar-link:hover { color: var(--text-dark); background: var(--bg); }
        .navbar-link.active { color: var(--accent); background: var(--accent-light); font-weight: 600; }
        .navbar-right { display: flex; align-items: center; gap: 14px; }

        /* --- User Dropdown --- */
        .user-dropdown { position: relative; }
        .user-dropdown__trigger {
            display: flex; align-items: center; gap: 10px;
            padding: 5px 14px 5px 5px; border-radius: 50px;
            background: var(--bg); border: 1px solid var(--border);
            cursor: pointer; transition: all 0.2s;
            text-decoration: none; color: var(--text-dark);
        }
        .user-dropdown__trigger:hover { border-color: var(--accent); background: var(--accent-light); }
        .user-dropdown__avatar {
            width: 34px; height: 34px; border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #818cf8);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 700; font-size: 13px; flex-shrink: 0;
        }
        .user-dropdown__info { text-align: left; }
        .user-dropdown__name { font-size: 13px; font-weight: 600; line-height: 1.2; }
        .user-dropdown__role { font-size: 10.5px; color: var(--text-muted); font-weight: 500; text-transform: capitalize; }
        .user-dropdown__arrow {
            font-size: 10px; color: var(--text-muted);
            margin-left: 4px; transition: transform 0.2s;
        }
        .user-dropdown.open .user-dropdown__arrow { transform: rotate(180deg); }

        .user-dropdown__menu {
            position: absolute; top: calc(100% + 8px); right: 0;
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-sm); box-shadow: var(--shadow-lg);
            min-width: 200px; padding: 6px;
            opacity: 0; visibility: hidden;
            transform: translateY(-8px) scale(0.97);
            transition: all 0.2s ease;
        }
        .user-dropdown.open .user-dropdown__menu {
            opacity: 1; visibility: visible;
            transform: translateY(0) scale(1);
        }
        .dropdown-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px; border-radius: 8px;
            font-size: 13.5px; font-weight: 500;
            color: var(--text-body); text-decoration: none;
            transition: all 0.15s; cursor: pointer;
        }
        .dropdown-item:hover { background: var(--bg); color: var(--text-dark); }
        .dropdown-item i { width: 18px; text-align: center; font-size: 14px; }
        .dropdown-item--danger { color: var(--error); }
        .dropdown-item--danger:hover { background: var(--error-bg); color: var(--error); }
        .dropdown-divider { height: 1px; background: var(--border); margin: 4px 8px; }

        .mobile-menu-btn {
            display: none; width: 40px; height: 40px; border-radius: 8px;
            border: 1px solid var(--border); background: var(--bg-card);
            color: var(--text-body); align-items: center; justify-content: center;
            cursor: pointer; font-size: 18px;
        }

        /* ========== MAIN ========== */
        .page-content { max-width: 960px; margin: 0 auto; padding: 32px 24px 80px; }

        /* ========== BREADCRUMB ========== */
        .breadcrumb {
            display: flex; align-items: center; gap: 8px;
            font-size: 13px; color: var(--text-muted); margin-bottom: 24px;
        }
        .breadcrumb a { color: var(--accent); text-decoration: none; font-weight: 500; }
        .breadcrumb a:hover { text-decoration: underline; }
        .breadcrumb i { font-size: 9px; }

        /* ========== WELCOME BAR ========== */
        .welcome-bar {
            display: flex; align-items: center; gap: 14px;
            padding: 16px 20px; background: var(--accent-light);
            border: 1px solid #c7d2fe; border-radius: var(--radius-sm);
            margin-bottom: 24px; animation: fadeUp 0.4s ease;
        }
        .welcome-bar__avatar {
            width: 42px; height: 42px; border-radius: 50%; flex-shrink: 0;
            background: linear-gradient(135deg, var(--accent), #818cf8);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 700; font-size: 16px;
        }
        .welcome-bar__text { font-size: 14px; color: #3730a3; }
        .welcome-bar__text strong { font-weight: 700; }

        /* ========== HERO ========== */
        .course-hero {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); box-shadow: var(--shadow-lg);
            overflow: hidden; margin-bottom: 24px;
            animation: fadeUp 0.5s ease 0.05s both;
        }
        .hero-banner {
            width: 100%; height: 280px; position: relative;
            background: linear-gradient(135deg, #e0e7ff, #c7d2fe, #ddd6fe);
            overflow: hidden;
        }
        .hero-banner img { width: 100%; height: 100%; object-fit: cover; }
        .hero-banner--empty {
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            color: var(--accent); opacity: 0.35; gap: 10px; height: 100%;
        }
        .hero-banner--empty i { font-size: 52px; }
        .hero-banner--empty span { font-size: 13px; font-weight: 600; }
        .hero-body { padding: 32px; }
        .hero-badge {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 11px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.8px; padding: 5px 14px;
            border-radius: 20px; width: fit-content; margin-bottom: 16px;
        }
        .hero-badge--active { color: var(--success); background: var(--success-bg); }
        .hero-badge--enrolled { color: var(--accent); background: var(--accent-light); }
        .hero-badge i { font-size: 8px; }
        .hero-title { font-size: 28px; font-weight: 800; line-height: 1.3; letter-spacing: -0.5px; margin-bottom: 14px; }
        .hero-desc { font-size: 15px; color: var(--text-body); line-height: 1.8; margin-bottom: 24px; max-width: 640px; }
        .hero-meta {
            display: flex; flex-wrap: wrap; gap: 24px; margin-bottom: 28px;
            padding-bottom: 24px; border-bottom: 1px solid var(--border);
        }
        .meta-chip { display: flex; align-items: center; gap: 8px; font-size: 13.5px; color: var(--text-body); }
        .meta-chip__icon {
            width: 34px; height: 34px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center; font-size: 14px;
        }
        .meta-chip__icon--purple { background: var(--accent-light); color: var(--accent); }
        .meta-chip__icon--green { background: #ecfdf5; color: var(--success); }
        .meta-chip__icon--blue { background: var(--info-bg); color: var(--info); }
        .meta-chip__icon--amber { background: var(--warning-bg); color: var(--warning); }
        .meta-chip strong { font-weight: 600; color: var(--text-dark); }
        .hero-actions { display: flex; gap: 12px; flex-wrap: wrap; }

        /* ========== BUTTONS ========== */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            font-family: inherit; font-size: 14px; font-weight: 600;
            padding: 14px 28px; border-radius: var(--radius-sm);
            border: none; cursor: pointer; transition: all 0.25s;
            text-decoration: none; position: relative; overflow: hidden;
        }
        .btn--success { background: var(--success); color: #fff; box-shadow: 0 4px 14px rgba(16,185,129,0.3); }
        .btn--success:hover { background: #059669; transform: translateY(-2px); }
        .btn--ghost { background: var(--bg-card); color: var(--text-body); border: 1.5px solid var(--border); }
        .btn--ghost:hover { border-color: #cbd5e1; background: #f8fafc; }
        .btn--danger-outline { background: transparent; color: var(--error); border: 1.5px solid #fecaca; }
        .btn--danger-outline:hover { background: var(--error-bg); border-color: #fca5a5; }
        .btn--enrolled { background: var(--success-bg); color: #065f46; border: 1.5px solid var(--success-border); cursor: default; }
        .btn i { font-size: 14px; }
        .btn--loading .btn__text { opacity: 0; }
        .btn--loading .btn__spinner { display: block; }
        .btn__spinner {
            display: none; position: absolute;
            width: 20px; height: 20px;
            border: 2.5px solid rgba(255,255,255,0.3);
            border-top-color: #fff; border-radius: 50%;
            animation: spin 0.6s linear infinite;
        }

        /* ========== STATS ROW ========== */
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }
        .stat-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 22px 20px;
            box-shadow: var(--shadow); text-align: center;
            transition: transform 0.2s;
            animation: fadeUp 0.5s ease 0.1s both;
        }
        .stat-card:hover { transform: translateY(-2px); }
        .stat-card__icon {
            width: 44px; height: 44px; border-radius: 12px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 17px; margin-bottom: 12px;
        }
        .stat-card__icon--purple { background: var(--accent-light); color: var(--accent); }
        .stat-card__icon--green { background: #ecfdf5; color: var(--success); }
        .stat-card__icon--red { background: var(--error-bg); color: var(--error); }
        .stat-card__value { font-size: 26px; font-weight: 800; }
        .stat-card__label { font-size: 12px; color: var(--text-muted); font-weight: 500; margin-top: 2px; }

        /* ========== SECTION CARD ========== */
        .section-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); box-shadow: var(--shadow);
            overflow: hidden; margin-bottom: 24px;
            animation: fadeUp 0.5s ease 0.15s both;
        }
        .section-card__header {
            padding: 22px 28px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .section-card__header-left { display: flex; align-items: center; gap: 12px; }
        .section-card__icon {
            width: 38px; height: 38px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center; font-size: 15px;
        }
        .section-card__icon--red { background: var(--error-bg); color: var(--error); }
        .section-card__title { font-size: 16px; font-weight: 700; }
        .section-card__subtitle { font-size: 12px; color: var(--text-muted); margin-top: 2px; }
        .section-card__badge {
            font-size: 12px; font-weight: 700; padding: 4px 12px;
            border-radius: 20px; background: var(--bg); color: var(--text-body);
        }
        .section-card__body { padding: 8px 0; }

        /* ========== PDF LIST ========== */
        .pdf-item {
            display: flex; align-items: center; gap: 16px;
            padding: 16px 28px; transition: background 0.15s;
            border-bottom: 1px solid #f5f5fa;
        }
        .pdf-item:last-child { border-bottom: none; }
        .pdf-item:hover { background: #fcfcfe; }
        .pdf-item__icon {
            width: 46px; height: 46px; border-radius: 10px; flex-shrink: 0;
            background: var(--error-bg); color: var(--error);
            display: flex; align-items: center; justify-content: center; font-size: 18px;
        }
        .pdf-item__info { flex: 1; min-width: 0; }
        .pdf-item__title { font-size: 14px; font-weight: 600; margin-bottom: 2px; }
        .pdf-item__meta { font-size: 12px; color: var(--text-muted); }
        .pdf-item__btn {
            padding: 9px 18px; border-radius: 8px;
            font-size: 13px; font-weight: 600;
            background: var(--accent-light); color: var(--accent);
            border: none; cursor: pointer; transition: all 0.2s;
            text-decoration: none; display: inline-flex;
            align-items: center; gap: 6px; font-family: inherit; flex-shrink: 0;
        }
        .pdf-item__btn:hover { background: var(--accent); color: #fff; }
        .pdf-item__btn i { font-size: 12px; }

        /* ========== EMPTY STATE ========== */
        .empty-state { text-align: center; padding: 52px 24px; color: var(--text-muted); }
        .empty-state__icon {
            width: 64px; height: 64px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 24px; margin-bottom: 16px;
        }
        .empty-state__icon--red { background: var(--error-bg); color: var(--error); opacity: 0.6; }
        .empty-state p { font-size: 14px; margin-bottom: 4px; }
        .empty-state__hint { font-size: 12px; color: var(--text-muted); opacity: 0.7; }

        /* ========== ALERT ========== */
        .alert {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 14px 20px; border-radius: var(--radius-sm);
            margin-bottom: 24px; font-size: 14px; font-weight: 500;
            animation: alertSlide 0.4s ease-out; line-height: 1.5;
        }
        .alert i { font-size: 18px; flex-shrink: 0; margin-top: 1px; }
        .alert--success { background: var(--success-bg); border: 1px solid var(--success-border); color: #065f46; }
        .alert--info { background: var(--info-bg); border: 1px solid var(--info-border); color: #1e40af; }
        .alert__close {
            margin-left: auto; background: none; border: none;
            color: inherit; opacity: 0.4; cursor: pointer; padding: 2px; font-size: 13px;
        }
        .alert__close:hover { opacity: 0.8; }

        /* ========== MODAL ========== */
        .modal-overlay {
            display: none; position: fixed; inset: 0; z-index: 1000;
            background: rgba(0,0,0,0.5); backdrop-filter: blur(4px);
            align-items: center; justify-content: center;
        }
        .modal-overlay.open { display: flex; animation: fadeIn 0.2s ease; }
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
        .modal-icon--warning { background: var(--warning-bg); color: var(--warning); }
        .modal-title { font-size: 18px; font-weight: 700; margin-bottom: 8px; }
        .modal-desc { font-size: 14px; color: var(--text-body); line-height: 1.6; }
        .modal-desc strong { color: var(--text-dark); }
        .modal-footer { padding: 20px 28px 28px; display: flex; gap: 10px; }
        .modal-footer .btn { flex: 1; }

        /* ========== TOAST ========== */
        .toast-container {
            position: fixed; top: 80px; right: 24px; z-index: 2000;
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
        .toast i { font-size: 18px; flex-shrink: 0; }
        .toast__msg { flex: 1; line-height: 1.4; }
        .toast__close {
            background: none; border: none; color: var(--text-muted);
            cursor: pointer; padding: 4px; font-size: 12px;
        }
        .toast__close:hover { color: var(--text-dark); }
        .toast.removing { animation: toastOut 0.3s ease forwards; }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .navbar { padding: 0 16px; }
            .navbar-links { display: none; }
            .mobile-menu-btn { display: flex; }
            .user-dropdown__info { display: none; }
            .page-content { padding: 20px 16px 60px; }
            .hero-banner { height: 200px; }
            .hero-title { font-size: 22px; }
            .hero-body { padding: 24px 20px; }
            .stats-row { grid-template-columns: 1fr; }
            .pdf-item { padding: 14px 20px; flex-wrap: wrap; }
            .pdf-item__btn { width: 100%; justify-content: center; margin-top: 4px; }
            .hero-actions { flex-direction: column; }
            .hero-actions .btn { width: 100%; }
            .modal-footer { flex-direction: column-reverse; }
        }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes alertSlide { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes modalSlide { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        @keyframes toastIn { from { opacity: 0; transform: translateX(40px); } to { opacity: 1; transform: translateX(0); } }
        @keyframes toastOut { to { opacity: 0; transform: translateX(40px); } }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>

    <div class="toast-container" id="toastContainer"></div>

    <!-- Unenroll Modal -->
    <div class="modal-overlay" id="unenrollModal">
        <div class="modal-box">
            <div class="modal-header">
                <div class="modal-icon modal-icon--warning"><i class="fas fa-door-open"></i></div>
                <div class="modal-title">Leave This Course?</div>
                <div class="modal-desc">
                    You will be unenrolled from <strong><?= htmlspecialchars($course['title']) ?></strong>.
                    You can always enroll again later.
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn--ghost" onclick="closeModal()">Cancel</button>
                <a href="course-details.php?id=<?= $courseId ?>&unenroll=1" class="btn btn--danger-outline" style="border-width:1.5px;">
                    <i class="fas fa-door-open"></i> Yes, Leave
                </a>
            </div>
        </div>
    </div>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="navbar-left">
            <a href="index.php" class="navbar-logo">
                <div class="navbar-logo-icon">L</div>
                <span>Web-Teach</span>
            </a>
            <div class="navbar-links">
                <a href="index.php" class="navbar-link">Home</a>
                <a href="courses.php" class="navbar-link active">Courses</a>
                <a href="my-courses.php" class="navbar-link">My Courses</a>
            </div>
        </div>
        <div class="navbar-right">
            <!-- User Dropdown -->
            <div class="user-dropdown" id="userDropdown">
                <div class="user-dropdown__trigger" onclick="toggleDropdown()">
                    <div class="user-dropdown__avatar"><?= $studentInitial ?></div>
                    <div class="user-dropdown__info">
                        <div class="user-dropdown__name"><?= htmlspecialchars($studentName) ?></div>
                        <div class="user-dropdown__role">Student</div>
                    </div>
                    <i class="fas fa-chevron-down user-dropdown__arrow"></i>
                </div>
                <div class="user-dropdown__menu">
                    <a href="my-courses.php" class="dropdown-item">
                        <i class="fas fa-book-open"></i> My Courses
                    </a>
                    <a href="profile.php" class="dropdown-item">
                        <i class="fas fa-user"></i> My Profile
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="../logout.php" class="dropdown-item dropdown-item--danger">
                        <i class="fas fa-arrow-right-from-bracket"></i> Logout
                    </a>
                </div>
            </div>

            <button class="mobile-menu-btn" onclick="document.querySelector('.navbar-links').style.display = document.querySelector('.navbar-links').style.display === 'flex' ? 'none' : 'flex'">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <div class="page-content">

        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <i class="fas fa-chevron-right"></i>
            <a href="courses.php">Courses</a>
            <i class="fas fa-chevron-right"></i>
            <span><?= htmlspecialchars($course['title']) ?></span>
        </div>

        <?php if(isset($enrollSuccess)): ?>
        <div class="alert alert--success">
            <i class="fas fa-check-circle"></i>
            <span>You have successfully enrolled in this course!</span>
            <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
        </div>
        <?php endif; ?>
        <?php if(isset($_GET['unenrolled'])): ?>
        <div class="alert alert--info">
            <i class="fas fa-circle-info"></i>
            <span>You have left this course.</span>
            <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
        </div>
        <?php endif; ?>

        <!-- Welcome Bar -->
        <div class="welcome-bar">
            <div class="welcome-bar__avatar"><?= $studentInitial ?></div>
            <div class="welcome-bar__text">
                Welcome back, <strong><?= htmlspecialchars($studentName) ?></strong>! Browse course details and materials below.
            </div>
        </div>

        <!-- Hero -->
        <div class="course-hero">
            <div class="hero-banner">
                <?php if(!empty($course['image'])): ?>
                    <img src="../Backend/assets/uploads/<?= $course['image'] ?>" alt="<?= htmlspecialchars($course['title']) ?>">
                <?php else: ?>
                    <div class="hero-banner--empty">
                        <i class="fas fa-image"></i>
                        <span>No Image Available</span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="hero-body">
                <?php if($isEnrolled): ?>
                    <div class="hero-badge hero-badge--enrolled"><i class="fas fa-circle"></i> Enrolled</div>
                <?php else: ?>
                    <div class="hero-badge hero-badge--active"><i class="fas fa-circle"></i> Open for Enrollment</div>
                <?php endif; ?>

                <h1 class="hero-title"><?= htmlspecialchars($course['title']) ?></h1>
                <p class="hero-desc"><?= htmlspecialchars($course['description']) ?></p>

                <div class="hero-meta">
                    <div class="meta-chip">
                        <div class="meta-chip__icon meta-chip__icon--purple"><i class="fas fa-users"></i></div>
                        <div><strong><?= $totalEnrolled ?></strong> enrolled</div>
                    </div>
                    <div class="meta-chip">
                        <div class="meta-chip__icon meta-chip__icon--red"><i class="fas fa-file-pdf"></i></div>
                        <div><strong><?= $totalPdfs ?></strong> materials</div>
                    </div>
                    <div class="meta-chip">
                        <div class="meta-chip__icon meta-chip__icon--blue"><i class="fas fa-calendar"></i></div>
                        <div><?= date('M d, Y', strtotime($course['created_at'])) ?></div>
                    </div>
                    <div class="meta-chip">
                        <div class="meta-chip__icon meta-chip__icon--amber"><i class="fas fa-user-pen"></i></div>
                        <div>By <strong><?= htmlspecialchars($course['creator_name'] ?? 'Admin') ?></strong></div>
                    </div>
                </div>

                <div class="hero-actions">
                    <?php if($isEnrolled): ?>
                        <div class="btn btn--enrolled" style="pointer-events:none;">
                            <i class="fas fa-check-circle"></i> You're Enrolled
                        </div>
                        <button class="btn btn--danger-outline" onclick="openModal()">
                            <i class="fas fa-door-open"></i> Leave Course
                        </button>
                    <?php else: ?>
                        <form method="POST" id="enrollForm" style="display:inline;">
                            <button type="submit" name="enroll" value="1" class="btn btn--success" id="enrollBtn">
                                <span class="btn__text"><i class="fas fa-plus"></i> Enroll Now</span>
                                <span class="btn__spinner"></span>
                            </button>
                        </form>
                    <?php endif; ?>
                    <a href="courses.php" class="btn btn--ghost">
                        <i class="fas fa-arrow-left"></i> All Courses
                    </a>
                </div>

                <?php if($isEnrolled && $enrollment): ?>
                <div style="margin-top:16px; font-size:12px; color:var(--text-muted); display:flex; align-items:center; gap:6px;">
                    <i class="fas fa-clock"></i>
                    Enrolled on <?= date('F d, Y \a\t h:i A', strtotime($enrollment['enrolled_at'])) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-card__icon stat-card__icon--purple"><i class="fas fa-users"></i></div>
                <div class="stat-card__value"><?= $totalEnrolled ?></div>
                <div class="stat-card__label">Students Enrolled</div>
            </div>
            <div class="stat-card">
                <div class="stat-card__icon stat-card__icon--red"><i class="fas fa-file-pdf"></i></div>
                <div class="stat-card__value"><?= $totalPdfs ?></div>
                <div class="stat-card__label">PDF Materials</div>
            </div>
            <div class="stat-card">
                <div class="stat-card__icon stat-card__icon--green">
                    <i class="fas fa-<?= $isEnrolled ? 'check' : 'lock' ?>"></i>
                </div>
                <div class="stat-card__value" style="font-size:18px;"><?= $isEnrolled ? 'Enrolled' : 'Not Enrolled' ?></div>
                <div class="stat-card__label">Your Status</div>
            </div>
        </div>

        <!-- Materials Section -->
        <div class="section-card">
            <div class="section-card__header">
                <div class="section-card__header-left">
                    <div class="section-card__icon section-card__icon--red"><i class="fas fa-book-open"></i></div>
                    <div>
                        <div class="section-card__title">Course Materials</div>
                        <div class="section-card__subtitle"><?= $totalPdfs ?> file<?= $totalPdfs !== 1 ? 's' : '' ?> available</div>
                    </div>
                </div>
                <?php if($totalPdfs > 0): ?>
                    <div class="section-card__badge"><?= $totalPdfs ?> files</div>
                <?php endif; ?>
            </div>
            <div class="section-card__body">
                <?php if(count($pdfs) > 0): ?>
                    <?php foreach($pdfs as $pdf): ?>
                    <div class="pdf-item">
                        <div class="pdf-item__icon"><i class="fas fa-file-pdf"></i></div>
                        <div class="pdf-item__info">
                            <div class="pdf-item__title"><?= htmlspecialchars($pdf['title'] ?: pathinfo($pdf['file_name'], PATHINFO_FILENAME)) ?></div>
                            <div class="pdf-item__meta">
                                <i class="fas fa-calendar" style="margin-right:4px;"></i>
                                <?= date('M d, Y', strtotime($pdf['created_at'])) ?>
                                &nbsp;·&nbsp;
                                <i class="fas fa-file" style="margin-right:4px;"></i>
                                <?= htmlspecialchars($pdf['file_name']) ?>
                            </div>
                        </div>
                        <a href="../Backend/assets/pdfs/<?= $pdf['file_name'] ?>" target="_blank" class="pdf-item__btn">
                            <i class="fas fa-download"></i> Download
                        </a>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state__icon empty-state__icon--red"><i class="fas fa-file-circle-xmark"></i></div>
                        <p>No materials uploaded yet</p>
                        <div class="empty-state__hint">The instructor will add PDF files here soon</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <script>
        // --- User Dropdown ---
        function toggleDropdown() {
            document.getElementById('userDropdown').classList.toggle('open');
        }
        document.addEventListener('click', function(e) {
            const dd = document.getElementById('userDropdown');
            if (!dd.contains(e.target)) dd.classList.remove('open');
        });

        // --- Enroll Loading ---
        const enrollForm = document.getElementById('enrollForm');
        const enrollBtn = document.getElementById('enrollBtn');
        if (enrollForm) {
            enrollForm.addEventListener('submit', () => {
                enrollBtn.classList.add('btn--loading');
                enrollBtn.disabled = true;
            });
        }

        // --- Modal ---
        function openModal() { document.getElementById('unenrollModal').classList.add('open'); }
        function closeModal() { document.getElementById('unenrollModal').classList.remove('open'); }
        document.getElementById('unenrollModal').addEventListener('click', function(e) { if (e.target === this) closeModal(); });
        document.addEventListener('keydown', function(e) { if (e.key === 'Escape') { closeModal(); document.getElementById('userDropdown').classList.remove('open'); } });

        // --- Toast ---
        function showToast(type, message) {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast toast--${type}`;
            toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'}"></i><span class="toast__msg">${message}</span><button class="toast__close" onclick="removeToast(this.parentElement)"><i class="fas fa-times"></i></button>`;
            container.appendChild(toast);
            setTimeout(() => removeToast(toast), 5000);
        }
        function removeToast(toast) {
            if (!toast || toast.classList.contains('removing')) return;
            toast.classList.add('removing');
            setTimeout(() => toast.remove(), 300);
        }

        <?php if(isset($enrollSuccess)): ?>
        window.addEventListener('DOMContentLoaded', () => showToast('success', 'Welcome! You are now enrolled.'));
        <?php endif; ?>
        <?php if(isset($_GET['unenrolled'])): ?>
        window.addEventListener('DOMContentLoaded', () => showToast('success', 'You have left the course.'));
        <?php endif; ?>
    </script>
</body>
</html>