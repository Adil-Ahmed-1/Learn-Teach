<?php
require_once '../includes/config.php';
requireAdmin();

// Get all subscribers
 $subscribers = $pdo->query("SELECT email, subscribed_at FROM subscribers ORDER BY id DESC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if (empty($subject) || empty($message)) {
        $error = "Subject and message are both required.";
    } else {
        // Add to email queue
        $stmt = $pdo->prepare("INSERT INTO email_queue (subject, message, recipient_email, status) VALUES (?, ?, ?, 'pending')");
        
        $queuedCount = 0;
        foreach ($subscribers as $subscriber) {
            if ($stmt->execute([$subject, $message, $subscriber['email']])) {
                $queuedCount++;
            }
        }
        
        // Simple mail function
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: noreply@learnhub.com" . "\r\n";
        
        $sentCount = 0;
        foreach ($subscribers as $subscriber) {
            if (mail($subscriber['email'], $subject, $message, $headers)) {
                $sentCount++;
            }
        }
        
        $success = "Campaign queued for {$queuedCount} subscribers. {$sentCount} emails sent instantly.";
    }
}

// Recent queue stats
 $pendingCount = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status='pending'")->fetchColumn();
 $sentQueueCount = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status='sent'")->fetchColumn();
 $totalSent = $pdo->query("SELECT COUNT(*) FROM email_queue")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Marketing - Web-Teach Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tiny.cloud/1/YOUR_API_KEY/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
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
        .breadcrumb { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--text-muted); }
        .breadcrumb a { color: var(--accent); text-decoration: none; font-weight: 600; }
        .breadcrumb i { font-size: 8px; }

        /* ========== STATS GRID ========== */
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }
        .stat-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 22px 24px;
            box-shadow: var(--shadow);
            display: flex; align-items: center; gap: 16px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .stat-icon {
            width: 48px; height: 48px; border-radius: 12px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center; font-size: 18px;
        }
        .stat-icon--purple { background: var(--accent-light); color: var(--accent); }
        .stat-icon--green { background: #ecfdf5; color: var(--success); }
        .stat-icon--amber { background: var(--warning-bg); color: var(--warning); }
        .stat-value { font-size: 26px; font-weight: 800; line-height: 1; }
        .stat-label { font-size: 12px; color: var(--text-muted); font-weight: 500; margin-top: 4px; }

        /* ========== CARDS ========== */
        .form-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); box-shadow: var(--shadow);
            overflow: hidden; margin-bottom: 24px;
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
        .form-card-header h2 { font-size: 16px; font-weight: 700; }
        .form-card-header p { font-size: 12px; color: var(--text-muted); margin-top: 2px; }
        .form-card-body { padding: 28px; }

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
        .alert__close {
            margin-left: auto; background: none; border: none;
            color: inherit; opacity: 0.4; cursor: pointer; padding: 2px;
            font-size: 13px; transition: opacity 0.2s; flex-shrink: 0;
        }
        .alert__close:hover { opacity: 0.8; }

        /* ========== FORM ========== */
        .form-group { margin-bottom: 22px; }
        .form-label {
            display: flex; align-items: center; gap: 6px;
            font-size: 13px; font-weight: 600; color: var(--text-dark); margin-bottom: 8px;
        }
        .req { color: var(--error); }
        .form-input {
            width: 100%; background: var(--bg); border: 1.5px solid var(--border);
            border-radius: var(--radius-sm); padding: 13px 16px;
            font-family: inherit; font-size: 14px; color: var(--text-dark);
            transition: all 0.2s; outline: none;
        }
        .form-input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1); background: #fff;
        }
        .form-hint { font-size: 12px; color: var(--text-muted); margin-top: 6px; display: flex; align-items: center; gap: 5px; }
        .form-hint i { font-size: 11px; }
        .subject-counter {
            font-size: 11px; font-family: 'JetBrains Mono', monospace;
            color: var(--text-muted); margin-top: 6px; text-align: right;
            transition: color 0.2s;
        }

        /* ========== TINYMCE WRAPPER ========== */
        .editor-wrapper {
            border: 1.5px solid var(--border); border-radius: var(--radius-sm);
            overflow: hidden; transition: border-color 0.2s, box-shadow 0.2s;
            background: #fff;
        }
        .editor-wrapper:focus-within {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
        }
        .tox-tinymce { border: none !important; border-radius: 0 !important; }
        .tox .tox-toolbar__primary { background: #fafafa !important; border-bottom: 1px solid var(--border) !important; }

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
        .btn--primary:active { transform: translateY(0); }
        .btn--success { background: var(--success); color: #fff; box-shadow: 0 4px 12px rgba(16,185,129,0.25); }
        .btn--success:hover { background: #059669; transform: translateY(-1px); box-shadow: 0 6px 16px rgba(16,185,129,0.3); }
        .btn--ghost { background: #fff; color: var(--text-body); border: 1.5px solid var(--border); }
        .btn--ghost:hover { border-color: #cbd5e1; background: #f8fafc; }
        .btn--danger { background: var(--error); color: #fff; box-shadow: 0 4px 12px rgba(239,68,68,0.25); }
        .btn--danger:hover { background: #dc2626; transform: translateY(-1px); }

        .btn--loading .btn__text { opacity: 0; }
        .btn--loading .btn__spinner { display: block; }
        .btn__spinner {
            display: none; position: absolute;
            width: 20px; height: 20px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: #fff; border-radius: 50%;
            animation: spin 0.6s linear infinite;
        }
        .btn-icon { width: 34px; height: 34px; padding: 0; font-size: 13px; }

        /* ========== SUBSCRIBER LIST ========== */
        .subscriber-list { max-height: 320px; overflow-y: auto; }
        .subscriber-item {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 0; border-bottom: 1px solid #f1f5f9;
            transition: background 0.15s;
        }
        .subscriber-item:last-child { border-bottom: none; }
        .subscriber-avatar {
            width: 34px; height: 34px; border-radius: 8px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 700; color: #fff;
        }
        .subscriber-email { font-size: 13px; font-weight: 500; color: var(--text-dark); }
        .subscriber-date { font-size: 11px; color: var(--text-muted); margin-top: 1px; }
        .empty-subscribers {
            text-align: center; padding: 36px 20px; color: var(--text-muted);
        }
        .empty-subscribers i { font-size: 28px; display: block; margin-bottom: 10px; opacity: 0.4; }

        /* ========== CONFIRM MODAL ========== */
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
        .modal-header {
            padding: 24px 24px 0; text-align: center;
        }
        .modal-icon {
            width: 56px; height: 56px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 24px; margin-bottom: 16px;
        }
        .modal-icon--warning { background: var(--warning-bg); color: var(--warning); }
        .modal-title { font-size: 18px; font-weight: 700; margin-bottom: 8px; }
        .modal-desc { font-size: 14px; color: var(--text-body); line-height: 1.6; }
        .modal-desc strong { color: var(--text-dark); }
        .modal-footer {
            padding: 20px 24px 24px;
            display: flex; gap: 10px;
        }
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
            animation: toastIn 0.4s ease;
            min-width: 300px; max-width: 420px;
        }
        .toast--success { border-left: 4px solid var(--success); }
        .toast--success i { color: var(--success); }
        .toast--error { border-left: 4px solid var(--error); }
        .toast--error i { color: var(--error); }
        .toast i { font-size: 18px; flex-shrink: 0; }
        .toast__msg { flex: 1; line-height: 1.4; }
        .toast__close {
            background: none; border: none; color: var(--text-muted);
            cursor: pointer; padding: 4px; font-size: 12px;
            transition: color 0.2s;
        }
        .toast__close:hover { color: var(--text-dark); }
        .toast.removing { animation: toastOut 0.3s ease forwards; }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 1024px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0; padding: 20px 16px 40px; }
            .mobile-toggle { display: flex; }
            .form-card-header { flex-direction: column; align-items: flex-start; gap: 10px; }
            .page-top { flex-direction: column; align-items: flex-start; gap: 10px; }
            .stats-grid { grid-template-columns: 1fr; }
            .modal-footer { flex-direction: column-reverse; }
        }

        @keyframes alertSlide { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes modalSlide { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        @keyframes toastIn { from { opacity: 0; transform: translateX(40px); } to { opacity: 1; transform: translateX(0); } }
        @keyframes toastOut { to { opacity: 0; transform: translateX(40px); } }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- Confirm Modal -->
    <div class="modal-overlay" id="confirmModal">
        <div class="modal-box">
            <div class="modal-header">
                <div class="modal-icon modal-icon--warning">
                    <i class="fas fa-paper-plane"></i>
                </div>
                <div class="modal-title">Send Email Campaign?</div>
                <div class="modal-desc">
                    This will send your email to <strong id="modalCount"><?= count($subscribers) ?></strong> subscribers.
                    This action cannot be undone.
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn--ghost" onclick="closeModal()">Cancel</button>
                <button class="btn btn--success" id="modalConfirmBtn" onclick="confirmSend()">
                    <span class="btn__text"><i class="fas fa-paper-plane"></i> Yes, Send Now</span>
                    <span class="btn__spinner"></span>
                </button>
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
                <a href="add_course.php" class="nav-link"><i class="fas fa-graduation-cap"></i> Courses</a>
                <a href="upload_pdf.php" class="nav-link"><i class="fas fa-file-arrow-up"></i> Upload PDF</a>
                <div class="nav-label">Marketing</div>
                <a href="email_marketing.php" class="nav-link active"><i class="fas fa-envelope-open-text"></i> Email Marketing</a>
                <div class="nav-label">Management</div>
                <a href="manage_students.php" class="nav-link"><i class="fas fa-users"></i> Students</a>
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
                            <span>Email Marketing</span>
                        </div>
                        <h1>Email Marketing</h1>
                        <p>Compose and send email campaigns to your subscribers</p>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon stat-icon--purple"><i class="fas fa-users"></i></div>
                    <div>
                        <div class="stat-value"><?= count($subscribers) ?></div>
                        <div class="stat-label">Total Subscribers</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon stat-icon--amber"><i class="fas fa-clock"></i></div>
                    <div>
                        <div class="stat-value"><?= $pendingCount ?></div>
                        <div class="stat-label">Pending in Queue</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon stat-icon--green"><i class="fas fa-check-double"></i></div>
                    <div>
                        <div class="stat-value"><?= $sentQueueCount ?></div>
                        <div class="stat-label">Emails Sent</div>
                    </div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 340px; gap: 24px; align-items: start;">

                <!-- Compose Section -->
                <div>
                    <div class="form-card">
                        <div class="form-card-header">
                            <div class="form-card-header-left">
                                <div class="form-card-header-icon form-card-header-icon--purple">
                                    <i class="fas fa-pen-nib"></i>
                                </div>
                                <div>
                                    <h2>Compose Campaign</h2>
                                    <p>Write your email subject and body</p>
                                </div>
                            </div>
                        </div>
                        <div class="form-card-body">

                            <?php if(isset($error)): ?>
                            <div class="alert alert--error">
                                <i class="fas fa-exclamation-circle"></i>
                                <span><?= $error ?></span>
                                <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                            </div>
                            <?php endif; ?>

                            <form method="POST" id="emailForm">
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-heading" style="font-size:12px; color:var(--text-muted);"></i>
                                        Email Subject <span class="req">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="subject"
                                        class="form-input"
                                        placeholder="e.g. New Course Launch — 50% Off!"
                                        required
                                        maxlength="200"
                                        id="subjectInput"
                                    >
                                    <div class="subject-counter" id="subjectCounter">0 / 200</div>
                                    <div class="form-hint">
                                        <i class="fas fa-lightbulb"></i>
                                        Keep it short and catchy for better open rates
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-align-left" style="font-size:12px; color:var(--text-muted);"></i>
                                        Email Body <span class="req">*</span>
                                    </label>
                                    <div class="editor-wrapper">
                                        <textarea name="message" id="message" required></textarea>
                                    </div>
                                    <div class="form-hint" style="margin-top:8px;">
                                        <i class="fas fa-info-circle"></i>
                                        Use the toolbar to format text, add links, images, and more
                                    </div>
                                </div>

                                <div style="display:flex; gap:10px; margin-top:24px;">
                                    <button type="button" class="btn btn--success" id="sendBtn" onclick="openModal()">
                                        <span class="btn__text"><i class="fas fa-paper-plane"></i> Send Campaign</span>
                                        <span class="btn__spinner"></span>
                                    </button>
                                    <button type="reset" class="btn btn--ghost" onclick="resetEditor()">
                                        <i class="fas fa-rotate-left"></i> Clear
                                    </button>
                                    <a href="dashboard.php" class="btn btn--ghost" style="margin-left:auto;">
                                        <i class="fas fa-arrow-left"></i> Back
                                    </a>
                                </div>
                            </form>

                        </div>
                    </div>
                </div>

                <!-- Subscribers Sidebar -->
                <div>
                    <div class="form-card">
                        <div class="form-card-header">
                            <div class="form-card-header-left">
                                <div class="form-card-header-icon form-card-header-icon--green">
                                    <i class="fas fa-user-group"></i>
                                </div>
                                <div>
                                    <h2>Subscribers</h2>
                                    <p><?= count($subscribers) ?> active</p>
                                </div>
                            </div>
                        </div>
                        <div class="form-card-body" style="padding:16px 24px 20px;">
                            <?php if(count($subscribers) > 0): ?>
                                <div class="subscriber-list">
                                    <?php
                                        $colors = [
                                            'linear-gradient(135deg, #6366f1, #818cf8)',
                                            'linear-gradient(135deg, #06b6d4, #22d3ee)',
                                            'linear-gradient(135deg, #10b981, #34d399)',
                                            'linear-gradient(135deg, #f59e0b, #fbbf24)',
                                            'linear-gradient(135deg, #ef4444, #f87171)',
                                            'linear-gradient(135deg, #8b5cf6, #a78bfa)',
                                            'linear-gradient(135deg, #ec4899, #f472b6)',
                                        ];
                                    ?>
                                    <?php foreach($subscribers as $i => $sub): ?>
                                    <div class="subscriber-item">
                                        <div class="subscriber-avatar" style="background:<?= $colors[$i % count($colors)] ?>;">
                                            <?= strtoupper(substr($sub['email'], 0, 1)) ?>
                                        </div>
                                        <div style="min-width:0; flex:1;">
                                            <div class="subscriber-email" style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= htmlspecialchars($sub['email']) ?></div>
                                            <div class="subscriber-date">
                                                <?= date('M d, Y', strtotime($sub['subscribed_at'])) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty-subscribers">
                                    <i class="fas fa-inbox"></i>
                                    <p style="font-size:13px;">No subscribers yet</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Quick Info Card -->
                    <div class="form-card" style="margin-top:16px;">
                        <div class="form-card-body" style="padding:20px 24px;">
                            <div style="display:flex; align-items:center; gap:10px; margin-bottom:14px;">
                                <i class="fas fa-circle-info" style="color:var(--info); font-size:16px;"></i>
                                <span style="font-size:13px; font-weight:700; color:var(--text-dark);">Sending Info</span>
                            </div>
                            <div style="font-size:12.5px; color:var(--text-body); line-height:1.8;">
                                <div style="display:flex; align-items:flex-start; gap:8px; margin-bottom:8px;">
                                    <i class="fas fa-check" style="color:var(--success); margin-top:4px; font-size:10px;"></i>
                                    <span>Emails are queued and sent instantly</span>
                                </div>
                                <div style="display:flex; align-items:flex-start; gap:8px; margin-bottom:8px;">
                                    <i class="fas fa-check" style="color:var(--success); margin-top:4px; font-size:10px;"></i>
                                    <span>HTML formatting is fully supported</span>
                                </div>
                                <div style="display:flex; align-items:flex-start; gap:8px; margin-bottom:8px;">
                                    <i class="fas fa-check" style="color:var(--success); margin-top:4px; font-size:10px;"></i>
                                    <span>Queue status tracked in database</span>
                                </div>
                                <div style="display:flex; align-items:flex-start; gap:8px;">
                                    <i class="fas fa-triangle-exclamation" style="color:var(--warning); margin-top:4px; font-size:10px;"></i>
                                    <span>For production, use PHPMailer or SMTP</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- TinyMCE Init -->
    <script>
        tinymce.init({
            selector: '#message',
            height: 340,
            menubar: false,
            branding: false,
            placeholder: 'Write your email message here...',
            plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table help wordcount',
            toolbar: 'undo redo | formatselect | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image | removeformat code help',
            content_style: `
                body { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; color: #1a1a2e; padding: 8px; line-height: 1.7; }
                p { margin: 0 0 12px; }
            `,
            skin: 'oxide',
            setup: function(editor) {
                editor.on('change', function() {
                    editor.save();
                });
            }
        });
    </script>

    <script>
        // --- Subject Counter ---
        const subjectInput = document.getElementById('subjectInput');
        const subjectCounter = document.getElementById('subjectCounter');
        if (subjectInput) {
            subjectInput.addEventListener('input', () => {
                const len = subjectInput.value.length;
                subjectCounter.textContent = `${len} / 200`;
                subjectCounter.style.color = len > 180 ? 'var(--error)' : len > 140 ? 'var(--warning)' : '';
            });
        }

        // --- Modal ---
        function openModal() {
            const subject = subjectInput.value.trim();
            const message = tinymce.activeEditor.getContent({format: 'text'}).trim();

            if (!subject) {
                showToast('error', 'Please enter an email subject.');
                subjectInput.focus();
                return;
            }
            if (!message) {
                showToast('error', 'Please write the email body.');
                tinymce.activeEditor.focus();
                return;
            }

            document.getElementById('modalCount').textContent = '<?= count($subscribers) ?>';
            document.getElementById('confirmModal').classList.add('open');
        }

        function closeModal() {
            document.getElementById('confirmModal').classList.remove('open');
        }

        function confirmSend() {
            const btn = document.getElementById('modalConfirmBtn');
            btn.classList.add('btn--loading');
            btn.disabled = true;

            // Submit the actual form
            document.getElementById('emailForm').submit();
        }

        // Close modal on overlay click
        document.getElementById('confirmModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        // Close modal on Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeModal();
        });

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

        // --- Reset ---
        function resetEditor() {
            if (tinymce.activeEditor) {
                tinymce.activeEditor.setContent('');
            }
            subjectCounter.textContent = '0 / 200';
            subjectCounter.style.color = '';
        }

        // --- Show success toast on page load (after form submit) ---
        <?php if(isset($success)): ?>
        window.addEventListener('DOMContentLoaded', () => {
            showToast('success', '<?= addslashes($success) ?>');
        });
        <?php endif; ?>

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