<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireAdmin();

// ========== DELETE STUDENT ==========
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    // Delete enrollments first
    $pdo->prepare("DELETE FROM enrollments WHERE user_id = ?")->execute([$del_id]);
    // Delete quiz results
    $pdo->prepare("DELETE FROM quiz_results WHERE user_id = ?")->execute([$del_id]);
    // Delete student
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'student'")->execute([$del_id]);
    header("Location: manage_students.php?deleted=1");
    exit;
}

 $deleted = isset($_GET['deleted']);

// ========== SEARCH & FILTER ==========
 $search = trim($_GET['search'] ?? '');
 $filter_course = $_GET['course'] ?? '';
 $sort = $_GET['sort'] ?? 'newest';
 $page = max(1, intval($_GET['page'] ?? 1));
 $per_page = 10;

// Build query
 $where = ["u.role = 'student'"];
 $params = [];

if ($search !== '') {
    $where[] = "(u.name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter_course !== '' && is_numeric($filter_course)) {
    $where[] = "u.id IN (SELECT user_id FROM enrollments WHERE course_id = ?)";
    $params[] = $filter_course;
}

 $whereSQL = implode(' AND ', $where);

// Sort
 $sortSQL = match($sort) {
    'oldest' => 'u.created_at ASC',
    'name_asc' => 'u.name ASC',
    'name_desc' => 'u.name DESC',
    'most_enrolled' => 'enroll_count DESC',
    default => 'u.created_at DESC',
};

// Count total
 $countSQL = "SELECT COUNT(DISTINCT u.id) FROM users u";
if ($filter_course && is_numeric($filter_course)) {
    $countSQL = "SELECT COUNT(DISTINCT u.id) FROM users u LEFT JOIN enrollments e ON u.id = e.user_id WHERE " . $whereSQL;
} else {
    $countSQL .= " WHERE " . $whereSQL;
}
 $totalStudents = $pdo->prepare($countSQL)->execute($params) ? $pdo->prepare($countSQL)->fetchColumn() : 0;

// Fetch with enrollment count
 $offset = ($page - 1) * $per_page;
 $sql = "
    SELECT u.*,
        (SELECT COUNT(*) FROM enrollments e WHERE e.user_id = u.id) as enroll_count,
        (SELECT COUNT(*) FROM quiz_results qr WHERE qr.user_id = u.id AND qr.passed = 1) as cert_count
    FROM users u
    WHERE $whereSQL
    GROUP BY u.id
    ORDER BY $sortSQL
    LIMIT $per_page OFFSET $offset
";
 $stmt = $pdo->prepare($sql);
 $stmt->execute($params);
 $students = $stmt->fetchAll();

 $totalPages = ceil($totalStudents / $per_page);

// All courses for filter dropdown
 $allCourses = $pdo->query("SELECT id, title FROM courses ORDER BY title ASC")->fetchAll();

// Stats
 $totalStudentsAll = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
 $totalCoursesCount = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
 $activeThisMonth = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM enrollments WHERE enrolled_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - Web-Teach Admin</title>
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
            --warn: #f59e0b;
            --warn-bg: #fffbeb;
            --warn-border: #fde68a;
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
        .sidebar { width: 260px; min-height: 100vh; background: var(--sidebar-bg); position: fixed; left: 0; top: 0; z-index: 100; display: flex; flex-direction: column; transition: transform 0.3s ease; }
        .sidebar-brand { padding: 26px 22px 22px; display: flex; align-items: center; gap: 12px; }
        .brand-icon { width: 40px; height: 40px; border-radius: 12px; background: linear-gradient(135deg, var(--accent), #818cf8); display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 800; font-size: 17px; box-shadow: 0 4px 12px rgba(99,102,241,0.4); }
        .brand-name { color: #fff; font-size: 17px; font-weight: 700; }
        .brand-sub { color: #6b6b8d; font-size: 11px; font-weight: 500; }
        .sidebar-nav { flex: 1; padding: 12px 14px; overflow-y: auto; }
        .nav-label { font-size: 10px; font-weight: 700; color: #4a4a6a; text-transform: uppercase; letter-spacing: 1.5px; padding: 18px 12px 8px; }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: var(--radius-sm); color: #8b8baa; text-decoration: none; font-size: 13.5px; font-weight: 500; transition: all 0.2s ease; margin-bottom: 2px; }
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
        .main { margin-left: 260px; padding: 28px 32px 60px; }

        /* ========== TOPBAR ========== */
        .page-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 28px; }
        .page-top-left { display: flex; align-items: center; gap: 14px; }
        .mobile-toggle { display: none; width: 40px; height: 40px; border-radius: var(--radius-sm); border: 1px solid var(--border); background: var(--bg-card); color: var(--text-body); align-items: center; justify-content: center; cursor: pointer; font-size: 18px; }
        .page-title h1 { font-size: 24px; font-weight: 800; letter-spacing: -0.5px; }
        .page-title p { font-size: 13px; color: var(--text-muted); margin-top: 3px; }
        .breadcrumb { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--text-muted); }
        .breadcrumb a { color: var(--accent); text-decoration: none; font-weight: 600; transition: opacity 0.2s; }
        .breadcrumb a:hover { opacity: 0.7; }
        .breadcrumb i { font-size: 8px; }

        /* ========== STAT STRIP ========== */
        .stat-strip { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .mini-stat { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 18px 20px; display: flex; align-items: center; gap: 14px; transition: all 0.25s ease; box-shadow: var(--shadow); }
        .mini-stat:hover { transform: translateY(-2px); box-shadow: var(--shadow-hover); }
        .mini-stat-icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
        .mini-stat-value { font-size: 22px; font-weight: 800; letter-spacing: -0.5px; line-height: 1.1; }
        .mini-stat-label { font-size: 12px; color: var(--text-muted); font-weight: 500; margin-top: 2px; }

        /* ========== TOOLBAR ========== */
        .toolbar { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); padding: 18px 22px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .search-box { display: flex; align-items: center; gap: 8px; background: var(--bg); border: 1.5px solid var(--border); border-radius: var(--radius-sm); padding: 9px 14px; flex: 1; min-width: 200px; transition: border-color 0.2s, box-shadow 0.2s; }
        .search-box:focus-within { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }
        .search-box i { color: var(--text-muted); font-size: 13px; flex-shrink: 0; }
        .search-box input { border: none; outline: none; background: transparent; font-size: 13px; font-family: inherit; color: var(--text-dark); width: 100%; }
        .search-box input::placeholder { color: var(--text-muted); }

        .filter-select { background: var(--bg); border: 1.5px solid var(--border); border-radius: var(--radius-sm); padding: 9px 36px 9px 14px; font-family: inherit; font-size: 13px; color: var(--text-dark); outline: none; appearance: none; -webkit-appearance: none; cursor: pointer; transition: all 0.2s; position: relative; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%239a9ab0' viewBox='0 0 16 16'%3E%3Cpath d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 12px center; }
        .filter-select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }

        .toolbar-count { font-size: 12px; color: var(--text-muted); font-weight: 500; margin-left: auto; white-space: nowrap; }
        .toolbar-count strong { color: var(--text-dark); font-family: 'JetBrains Mono', monospace; }

        .btn-clear { background: none; border: 1.5px solid var(--border); border-radius: var(--radius-sm); padding: 9px 14px; font-size: 12px; font-weight: 600; color: var(--text-muted); cursor: pointer; font-family: inherit; transition: all 0.2s; display: none; white-space: nowrap; }
        .btn-clear:hover { border-color: var(--error); color: var(--error); }
        .btn-clear.visible { display: inline-flex; align-items: center; gap: 5px; }

        /* ========== TABLE ========== */
        .table-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; }
        .students-table { width: 100%; border-collapse: collapse; }
        .students-table thead th { padding: 13px 22px; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; text-align: left; background: rgba(0,0,0,0.015); border-bottom: 1px solid var(--border); white-space: nowrap; }
        .students-table tbody td { padding: 16px 22px; font-size: 13px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        .students-table tbody tr { transition: background 0.15s; }
        .students-table tbody tr:hover { background: #fafafe; }
        .students-table tbody tr:last-child td { border-bottom: none; }

        .student-cell { display: flex; align-items: center; gap: 12px; }
        .student-avatar { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; color: #fff; flex-shrink: 0; }
        .student-name { font-weight: 600; color: var(--text-dark); }
        .student-email { font-size: 12px; color: var(--text-muted); margin-top: 1px; }

        .enroll-badge { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 6px; }
        .enroll-badge--active { background: var(--success-bg); color: #065f46; }
        .enroll-badge--none { background: #f3f4f6; color: var(--text-muted); }

        .cert-badge { display: inline-flex; align-items: center; gap: 4px; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 6px; background: var(--warn-bg); color: #92400e; }

        .date-text { font-size: 12px; color: var(--text-muted); font-family: 'JetBrains Mono', monospace; }

        .action-btn { width: 32px; height: 32px; border-radius: 7px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text-muted); display: inline-flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.2s; font-size: 12px; text-decoration: none; }
        .action-btn:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-light); }
        .action-btn--danger:hover { border-color: var(--error); color: var(--error); background: var(--error-bg); }

        .actions-cell { display: flex; gap: 6px; }

        /* ========== PAGINATION ========== */
        .pagination { display: flex; align-items: center; justify-content: space-between; padding: 16px 22px; border-top: 1px solid var(--border); }
        .pagination-info { font-size: 12px; color: var(--text-muted); }
        .pagination-info strong { color: var(--text-dark); font-family: 'JetBrains Mono', monospace; }
        .pagination-btns { display: flex; gap: 4px; }
        .page-btn { width: 34px; height: 34px; border-radius: 8px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text-body); font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; justify-content: center; font-family: inherit; }
        .page-btn:hover { border-color: var(--accent); color: var(--accent); }
        .page-btn.active { background: var(--accent); color: #fff; border-color: var(--accent); }
        .page-btn:disabled { opacity: 0.35; cursor: not-allowed; }
        .page-btn:disabled:hover { border-color: var(--border); color: var(--text-body); }

        /* ========== ALERT ========== */
        .alert { display: flex; align-items: center; gap: 12px; padding: 14px 18px; border-radius: var(--radius-sm); margin-bottom: 20px; font-size: 13.5px; font-weight: 500; animation: alertSlide 0.4s ease-out; }
        .alert--success { background: var(--success-bg); border: 1px solid var(--success-border); color: #065f46; }
        .alert i { font-size: 18px; flex-shrink: 0; }
        .alert__close { margin-left: auto; background: none; border: none; color: inherit; opacity: 0.4; cursor: pointer; font-size: 13px; padding: 4px; transition: opacity 0.2s; }
        .alert__close:hover { opacity: 1; }

        .empty-table { padding: 60px 24px; text-align: center; color: var(--text-muted); }
        .empty-table i { font-size: 40px; margin-bottom: 14px; display: block; opacity: 0.2; }
        .empty-table p { font-size: 14px; font-weight: 500; }
        .empty-table span { font-size: 12px; display: block; margin-top: 6px; }

        /* ========== ANIMATIONS ========== */
        @keyframes alertSlide { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        .anim { animation: fadeUp 0.45s ease-out forwards; opacity: 0; }
        .d1 { animation-delay: 0.03s; } .d2 { animation-delay: 0.06s; } .d3 { animation-delay: 0.09s; }
        .d4 { animation-delay: 0.12s; } .d5 { animation-delay: 0.15s; }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 1200px) { .stat-strip { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0; padding: 20px 16px 40px; }
            .mobile-toggle { display: flex; }
            .toolbar { flex-direction: column; align-items: stretch; }
            .search-box { min-width: auto; }
            .toolbar-count { margin-left: 0; }
            .stat-strip { grid-template-columns: 1fr 1fr; gap: 10px; }
            .hide-mobile { display: none !important; }
            .pagination { flex-direction: column; gap: 12px; align-items: center; }
            .students-table thead th, .students-table tbody td { padding: 10px 14px; }
        }
        @media (max-width: 480px) { .stat-strip { grid-template-columns: 1fr; } }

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
                <a href="add_quiz.php" class="nav-link"><i class="fas fa-circle-question"></i> Add Quiz</a>
                <div class="nav-label">Management</div>
                <a href="manage_students.php" class="nav-link active"><i class="fas fa-users"></i> Students <span class="nav-badge"><?= $totalStudentsAll ?></span></a>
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
                            <span>Students</span>
                        </div>
                        <h1 style="margin-top:6px;">Manage Students</h1>
                        <p>View, search, and manage all registered students</p>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stat-strip anim d2">
                <div class="mini-stat">
                    <div class="mini-stat-icon" style="background:#eef2ff;color:var(--accent);"><i class="fas fa-users"></i></div>
                    <div>
                        <div class="mini-stat-value"><?= $totalStudentsAll ?></div>
                        <div class="mini-stat-label">Total Students</div>
                    </div>
                </div>
                <div class="mini-stat">
                    <div class="mini-stat-icon" style="background:#ecfdf5;color:var(--success);"><i class="fas fa-user-check"></i></div>
                    <div>
                        <div class="mini-stat-value"><?= $activeThisMonth ?></div>
                        <div class="mini-stat-label">Active This Month</div>
                    </div>
                </div>
                <div class="mini-stat">
                    <div class="mini-stat-icon" style="background:#ecfeff;color:#06b6d4;"><i class="fas fa-book-open"></i></div>
                    <div>
                        <div class="mini-stat-value"><?= $totalCoursesCount ?></div>
                        <div class="mini-stat-label">Total Courses</div>
                    </div>
                </div>
                <div class="mini-stat">
                    <div class="mini-stat-icon" style="background:#fffbeb;color:var(--warn);"><i class="fas fa-chart-simple"></i></div>
                    <div>
                        <div class="mini-stat-value"><?= $totalStudentsAll > 0 ? round(($activeThisMonth / $totalStudentsAll) * 100) : 0 ?>%</div>
                        <div class="mini-stat-label">Activity Rate</div>
                    </div>
                </div>
            </div>

            <!-- Delete Alert -->
            <?php if($deleted): ?>
            <div class="alert alert--success anim d3">
                <i class="fas fa-check-circle"></i>
                <span>Student deleted successfully.</span>
                <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
            </div>
            <?php endif; ?>

            <!-- Toolbar -->
            <div class="toolbar anim d3">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search by name or email..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <select class="filter-select" id="courseFilter">
                    <option value="">All Courses</option>
                    <?php foreach($allCourses as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $filter_course == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="filter-select" id="sortSelect">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                    <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name A-Z</option>
                    <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Name Z-A</option>
                    <option value="most_enrolled" <?= $sort === 'most_enrolled' ? 'selected' : '' ?>>Most Enrolled</option>
                </select>
                <button class="btn-clear <?= ($search || $filter_course) ? 'visible' : '' ?>" id="clearBtn" onclick="clearFilters()">
                    <i class="fas fa-times"></i> Clear
                </button>
                <div class="toolbar-count">
                    Showing <strong><?= count($students) ?></strong> of <strong><?= $totalStudents ?></strong>
                </div>
            </div>

            <!-- Table -->
            <div class="table-card anim d4">
                <?php if(!empty($students)): ?>
                <table class="students-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Enrollments</th>
                            <th class="hide-mobile">Certificates</th>
                            <th class="hide-mobile">Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $avatarColors = [
                            'linear-gradient(135deg, #6366f1, #818cf8)',
                            'linear-gradient(135deg, #ec4899, #f472b6)',
                            'linear-gradient(135deg, #06b6d4, #22d3ee)',
                            'linear-gradient(135deg, #f59e0b, #fbbf24)',
                            'linear-gradient(135deg, #10b981, #34d399)',
                            'linear-gradient(135deg, #8b5cf6, #a78bfa)',
                        ];
                        foreach($students as $idx => $s):
                            $color = $avatarColors[$idx % count($avatarColors)];
                            $initials = strtoupper(substr($s['name'], 0, 1));
                            $joinDate = date('M d, Y', strtotime($s['created_at']));
                        ?>
                        <tr>
                            <td>
                                <div class="student-cell">
                                    <div class="student-avatar" style="background:<?= $color ?>"><?= $initials ?></div>
                                    <div>
                                        <div class="student-name"><?= htmlspecialchars($s['name']) ?></div>
                                        <div class="student-email"><?= htmlspecialchars($s['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if($s['enroll_count'] > 0): ?>
                                    <span class="enroll-badge enroll-badge--active">
                                        <i class="fas fa-book-open" style="font-size:10px;"></i>
                                        <?= $s['enroll_count'] ?> course<?= $s['enroll_count'] > 1 ? 's' : '' ?>
                                    </span>
                                <?php else: ?>
                                    <span class="enroll-badge enroll-badge--none">
                                        <i class="fas fa-minus" style="font-size:10px;"></i> None
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="hide-mobile">
                                <?php if($s['cert_count'] > 0): ?>
                                    <span class="cert-badge">
                                        <i class="fas fa-award" style="font-size:10px;"></i>
                                        <?= $s['cert_count'] ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);font-size:12px;">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="hide-mobile">
                                <span class="date-text"><?= $joinDate ?></span>
                            </td>
                            <td>
                                <div class="actions-cell">
                                    <a href="mailto:<?= htmlspecialchars($s['email']) ?>" class="action-btn" title="Send Email">
                                        <i class="fas fa-envelope"></i>
                                    </a>
                                    <a href="manage_students.php?delete=<?= $s['id'] ?>" class="action-btn action-btn--danger" title="Delete Student" onclick="return confirm('Are you sure you want to delete <?= htmlspecialchars(addslashes($s['name'])) ?>? All their enrollments and quiz results will also be removed.')">
                                        <i class="fas fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php if($totalPages > 1): ?>
                <div class="pagination">
                    <div class="pagination-info">
                        Showing <strong><?= $offset + 1 ?></strong>–<strong><?= min($offset + $per_page, $totalStudents) ?></strong> of <strong><?= $totalStudents ?></strong>
                    </div>
                    <div class="pagination-btns">
                        <button class="page-btn" <?= $page <= 1 ? 'disabled' : '' ?> onclick="goPage(<?= $page - 1 ?>)">
                            <i class="fas fa-chevron-left" style="font-size:11px;"></i>
                        </button>
                        <?php
                        $startP = max(1, $page - 2);
                        $endP = min($totalPages, $page + 2);
                        if ($startP > 1) { echo '<button class="page-btn" onclick="goPage(1)">1</button>'; if ($startP > 2) echo '<span style="padding:0 4px;color:var(--text-muted);">...</span>'; }
                        for ($p = $startP; $p <= $endP; $p++) {
                            echo '<button class="page-btn ' . ($p === $page ? 'active' : '') . '" onclick="goPage(' . $p . ')">' . $p . '</button>';
                        }
                        if ($endP < $totalPages) { if ($endP < $totalPages - 1) echo '<span style="padding:0 4px;color:var(--text-muted);">...</span>'; echo '<button class="page-btn" onclick="goPage(' . $totalPages . ')">' . $totalPages . '</button>'; }
                        ?>
                        <button class="page-btn" <?= $page >= $totalPages ? 'disabled' : '' ?> onclick="goPage(<?= $page + 1 ?>)">
                            <i class="fas fa-chevron-right" style="font-size:11px;"></i>
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <?php else: ?>
                <div class="empty-table">
                    <i class="fas fa-user-slash"></i>
                    <p><?php if($search || $filter_course): ?>No students found matching your filters<?php else: ?>No students registered yet<?php endif; ?></p>
                    <span><?php if($search || $filter_course): ?>Try adjusting your search or filter criteria<?php else: ?>Students will appear here once they register on the platform<?php endif; ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Build URL with filters
        function buildURL(overrides = {}) {
            const params = new URLSearchParams();
            const s = document.getElementById('searchInput').value.trim();
            const c = document.getElementById('courseFilter').value;
            const sort = document.getElementById('sortSelect').value;

            if (s) params.set('search', s);
            if (c) params.set('course', c);
            if (sort && sort !== 'newest') params.set('sort', sort);

            Object.entries(overrides).forEach(([k, v]) => {
                if (v) params.set(k, v); else params.delete(k);
            });

            const qs = params.toString();
            return 'manage_students.php' + (qs ? '?' + qs : '');
        }

        // Live search with debounce
        let searchTimer;
        document.getElementById('searchInput').addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                window.location.href = buildURL({ page: 1 });
            }, 400);
        });

        // Filter change
        document.getElementById('courseFilter').addEventListener('change', () => {
            window.location.href = buildURL({ page: 1 });
        });

        // Sort change
        document.getElementById('sortSelect').addEventListener('change', () => {
            window.location.href = buildURL();
        });

        // Pagination
        function goPage(p) {
            window.location.href = buildURL({ page: p });
        }

        // Clear filters
        function clearFilters() {
            window.location.href = 'manage_students.php';
        }

        // Auto-dismiss alerts
        document.querySelectorAll('.alert').forEach(a => {
            setTimeout(() => {
                a.style.transition = 'all 0.4s ease';
                a.style.opacity = '0';
                a.style.transform = 'translateY(-8px)';
                setTimeout(() => a.remove(), 400);
            }, 5000);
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