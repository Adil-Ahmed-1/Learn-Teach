<?php
require_once '../Backend/includes/config.php';
require_once '../Backend/includes/functions.php';
requireLogin();

// --- FETCH CURRENT USER ---
 $currentUser = null;
try {
    $userStmt = $pdo->prepare("SELECT id, name, email FROM users WHERE id = ?");
    $userStmt->execute([$_SESSION['user_id']]);
    $currentUser = $userStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

 $studentName  = $currentUser['name']  ?? $_SESSION['name']  ?? 'Student';
 $studentEmail = $currentUser['email'] ?? $_SESSION['email'] ?? '';
 $studentInitial = strtoupper(substr($studentName, 0, 1));

// --- FETCH ENROLLED COURSES ---
 $myCourses = [];
 $totalEnrolled = 0;
 $totalMaterials = 0;

try {
    $stmt = $pdo->prepare("
        SELECT c.*, e.enrolled_at,
               (SELECT COUNT(*) FROM pdfs WHERE pdfs.course_id = c.id) as pdf_count
        FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        WHERE e.user_id = ?
        ORDER BY e.enrolled_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $myCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalEnrolled = count($myCourses);

    foreach ($myCourses as $c) {
        $totalMaterials += intval($c['pdf_count'] ?? 0);
    }
} catch (PDOException $e) {
    // enrollments or pdfs table doesn't exist
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - Web-Teach</title>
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
        .user-dropdown__arrow { font-size: 10px; color: var(--text-muted); margin-left: 4px; transition: transform 0.2s; }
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
        .page-content { max-width: 1000px; margin: 0 auto; padding: 32px 24px 80px; }

        /* ========== BREADCRUMB ========== */
        .breadcrumb {
            display: flex; align-items: center; gap: 8px;
            font-size: 13px; color: var(--text-muted); margin-bottom: 24px;
        }
        .breadcrumb a { color: var(--accent); text-decoration: none; font-weight: 500; }
        .breadcrumb a:hover { text-decoration: underline; }
        .breadcrumb i { font-size: 9px; }

        /* ========== PAGE HEADER ========== */
        .page-header {
            display: flex; align-items: flex-end; justify-content: space-between;
            margin-bottom: 28px; gap: 16px; flex-wrap: wrap;
            animation: fadeUp 0.4s ease;
        }
        .page-header h1 { font-size: 28px; font-weight: 800; letter-spacing: -0.5px; }
        .page-header p { font-size: 14px; color: var(--text-muted); margin-top: 4px; }

        /* ========== WELCOME BAR ========== */
        .welcome-bar {
            display: flex; align-items: center; gap: 14px;
            padding: 16px 20px; background: var(--accent-light);
            border: 1px solid #c7d2fe; border-radius: var(--radius-sm);
            margin-bottom: 24px; animation: fadeUp 0.4s ease 0.05s both;
        }
        .welcome-bar__avatar {
            width: 42px; height: 42px; border-radius: 50%; flex-shrink: 0;
            background: linear-gradient(135deg, var(--accent), #818cf8);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 700; font-size: 16px;
        }
        .welcome-bar__text { font-size: 14px; color: #3730a3; line-height: 1.5; }
        .welcome-bar__text strong { font-weight: 700; }

        /* ========== STATS ========== */
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 28px; }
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
        .stat-card__value { font-size: 28px; font-weight: 800; }
        .stat-card__label { font-size: 12px; color: var(--text-muted); font-weight: 500; margin-top: 2px; }

        /* ========== COURSE GRID ========== */
        .course-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .course-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); box-shadow: var(--shadow);
            overflow: hidden; transition: all 0.3s ease;
            text-decoration: none; color: var(--text-dark);
            display: flex; flex-direction: column;
            animation: fadeUp 0.5s ease both;
        }
        .course-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.1);
            border-color: var(--accent);
        }
        .course-card__image {
            width: 100%; height: 180px; position: relative;
            background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
            overflow: hidden; flex-shrink: 0;
        }
        .course-card__image img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s; }
        .course-card:hover .course-card__image img { transform: scale(1.05); }
        .course-card__image--empty {
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            height: 100%; color: var(--accent); opacity: 0.3; gap: 8px;
        }
        .course-card__image--empty i { font-size: 36px; }
        .course-card__image--empty span { font-size: 11px; font-weight: 600; }
        .course-card__badge {
            position: absolute; top: 12px; right: 12px;
            display: inline-flex; align-items: center; gap: 5px;
            font-size: 10px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.6px; padding: 4px 10px;
            border-radius: 6px; background: rgba(255,255,255,0.92);
            backdrop-filter: blur(4px); color: var(--success);
            border: 1px solid #d1fae5;
        }
        .course-card__badge i { font-size: 7px; }
        .course-card__pdf-badge {
            position: absolute; top: 12px; left: 12px;
            display: inline-flex; align-items: center; gap: 5px;
            font-size: 10.5px; font-weight: 600; padding: 4px 10px;
            border-radius: 6px; background: rgba(255,255,255,0.92);
            backdrop-filter: blur(4px); color: var(--error);
            border: 1px solid #fecaca;
        }
        .course-card__pdf-badge i { font-size: 10px; }
        .course-card__body { padding: 20px; flex: 1; display: flex; flex-direction: column; }
        .course-card__title {
            font-size: 16px; font-weight: 700; margin-bottom: 8px;
            line-height: 1.4; display: -webkit-box;
            -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
        }
        .course-card__desc {
            font-size: 13px; color: var(--text-body); line-height: 1.6;
            margin-bottom: 16px; flex: 1;
            display: -webkit-box;
            -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
        }
        .course-card__footer {
            display: flex; align-items: center; justify-content: space-between;
            padding-top: 14px; border-top: 1px solid var(--border);
        }
        .course-card__meta {
            display: flex; align-items: center; gap: 6px;
            font-size: 12px; color: var(--text-muted);
        }
        .course-card__meta i { font-size: 11px; }
        .course-card__action {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 12.5px; font-weight: 600; color: var(--accent);
            transition: gap 0.2s;
        }
        .course-card:hover .course-card__action { gap: 10px; }
        .course-card__action i { font-size: 11px; transition: transform 0.2s; }
        .course-card:hover .course-card__action i { transform: translateX(3px); }

        /* ========== EMPTY STATE ========== */
        .empty-state {
            text-align: center; padding: 80px 24px; color: var(--text-muted);
            animation: fadeUp 0.5s ease 0.15s both;
        }
        .empty-state__icon {
            width: 80px; height: 80px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 32px; margin-bottom: 20px;
            background: var(--accent-light); color: var(--accent);
            opacity: 0.6;
        }
        .empty-state h3 { font-size: 20px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px; }
        .empty-state p { font-size: 14px; margin-bottom: 24px; line-height: 1.6; max-width: 360px; margin-left: auto; margin-right: auto; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            font-family: inherit; font-size: 14px; font-weight: 600;
            padding: 13px 26px; border-radius: var(--radius-sm);
            border: none; cursor: pointer; transition: all 0.25s;
            text-decoration: none; position: relative; overflow: hidden;
        }
        .btn--primary { background: var(--accent); color: #fff; box-shadow: 0 4px 14px rgba(99,102,241,0.3); }
        .btn--primary:hover { background: var(--accent-hover); transform: translateY(-2px); box-shadow: 0 6px 20px rgba(99,102,241,0.35); }
        .btn--ghost { background: var(--bg-card); color: var(--text-body); border: 1.5px solid var(--border); }
        .btn--ghost:hover { border-color: #cbd5e1; background: #f8fafc; }
        .btn i { font-size: 14px; }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 900px) {
            .course-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .navbar { padding: 0 16px; }
            .navbar-links { display: none; }
            .mobile-menu-btn { display: flex; }
            .user-dropdown__info { display: none; }
            .page-content { padding: 20px 16px 60px; }
            .page-header h1 { font-size: 22px; }
            .stats-row { grid-template-columns: 1fr; }
            .course-card__image { height: 160px; }
        }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="navbar-left">
            <a href="index.php" class="navbar-logo">
                <div class="navbar-logo-icon">L</div>
                <span>Web-Teach</span>
            </a>
            <div class="navbar-links">
                <a href="index.php" class="navbar-link">Home</a>
                <a href="courses.php" class="navbar-link">Courses</a>
                <a href="my-courses.php" class="navbar-link active">My Courses</a>
            </div>
        </div>
        <div class="navbar-right">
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
                    <a href="my-courses.php" class="dropdown-item"><i class="fas fa-book-open"></i> My Courses</a>
                    <a href="profile.php" class="dropdown-item"><i class="fas fa-user"></i> My Profile</a>
                    <div class="dropdown-divider"></div>
                    <a href="../logout.php" class="dropdown-item dropdown-item--danger"><i class="fas fa-arrow-right-from-bracket"></i> Logout</a>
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
            <span>My Courses</span>
        </div>

        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1>My Courses</h1>
                <p>Courses you're enrolled in and your learning progress</p>
            </div>
            <a href="courses.php" class="btn btn--ghost">
                <i class="fas fa-compass"></i> Browse All
            </a>
        </div>

        <!-- Welcome -->
        <div class="welcome-bar">
            <div class="welcome-bar__avatar"><?= $studentInitial ?></div>
            <div class="welcome-bar__text">
                Hey <strong><?= htmlspecialchars($studentName) ?></strong>, you're enrolled in <strong><?= $totalEnrolled ?></strong> course<?= $totalEnrolled !== 1 ? 's' : '' ?>. Keep learning!
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-card__icon stat-card__icon--purple"><i class="fas fa-book-open"></i></div>
                <div class="stat-card__value"><?= $totalEnrolled ?></div>
                <div class="stat-card__label">Enrolled Courses</div>
            </div>
            <div class="stat-card">
                <div class="stat-card__icon stat-card__icon--red"><i class="fas fa-file-pdf"></i></div>
                <div class="stat-card__value"><?= $totalMaterials ?></div>
                <div class="stat-card__label">Total Materials</div>
            </div>
            <div class="stat-card">
                <div class="stat-card__icon stat-card__icon--green"><i class="fas fa-fire"></i></div>
                <div class="stat-card__value" style="font-size:18px;">Active</div>
                <div class="stat-card__label">Your Status</div>
            </div>
        </div>

        <!-- Course Grid -->
        <?php if(count($myCourses) > 0): ?>
        <div class="course-grid">
            <?php foreach($myCourses as $i => $c): ?>
            <a href="course-details.php?id=<?= $c['id'] ?>" class="course-card" style="animation-delay: <?= 0.1 + ($i * 0.06) ?>s;">
                <div class="course-card__image">
                    <?php if(!empty($c['image'])): ?>
                        <img src="../Backend/assets/uploads/<?= $c['image'] ?>" alt="<?= htmlspecialchars($c['title']) ?>">
                    <?php else: ?>
                        <div class="course-card__image--empty">
                            <i class="fas fa-image"></i>
                            <span>No Image</span>
                        </div>
                    <?php endif; ?>

                    <div class="course-card__badge">
                        <i class="fas fa-circle"></i> Enrolled
                    </div>

                    <?php if(intval($c['pdf_count'] ?? 0) > 0): ?>
                    <div class="course-card__pdf-badge">
                        <i class="fas fa-file-pdf"></i> <?= $c['pdf_count'] ?> PDFs
                    </div>
                    <?php endif; ?>
                </div>

                <div class="course-card__body">
                    <div class="course-card__title"><?= htmlspecialchars($c['title']) ?></div>
                    <div class="course-card__desc"><?= htmlspecialchars($c['description']) ?></div>

                    <div class="course-card__footer">
                        <div class="course-card__meta">
                            <i class="fas fa-calendar"></i>
                            <?= date('M d, Y', strtotime($c['enrolled_at'])) ?>
                        </div>
                        <div class="course-card__action">
                            View Details <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state">
            <div class="empty-state__icon"><i class="fas fa-book-open-reader"></i></div>
            <h3>No Courses Yet</h3>
            <p>You haven't enrolled in any courses yet. Browse our available courses and start learning today!</p>
            <a href="courses.php" class="btn btn--primary">
                <i class="fas fa-compass"></i> Explore Courses
            </a>
        </div>
        <?php endif; ?>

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
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') document.getElementById('userDropdown').classList.remove('open');
        });
    </script>
</body>
</html>