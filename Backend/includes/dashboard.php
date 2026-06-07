<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireAdmin();

// ایڈمن کا نام سیشن سے حاصل کریں
 $adminName = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin';
 $adminInitial = strtoupper(substr($adminName, 0, 1));

 $totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
 $totalCourses = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
 $totalEnrollments = $pdo->query("SELECT COUNT(*) FROM enrollments")->fetchColumn();
 $certificatesIssued = $pdo->query("SELECT COUNT(*) FROM quiz_results WHERE passed=1")->fetchColumn();

// Courses with enrollment count
 $courses = $pdo->query("
    SELECT c.*, COUNT(e.id) as student_count 
    FROM courses c 
    LEFT JOIN enrollments e ON c.id = e.course_id 
    GROUP BY c.id 
    ORDER BY c.created_at DESC
")->fetchAll();

// Recent enrollments
 $recentEnrollments = $pdo->query("
    SELECT e.*, u.name as student_name, c.title as course_title, c.id as course_id
    FROM enrollments e 
    JOIN users u ON e.user_id = u.id 
    JOIN courses c ON e.course_id = c.id 
    ORDER BY e.enrolled_at DESC LIMIT 4
")->fetchAll();

// Today's schedule (simulated with recent enrollments)
 $todaySchedule = $pdo->query("
    SELECT c.title, c.id 
    FROM courses c 
    ORDER BY RAND() 
    LIMIT 3
")->fetchAll();

// Upcoming assignments (recent quiz results)
 $assignments = $pdo->query("
    SELECT qr.*, c.title as course_title, u.name as student_name
    FROM quiz_results qr
    JOIN courses c ON qr.course_id = c.id
    JOIN users u ON qr.user_id = u.id
    ORDER BY qr.id DESC LIMIT 4
")->fetchAll();

// Reminders / notifications
 $reminders = [
    ['icon' => 'fa-bell', 'text' => 'New student registration pending', 'time' => '10 min ago', 'color' => '#6366f1'],
    ['icon' => 'fa-file-circle-check', 'text' => '3 quiz submissions to review', 'time' => '1 hour ago', 'color' => '#10b981'],
    ['icon' => 'fa-triangle-exclamation', 'text' => 'Course "PHP Basics" needs update', 'time' => '3 hours ago', 'color' => '#f59e0b'],
    ['icon' => 'fa-envelope', 'text' => '2 student emails unanswered', 'time' => '5 hours ago', 'color' => '#ec4899'],
];

 $courseColors = [
    ['#6366f1', '#818cf8'],
    ['#ec4899', '#f472b6'],
    ['#06b6d4', '#22d3ee'],
    ['#f59e0b', '#fbbf24'],
    ['#10b981', '#34d399'],
    ['#8b5cf6', '#a78bfa'],
    ['#ef4444', '#f87171'],
    ['#14b8a6', '#2dd4bf'],
];

 $courseIcons = ['fa-code', 'fa-palette', 'fa-chart-line', 'fa-database', 'fa-globe', 'fa-music', 'fa-camera', 'fa-flask'];
 $levelLabels = ['Beginner', 'Intermediate', 'Advanced', 'Certified'];

// آج کا دن اور وقت
 $greeting = date('H') < 12 ? 'Good Morning' : (date('H') < 17 ? 'Good Afternoon' : 'Good Evening');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Web-TeachHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg: #f4f5fa;
            --bg-card: #ffffff;
            --sidebar-bg: #1e1e2d;
            --sidebar-active: rgba(99,102,241,0.15);
            --accent: #6366f1;
            --accent-light: #eef2ff;
            --text-dark: #1a1a2e;
            --text-body: #555770;
            --text-muted: #9a9ab0;
            --border: #e8e8f0;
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
            overflow-x: hidden;
        }

        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #ccc; border-radius: 10px; }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* ========== SIDEBAR ========== */
        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: var(--sidebar-bg);
            position: fixed;
            left: 0;
            top: 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease;
        }

        .sidebar-brand {
            padding: 26px 22px 22px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--accent), #818cf8);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 800;
            font-size: 17px;
            box-shadow: 0 4px 12px rgba(99,102,241,0.4);
        }

        .brand-name {
            color: #fff;
            font-size: 17px;
            font-weight: 700;
        }

        .brand-sub {
            color: #6b6b8d;
            font-size: 11px;
            font-weight: 500;
        }

        .sidebar-nav {
            flex: 1;
            padding: 12px 14px;
            overflow-y: auto;
        }

        .nav-label {
            font-size: 10px;
            font-weight: 700;
            color: #4a4a6a;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            padding: 18px 12px 8px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            border-radius: var(--radius-sm);
            color: #8b8baa;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            transition: all 0.2s ease;
            margin-bottom: 2px;
            position: relative;
        }

        .nav-link:hover {
            color: #c8c8e0;
            background: rgba(255,255,255,0.04);
        }

        .nav-link.active {
            color: #fff;
            background: var(--sidebar-active);
        }

        .nav-link.active i { color: var(--accent); }

        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 15px;
        }

        .nav-badge {
            margin-left: auto;
            background: var(--accent);
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 6px;
            min-width: 22px;
            text-align: center;
        }

        .sidebar-bottom {
            padding: 16px 14px;
            border-top: 1px solid rgba(255,255,255,0.06);
        }

        .sidebar-user-card {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px 12px;
            border-radius: var(--radius-sm);
            background: rgba(255,255,255,0.04);
        }

        .sidebar-avatar {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, #06b6d4, var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 14px;
            flex-shrink: 0;
        }

        .sidebar-user-name {
            color: #e0e0f0;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 140px;
        }

        .sidebar-user-role {
            color: #6b6b8d;
            font-size: 11px;
        }

        /* ========== MAIN AREA ========== */
        .main {
            flex: 1;
            margin-left: 260px;
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 24px;
            padding: 28px 32px;
            min-height: 100vh;
        }

        /* ========== TOPBAR ========== */
        .page-top {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .page-title h1 {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: var(--text-dark);
        }

        .page-title .greeting {
            font-size: 14px;
            color: var(--text-body);
            margin-top: 3px;
            font-weight: 500;
        }

        .page-title .greeting strong {
            color: var(--accent);
            font-weight: 700;
        }

        .top-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 9px 14px;
            width: 220px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .search-box:focus-within {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
        }

        .search-box i { color: var(--text-muted); font-size: 13px; }

        .search-box input {
            border: none;
            outline: none;
            background: transparent;
            font-size: 13px;
            font-family: inherit;
            color: var(--text-dark);
            width: 100%;
        }

        .search-box input::placeholder { color: var(--text-muted); }

        .icon-btn {
            width: 40px;
            height: 40px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            background: var(--bg-card);
            color: var(--text-body);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            position: relative;
            transition: all 0.2s;
            font-size: 15px;
        }

        .icon-btn:hover {
            border-color: var(--accent);
            color: var(--accent);
        }

        .icon-btn .notif-dot {
            position: absolute;
            top: 9px;
            right: 9px;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #ef4444;
            border: 2px solid var(--bg-card);
        }

        .mobile-toggle { display: none; }

        /* ========== STAT STRIP ========== */
        .stat-strip {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }

        .mini-stat {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            transition: all 0.25s ease;
            box-shadow: var(--shadow);
        }

        .mini-stat:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .mini-stat-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .mini-stat-value {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.5px;
            line-height: 1.1;
        }

        .mini-stat-label {
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 500;
            margin-top: 2px;
        }

        /* ========== CENTER CONTENT ========== */
        .center-content {
            display: flex;
            flex-direction: column;
            gap: 24px;
            min-width: 0;
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }

        .section-header h2 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .section-header a {
            font-size: 12px;
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
            transition: opacity 0.2s;
        }

        .section-header a:hover { opacity: 0.7; }

        /* ========== COURSE CARDS ========== */
        .course-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .course-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            transition: all 0.25s ease;
            box-shadow: var(--shadow);
            cursor: default;
        }

        .course-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .course-card-banner {
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .course-card-banner::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 40px;
            background: linear-gradient(to top, var(--bg-card), transparent);
        }

        .course-card-banner i {
            font-size: 32px;
            color: rgba(255,255,255,0.85);
            position: relative;
            z-index: 1;
        }

        .course-card-body {
            padding: 16px 18px 18px;
        }

        .course-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .course-card-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-dark);
            line-height: 1.3;
            flex: 1;
            margin-right: 8px;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .course-level {
            font-size: 10px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 6px;
            white-space: nowrap;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .level-beginner { background: #eef2ff; color: var(--accent); }
        .level-intermediate { background: #ecfdf5; color: #10b981; }
        .level-advanced { background: #fff7ed; color: #f59e0b; }
        .level-certified { background: #fce7f3; color: #ec4899; }

        .course-card-meta {
            font-size: 12px;
            color: var(--text-muted);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .course-card-meta span {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .course-card-meta i { font-size: 11px; }

        .progress-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .progress-track {
            flex: 1;
            height: 6px;
            background: #eee;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 1s cubic-bezier(0.4, 0, 0.2, 1);
            width: 0;
        }

        .progress-pct {
            font-size: 12px;
            font-weight: 700;
            color: var(--text-body);
            font-family: 'JetBrains Mono', monospace;
            min-width: 32px;
            text-align: right;
        }

        .course-card-actions {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 8px;
        }

        .card-btn {
            flex: 1;
            padding: 8px;
            border-radius: 8px;
            border: none;
            font-size: 12px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            transition: all 0.2s;
            text-decoration: none;
        }

        .card-btn-primary {
            background: var(--accent);
            color: #fff;
        }

        .card-btn-primary:hover {
            background: #5558e6;
        }

        .card-btn-danger {
            background: transparent;
            color: #ef4444;
            border: 1px solid rgba(239,68,68,0.2);
            flex: 0 0 auto;
            width: 38px;
        }

        .card-btn-danger:hover {
            background: #fef2f2;
            border-color: rgba(239,68,68,0.4);
        }

        /* ========== ASSIGNMENTS ========== */
        .assignment-list {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .assignment-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 18px;
            border-bottom: 1px solid var(--border);
            transition: background 0.15s;
        }

        .assignment-item:last-child { border-bottom: none; }
        .assignment-item:hover { background: #fafafe; }

        .assign-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .assign-info { flex: 1; min-width: 0; }

        .assign-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-dark);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .assign-sub {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 1px;
        }

        .assign-status {
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 6px;
            white-space: nowrap;
        }

        .status-pending { background: #fff7ed; color: #f59e0b; }
        .status-submitted { background: #eef2ff; color: var(--accent); }
        .status-graded { background: #ecfdf5; color: #10b981; }

        /* ========== RIGHT SIDEBAR ========== */
        .right-sidebar {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .widget {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .widget-header {
            padding: 16px 18px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .widget-body { padding: 0; }

        .profile-widget {
            text-align: center;
            padding: 24px 18px;
        }

        .profile-avatar {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #818cf8);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            color: #fff;
            font-size: 26px;
            font-weight: 800;
            box-shadow: 0 4px 16px rgba(99,102,241,0.3);
        }

        .profile-name {
            font-size: 16px;
            font-weight: 700;
        }

        .profile-role {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-top: 18px;
            padding-top: 18px;
            border-top: 1px solid var(--border);
        }

        .profile-stat-item { text-align: center; }

        .profile-stat-val {
            font-size: 18px;
            font-weight: 800;
            color: var(--text-dark);
        }

        .profile-stat-lbl {
            font-size: 10px;
            color: var(--text-muted);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 2px;
        }

        .schedule-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 18px;
            border-bottom: 1px solid var(--border);
        }

        .schedule-item:last-child { border-bottom: none; }

        .schedule-time {
            font-size: 12px;
            font-weight: 700;
            color: var(--accent);
            font-family: 'JetBrains Mono', monospace;
            min-width: 50px;
        }

        .schedule-bar {
            width: 3px;
            height: 32px;
            border-radius: 3px;
            flex-shrink: 0;
        }

        .schedule-info { flex: 1; }

        .schedule-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-dark);
        }

        .schedule-sub {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 1px;
        }

        .reminder-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 13px 18px;
            border-bottom: 1px solid var(--border);
            transition: background 0.15s;
        }

        .reminder-item:last-child { border-bottom: none; }
        .reminder-item:hover { background: #fafafe; }

        .reminder-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
        }

        .reminder-text {
            font-size: 12.5px;
            color: var(--text-body);
            line-height: 1.4;
            flex: 1;
        }

        .reminder-time {
            font-size: 10px;
            color: var(--text-muted);
            margin-top: 2px;
            font-family: 'JetBrains Mono', monospace;
        }

        /* ========== ANIMATIONS ========== */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .anim {
            animation: fadeUp 0.45s cubic-bezier(0.4, 0, 0.2, 1) forwards;
            opacity: 0;
        }

        .d1 { animation-delay: 0.03s; }
        .d2 { animation-delay: 0.06s; }
        .d3 { animation-delay: 0.09s; }
        .d4 { animation-delay: 0.12s; }
        .d5 { animation-delay: 0.16s; }
        .d6 { animation-delay: 0.2s; }
        .d7 { animation-delay: 0.24s; }
        .d8 { animation-delay: 0.28s; }
        .d9 { animation-delay: 0.32s; }
        .d10 { animation-delay: 0.36s; }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 1280px) {
            .main { grid-template-columns: 1fr 260px; padding: 24px 20px; }
        }

        @media (max-width: 1024px) {
            .main { grid-template-columns: 1fr; }
            .stat-strip { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); z-index: 99; }
            .sidebar-overlay.open { display: block; }
            .main { margin-left: 0; padding: 16px; }
            .course-grid { grid-template-columns: 1fr; }
            .stat-strip { grid-template-columns: 1fr 1fr; }
            .mobile-toggle { display: flex; }
            .search-box { display: none; }
        }

        @media (max-width: 480px) {
            .stat-strip { grid-template-columns: 1fr; }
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

    <div class="layout">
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
                <a href="dashboard.php" class="nav-link active">
                    <i class="fas fa-th-large"></i> Dashboard
                </a>

                <div class="nav-label">Content</div>
                <a href="add_course.php" class="nav-link">
                    <i class="fas fa-plus-circle"></i> Add Course
                </a>
                <a href="upload_pdf.php" class="nav-link">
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
                    <div class="sidebar-avatar"><?= $adminInitial ?></div>
                    <div>
                        <div class="sidebar-user-name"><?= htmlspecialchars($adminName) ?></div>
                        <div class="sidebar-user-role">Super Admin</div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Area -->
        <div class="main">
            <!-- Topbar -->
            <div class="page-top anim d1">
                <div style="display:flex;align-items:center;gap:14px;">
                    <button class="icon-btn mobile-toggle" onclick="toggleSidebar()" aria-label="Menu">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="page-title">
                        <h1>My Courses</h1>
                        <p class="greeting"><?= $greeting ?>, <strong><?= htmlspecialchars($adminName) ?></strong> — Manage and monitor all your courses</p>
                    </div>
                </div>
                <div class="top-actions">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search courses...">
                    </div>
                    <button class="icon-btn" aria-label="Notifications">
                        <i class="fas fa-bell"></i>
                        <span class="notif-dot"></span>
                    </button>
                </div>
            </div>

            <!-- Stat Strip -->
            <div class="stat-strip">
                <div class="mini-stat anim d2">
                    <div class="mini-stat-icon" style="background:#eef2ff;color:var(--accent);">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="mini-stat-value" data-target="<?= $totalStudents ?>">0</div>
                        <div class="mini-stat-label">Students</div>
                    </div>
                </div>
                <div class="mini-stat anim d3">
                    <div class="mini-stat-icon" style="background:#ecfdf5;color:#10b981;">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div>
                        <div class="mini-stat-value" data-target="<?= $totalCourses ?>">0</div>
                        <div class="mini-stat-label">Courses</div>
                    </div>
                </div>
                <div class="mini-stat anim d4">
                    <div class="mini-stat-icon" style="background:#ecfeff;color:#06b6d4;">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div>
                        <div class="mini-stat-value" data-target="<?= $totalEnrollments ?>">0</div>
                        <div class="mini-stat-label">Enrollments</div>
                    </div>
                </div>
                <div class="mini-stat anim d5">
                    <div class="mini-stat-icon" style="background:#fff7ed;color:#f59e0b;">
                        <i class="fas fa-award"></i>
                    </div>
                    <div>
                        <div class="mini-stat-value" data-target="<?= $certificatesIssued ?>">0</div>
                        <div class="mini-stat-label">Certificates</div>
                    </div>
                </div>
            </div>

            <!-- Center Content -->
            <div class="center-content">
                <!-- Courses -->
                <div class="anim d6">
                    <div class="section-header">
                        <h2>All Courses</h2>
                        <a href="add_course.php"><i class="fas fa-plus" style="margin-right:4px;font-size:10px;"></i> Add New</a>
                    </div>
                    <div class="course-grid">
                        <?php
                        $displayCourses = array_slice($courses, 0, 6);
                        if (empty($displayCourses)):
                        ?>
                        <div style="grid-column:1/-1;text-align:center;padding:60px 20px;color:var(--text-muted);">
                            <i class="fas fa-inbox" style="font-size:36px;margin-bottom:12px;display:block;opacity:0.3;"></i>
                            <p style="font-size:14px;font-weight:500;">No courses yet</p>
                            <a href="add_course.php" style="color:var(--accent);font-size:13px;font-weight:600;text-decoration:none;margin-top:8px;display:inline-block;">Create your first course</a>
                        </div>
                        <?php
                        else:
                        foreach ($displayCourses as $idx => $course):
                            $colors = $courseColors[$idx % count($courseColors)];
                            $icon = $courseIcons[$idx % count($courseIcons)];
                            $level = $levelLabels[$idx % count($levelLabels)];
                            $levelClass = 'level-' . strtolower($level);
                            $progresses = [79, 30, 100, 45, 62, 15];
                            $progress = $progresses[$idx % count($progresses)];
                        ?>
                        <div class="course-card anim d<?= $idx + 6 ?>">
                            <div class="course-card-banner" style="background:linear-gradient(135deg, <?= $colors[0] ?>, <?= $colors[1] ?>);">
                                <i class="fas <?= $icon ?>"></i>
                            </div>
                            <div class="course-card-body">
                                <div class="course-card-top">
                                    <div class="course-card-title"><?= htmlspecialchars($course['title']) ?></div>
                                    <span class="course-level <?= $levelClass ?>"><?= $level ?></span>
                                </div>
                                <div class="course-card-meta">
                                    <span><i class="fas fa-users"></i> <?= $course['student_count'] ?> students</span>
                                    <span><i class="fas fa-calendar"></i> <?= date('M d, Y', strtotime($course['created_at'])) ?></span>
                                </div>
                                <div class="progress-row">
                                    <div class="progress-track">
                                        <div class="progress-fill" data-width="<?= $progress ?>" style="background:linear-gradient(90deg, <?= $colors[0] ?>, <?= $colors[1] ?>);"></div>
                                    </div>
                                    <span class="progress-pct"><?= $progress ?>%</span>
                                </div>
                                <div class="course-card-actions">
                                    <button class="card-btn card-btn-primary"><i class="fas fa-eye"></i> View</button>
                                    <a href="delete_course.php?id=<?= $course['id'] ?>" class="card-btn card-btn-danger" onclick="return confirm('Delete this course?')"><i class="fas fa-trash-can"></i></a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>

                <!-- Assignments / Recent Submissions -->
                <div class="anim d9">
                    <div class="section-header">
                        <h2>Recent Submissions</h2>
                        <a href="#">View All</a>
                    </div>
                    <div class="assignment-list">
                        <?php if(!empty($assignments)): ?>
                            <?php foreach($assignments as $a):
                                $statuses = ['pending', 'submitted', 'graded'];
                                $status = $statuses[array_rand($statuses)];
                                $statusClass = 'status-' . $status;
                                $statusText = ucfirst($status);
                                $dotColor = $status === 'pending' ? '#f59e0b' : ($status === 'submitted' ? '#6366f1' : '#10b981');
                            ?>
                            <div class="assignment-item">
                                <div class="assign-dot" style="background:<?= $dotColor ?>"></div>
                                <div class="assign-info">
                                    <div class="assign-title"><?= htmlspecialchars($a['student_name']) ?> — Quiz</div>
                                    <div class="assign-sub"><?= htmlspecialchars($a['course_title']) ?></div>
                                </div>
                                <span class="assign-status <?= $statusClass ?>"><?= $statusText ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align:center;padding:40px;color:var(--text-muted);font-size:13px;">
                                <i class="fas fa-clipboard-check" style="font-size:24px;margin-bottom:8px;display:block;opacity:0.3;"></i>
                                No submissions yet
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Sidebar -->
            <div class="right-sidebar">
                <!-- Profile -->
                <div class="widget anim d7">
                    <div class="widget-body">
                        <div class="profile-widget">
                            <div class="profile-avatar"><?= $adminInitial ?></div>
                            <div class="profile-name"><?= htmlspecialchars($adminName) ?></div>
                            <div class="profile-role">Super Administrator</div>
                            <div class="profile-stats">
                                <div class="profile-stat-item">
                                    <div class="profile-stat-val"><?= $totalCourses ?></div>
                                    <div class="profile-stat-lbl">Courses</div>
                                </div>
                                <div class="profile-stat-item">
                                    <div class="profile-stat-val"><?= $totalStudents ?></div>
                                    <div class="profile-stat-lbl">Students</div>
                                </div>
                                <div class="profile-stat-item">
                                    <div class="profile-stat-val"><?= $certificatesIssued ?></div>
                                    <div class="profile-stat-lbl">Certs</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Schedule -->
                <div class="widget anim d8">
                    <div class="widget-header"><i class="fas fa-calendar-day" style="margin-right:8px;color:var(--text-muted);font-size:13px;"></i>Today's Schedule</div>
                    <div class="widget-body">
                        <?php
                        $scheduleTimes = ['09:00', '12:00', '15:30'];
                        $scheduleSubs = ['Room 101', 'Online', 'Lab B'];
                        $scheduleColors = ['#6366f1', '#ec4899', '#06b6d4'];
                        foreach($todaySchedule as $si => $sc):
                        ?>
                        <div class="schedule-item">
                            <div class="schedule-time"><?= $scheduleTimes[$si] ?></div>
                            <div class="schedule-bar" style="background:<?= $scheduleColors[$si] ?>"></div>
                            <div class="schedule-info">
                                <div class="schedule-title"><?= htmlspecialchars($sc['title']) ?></div>
                                <div class="schedule-sub"><?= $scheduleSubs[$si] ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Reminders -->
                <div class="widget anim d10">
                    <div class="widget-header"><i class="fas fa-bell" style="margin-right:8px;color:var(--text-muted);font-size:13px;"></i>Reminders</div>
                    <div class="widget-body">
                        <?php foreach($reminders as $r): ?>
                        <div class="reminder-item">
                            <div class="reminder-icon" style="background:<?= $r['color'] ?>15;color:<?= $r['color'] ?>;">
                                <i class="fas <?= $r['icon'] ?>"></i>
                            </div>
                            <div>
                                <div class="reminder-text"><?= $r['text'] ?></div>
                                <div class="reminder-time"><?= $r['time'] ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function animateCounters() {
            document.querySelectorAll('.mini-stat-value[data-target]').forEach(el => {
                const target = parseInt(el.dataset.target);
                const duration = 1000;
                const start = performance.now();

                function tick(now) {
                    const p = Math.min((now - start) / duration, 1);
                    const ease = 1 - Math.pow(1 - p, 3);
                    el.textContent = Math.round(target * ease).toLocaleString();
                    if (p < 1) requestAnimationFrame(tick);
                }
                requestAnimationFrame(tick);
            });
        }

        function animateBars() {
            document.querySelectorAll('.progress-fill[data-width]').forEach(bar => {
                setTimeout(() => {
                    bar.style.width = bar.dataset.width + '%';
                }, 500);
            });
        }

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

        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(animateCounters, 300);
            animateBars();
        });
    </script>
</body>
</html>