<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireAdmin();

 $success = '';
 $error = '';
 $csvSuccess = '';
 $csvError = '';
 $importedCount = 0;

// --- HANDLE SINGLE COURSE ADD ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['single_submit'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    if (empty($title) || empty($description)) {
        $error = "Title and description are required.";
    } else {
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $filename = time() . '_' . $_FILES['image']['name'];
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($extension, $allowed)) {
                if (!is_dir('../assets/uploads')) {
                    mkdir('../assets/uploads', 0755, true);
                }
                move_uploaded_file($_FILES['image']['tmp_name'], '../assets/uploads/' . $filename);
                $image = $filename;
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO courses (title, description, image, created_by) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$title, $description, $image, $_SESSION['user_id']])) {
            $success = "Course added successfully!";
        } else {
            $error = "Failed to add course.";
        }
    }
}

// --- HANDLE CSV BULK IMPORT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csv_submit'])) {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === 0) {
        $fileTmp = $_FILES['csv_file']['tmp_name'];
        $fileExt = strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION));
        
        if ($fileExt !== 'csv') {
            $csvError = "Please upload a valid CSV file (.csv).";
        } elseif ($_FILES['csv_file']['size'] > 5 * 1024 * 1024) {
            $csvError = "CSV file must be under 5MB.";
        } else {
            // Read and parse CSV
            $handle = fopen($fileTmp, 'r');
            if ($handle === false) {
                $csvError = "Failed to read the CSV file.";
            } else {
                // Read header row
                $headers = fgetcsv($handle, 1000, ',');
                if ($headers === false) {
                    $csvError = "CSV file is empty or corrupted.";
                } else {
                    // Normalize headers - find title and description columns
                    $headerMap = [];
                    foreach ($headers as $i => $h) {
                        $headerMap[strtolower(trim($h))] = $i;
                    }
                    
                    // Flexible column matching
                    $titleCol = null;
                    $descCol = null;
                    
                    // Try common column names for title
                    $titleKeys = ['title', 'course_title', 'course title', 'name', 'course_name', 'course name'];
                    foreach ($titleKeys as $key) {
                        if (isset($headerMap[$key])) { $titleCol = $headerMap[$key]; break; }
                    }
                    
                    // Try common column names for description
                    $descKeys = ['description', 'desc', 'course_description', 'course description', 'details', 'about'];
                    foreach ($descKeys as $key) {
                        if (isset($headerMap[$key])) { $descCol = $headerMap[$key]; break; }
                    }
                    
                    // Fallback: if not found by name, use first two columns
                    if ($titleCol === null && count($headers) >= 1) $titleCol = 0;
                    if ($descCol === null && count($headers) >= 2) $descCol = 1;
                    
                    if ($titleCol === null) {
                        $csvError = "Could not find a 'title' column. Make sure your CSV has a header row with 'title' as the column name.";
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO courses (title, description, created_by) VALUES (?, ?, ?)");
                        $importedCount = 0;
                        $skippedCount = 0;
                        $rowNum = 1;
                        $errors = [];
                        
                        while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                            $rowNum++;
                            $rowTitle = isset($row[$titleCol]) ? trim($row[$titleCol]) : '';
                            $rowDesc = $descCol !== null && isset($row[$descCol]) ? trim($row[$descCol]) : '';
                            
                            if (empty($rowTitle)) {
                                $skippedCount++;
                                continue;
                            }
                            
                            // Clean up data
                            $rowTitle = htmlspecialchars_decode($rowTitle, ENT_QUOTES);
                            $rowDesc = htmlspecialchars_decode($rowDesc, ENT_QUOTES);
                            
                            if ($stmt->execute([$rowTitle, $rowDesc, $_SESSION['user_id']])) {
                                $importedCount++;
                            } else {
                                $skippedCount++;
                                $errors[] = "Row $rowNum: " . $rowTitle;
                            }
                        }
                        fclose($handle);
                        
                        if ($importedCount > 0) {
                            $msg = "{$importedCount} course" . ($importedCount > 1 ? 's' : '') . " imported successfully!";
                            if ($skippedCount > 0) {
                                $msg .= " ({$skippedCount} skipped)";
                            }
                            $csvSuccess = $msg;
                        } else {
                            $csvError = "No courses were imported. Make sure your CSV has valid data in the title column.";
                            if (!empty($errors)) {
                                $csvError .= " Issues: " . implode(', ', array_slice($errors, 0, 3));
                            }
                        }
                    }
                }
            }
        }
    } else {
        $csvError = "Please select a CSV file to upload.";
    }
}

// --- FETCH STATS ---
 $totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
 $totalCourses = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();

// --- FETCH EXISTING COURSES ---
 $coursesStmt = $pdo->query("SELECT * FROM courses ORDER BY id DESC");
 $coursesList = $coursesStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses - Web-Teach Admin</title>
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
            padding: 16px 14px; border-top: 1px solid rgba(255,255,255,0.06);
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
        .page-title h1 { font-size: 24px; font-weight: 800; letter-spacing: -0.5px; }
        .page-title p { font-size: 13px; color: var(--text-muted); margin-top: 4px; }
        .breadcrumb {
            display: flex; align-items: center; gap: 6px;
            font-size: 12px; color: var(--text-muted);
        }
        .breadcrumb a { color: var(--accent); text-decoration: none; font-weight: 600; }
        .breadcrumb i { font-size: 8px; }

        /* ========== CARDS ========== */
        .form-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 24px;
        }
        .form-card-header {
            padding: 20px 28px;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .form-card-header-left { display: flex; align-items: center; gap: 12px; }
        .form-card-header-icon {
            width: 38px; height: 38px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px;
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
            animation: alertSlide 0.4s ease-out;
            line-height: 1.5;
        }
        .alert i { font-size: 18px; flex-shrink: 0; margin-top: 1px; }
        .alert--success { background: var(--success-bg); border: 1px solid #a7f3d0; color: #065f46; }
        .alert--error { background: var(--error-bg); border: 1px solid #fecaca; color: #991b1b; }
        .alert--info { background: var(--info-bg); border: 1px solid var(--info-border); color: #1e40af; }
        .alert--warning { background: var(--warning-bg); border: 1px solid var(--warning-border); color: #92400e; }
        .alert__close {
            margin-left: auto; background: none; border: none;
            color: inherit; opacity: 0.4; cursor: pointer; padding: 2px;
            font-size: 13px; transition: opacity 0.2s; flex-shrink: 0;
        }
        .alert__close:hover { opacity: 0.8; }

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
        .tab-btn.active {
            background: var(--bg-card); color: var(--text-dark);
            box-shadow: 0 1px 3px rgba(0,0,0,0.06);
        }
        .tab-btn i { font-size: 14px; }
        .tab-content { display: none; animation: fadeIn 0.3s ease; }
        .tab-content.active { display: block; }

        /* ========== FORM ELEMENTS ========== */
        .form-group { margin-bottom: 20px; position: relative; }
        .form-label {
            display: flex; align-items: center; gap: 6px;
            font-size: 13px; font-weight: 600; color: var(--text-dark);
            margin-bottom: 8px;
        }
        .req { color: var(--error); }
        .form-input, .form-textarea {
            width: 100%;
            background: var(--bg); border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 13px 16px;
            font-family: inherit; font-size: 14px; color: var(--text-dark);
            transition: all 0.2s; outline: none;
        }
        .form-input:focus, .form-textarea:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1); background: #fff;
        }
        .form-textarea { resize: vertical; min-height: 120px; }
        .char-count {
            position: absolute; bottom: 12px; right: 14px;
            font-size: 11px; color: var(--text-muted);
            font-family: 'JetBrains Mono', monospace;
        }

        /* ========== FILE UPLOAD ========== */
        .file-upload {
            position: relative; border: 2px dashed var(--border);
            border-radius: var(--radius-sm); padding: 30px 20px;
            text-align: center; cursor: pointer; transition: 0.2s;
            background: var(--bg);
        }
        .file-upload:hover { border-color: var(--accent); background: var(--accent-light); }
        .file-upload input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
        .file-upload__icon {
            width: 48px; height: 48px; border-radius: 12px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 20px; margin-bottom: 12px;
        }
        .file-upload__icon--image { background: #e0e7ff; color: var(--accent); }
        .file-upload__icon--csv { background: #ecfdf5; color: var(--success); }
        .file-upload__text { font-size: 14px; font-weight: 500; color: var(--text-body); }
        .file-upload__text strong { color: var(--accent); }
        .file-upload__hint { font-size: 12px; color: var(--text-muted); margin-top: 6px; }
        .file-upload__preview { display: none; margin-top: 16px; justify-content: center; }
        .file-upload__preview img { max-height: 150px; border-radius: 8px; border: 1px solid var(--border); }
        .file-upload.has-file { border-style: solid; border-color: var(--success); background: var(--success-bg); }
        .file-upload.has-file .file-upload__icon--image { background: #d1fae5; color: var(--success); }
        .file-upload.has-file .file-upload__icon--csv { background: #d1fae5; color: var(--success); }

        /* ========== CSV FORMAT GUIDE ========== */
        .csv-guide {
            background: var(--info-bg);
            border: 1px solid var(--info-border);
            border-radius: var(--radius-sm);
            padding: 16px 20px;
            margin-bottom: 20px;
        }
        .csv-guide__title {
            font-size: 13px; font-weight: 700; color: #1e40af;
            margin-bottom: 10px; display: flex; align-items: center; gap: 8px;
        }
        .csv-guide__title i { font-size: 14px; }
        .csv-code {
            background: #fff; border: 1px solid var(--info-border);
            border-radius: 8px; padding: 14px 16px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px; color: var(--text-body);
            overflow-x: auto; line-height: 1.8;
        }
        .csv-code .csv-header { color: var(--accent); font-weight: 600; }
        .csv-guide__note {
            font-size: 12px; color: #1e40af; margin-top: 10px;
            display: flex; align-items: flex-start; gap: 6px; line-height: 1.6;
        }
        .csv-guide__note i { margin-top: 3px; flex-shrink: 0; font-size: 11px; }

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
        .btn--success:hover { background: #059669; transform: translateY(-1px); }
        .btn--ghost { background: #fff; color: var(--text-body); border: 1.5px solid var(--border); }
        .btn--ghost:hover { border-color: #cbd5e1; background: #f8fafc; }
        
        .btn-sm { padding: 6px 12px; font-size: 12px; border-radius: 6px; }
        .btn--loading .btn__text { opacity: 0; }
        .btn--loading .btn__spinner { display: block; }
        .btn__spinner {
            display: none; position: absolute;
            width: 20px; height: 20px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: #fff; border-radius: 50%;
            animation: spin 0.6s linear infinite;
        }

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

        .course-info { display: flex; align-items: center; gap: 14px; }
        .course-thumb {
            width: 46px; height: 46px; border-radius: 8px;
            object-fit: cover; background: #e2e8f0;
            border: 1px solid var(--border); flex-shrink: 0;
        }
        .course-text h4 { font-size: 13.5px; font-weight: 600; margin-bottom: 2px; }
        .course-text p {
            font-size: 12px; color: var(--text-muted);
            max-width: 260px; white-space: nowrap;
            overflow: hidden; text-overflow: ellipsis;
        }
        .status-badge {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 4px 10px; border-radius: 20px;
            font-size: 11px; font-weight: 600;
            background: #ecfdf5; color: #059669;
        }
        .status-badge i { font-size: 10px; }
        .status-badge--muted { background: #f1f5f9; color: #64748b; }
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

        .empty-state {
            text-align: center; padding: 48px 20px; color: var(--text-muted);
        }
        .empty-state i { font-size: 32px; margin-bottom: 12px; display: block; opacity: 0.5; }
        .empty-state p { font-size: 14px; }

        /* ========== IMPORT STATS ========== */
        .import-stats {
            display: flex; gap: 12px; margin-bottom: 20px;
        }
        .import-stat {
            flex: 1; padding: 14px 18px; border-radius: var(--radius-sm);
            text-align: center;
        }
        .import-stat--success { background: var(--success-bg); border: 1px solid #a7f3d0; }
        .import-stat--skipped { background: var(--warning-bg); border: 1px solid var(--warning-border); }
        .import-stat__number { font-size: 28px; font-weight: 800; }
        .import-stat--success .import-stat__number { color: var(--success); }
        .import-stat--skipped .import-stat__number { color: var(--warning); }
        .import-stat__label { font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px; }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0; padding: 20px 16px 40px; }
            .mobile-toggle { display: flex; }
            .form-card-header { flex-direction: column; align-items: flex-start; gap: 10px; }
            .page-top { flex-direction: column; align-items: flex-start; gap: 10px; }
            .tabs { flex-direction: column; }
            .import-stats { flex-direction: column; }
        }

        @keyframes alertSlide { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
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
                            <span>Manage Courses</span>
                        </div>
                        <h1>Manage Courses</h1>
                        <p>Create courses manually or import them in bulk via CSV</p>
                    </div>
                </div>
            </div>

            <!-- Add / Import Card -->
            <div class="form-card">
                <div class="form-card-header">
                    <div class="form-card-header-left">
                        <div class="form-card-header-icon form-card-header-icon--purple">
                            <i class="fas fa-plus"></i>
                        </div>
                        <div>
                            <h2>Add Courses</h2>
                            <p>Single entry or bulk CSV import</p>
                        </div>
                    </div>
                    <div class="status-badge" style="background:var(--accent-light); color:var(--accent);">
                        <i class="fas fa-book"></i> <?= $totalCourses ?> Total
                    </div>
                </div>
                <div class="form-card-body">

                    <!-- Tabs -->
                    <div class="tabs">
                        <button class="tab-btn active" onclick="switchTab('single')">
                            <i class="fas fa-pen-to-square"></i> Single Course
                        </button>
                        <button class="tab-btn" onclick="switchTab('csv')">
                            <i class="fas fa-file-csv"></i> CSV Import
                        </button>
                    </div>

                    <!-- ===== TAB: Single Course ===== -->
                    <div class="tab-content active" id="tab-single">

                        <?php if($success): ?>
                        <div class="alert alert--success">
                            <i class="fas fa-check-circle"></i>
                            <span><?= $success ?></span>
                            <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                        </div>
                        <?php endif; ?>
                        <?php if($error): ?>
                        <div class="alert alert--error">
                            <i class="fas fa-exclamation-circle"></i>
                            <span><?= $error ?></span>
                            <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                        </div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data" id="singleForm">
                            <div class="form-group">
                                <label class="form-label">Course Title <span class="req">*</span></label>
                                <input type="text" name="title" class="form-input" placeholder="e.g. Advanced Web Development" required maxlength="120">
                            </div>
                            <div class="form-group" style="position:relative;">
                                <label class="form-label">Description <span class="req">*</span></label>
                                <textarea name="description" class="form-textarea" placeholder="Describe what students will learn..." required maxlength="2000" id="descInput"></textarea>
                                <span class="char-count" id="charCount">0 / 2000</span>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Course Image</label>
                                <div class="file-upload" id="fileUpload">
                                    <input type="file" name="image" accept="image/*" id="fileInput">
                                    <div class="file-upload__icon file-upload__icon--image"><i class="fas fa-cloud-arrow-up"></i></div>
                                    <div class="file-upload__text">Click to upload or drag and drop</div>
                                    <div class="file-upload__hint">PNG, JPG, GIF or WebP</div>
                                    <div class="file-upload__preview">
                                        <img id="imagePreview" src="" alt="Preview">
                                    </div>
                                </div>
                            </div>
                            <div style="display:flex; gap:10px; margin-top:24px;">
                                <button type="submit" name="single_submit" value="1" class="btn btn--primary" id="singleSubmitBtn">
                                    <span class="btn__text"><i class="fas fa-plus"></i> Add Course</span>
                                    <span class="btn__spinner"></span>
                                </button>
                                <button type="reset" class="btn btn--ghost" onclick="resetImageUpload()">
                                    <i class="fas fa-rotate-left"></i> Clear
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- ===== TAB: CSV Import ===== -->
                    <div class="tab-content" id="tab-csv">

                        <?php if($csvSuccess): ?>
                        <div class="alert alert--success">
                            <i class="fas fa-check-circle"></i>
                            <span><?= $csvSuccess ?></span>
                            <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                        </div>
                        <?php endif; ?>
                        <?php if($csvError): ?>
                        <div class="alert alert--error">
                            <i class="fas fa-exclamation-circle"></i>
                            <span><?= $csvError ?></span>
                            <button class="alert__close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                        </div>
                        <?php endif; ?>

                        <!-- Import Stats (shown after import) -->
                        <?php if($importedCount > 0 || (isset($skippedCount) && $skippedCount > 0)): ?>
                        <div class="import-stats">
                            <div class="import-stat import-stat--success">
                                <div class="import-stat__number"><?= $importedCount ?></div>
                                <div class="import-stat__label">Imported</div>
                            </div>
                            <div class="import-stat import-stat--skipped">
                                <div class="import-stat__number"><?= isset($skippedCount) ? $skippedCount : 0 ?></div>
                                <div class="import-stat__label">Skipped</div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- CSV Format Guide -->
                        <div class="csv-guide">
                            <div class="csv-guide__title">
                                <i class="fas fa-circle-info"></i>
                                Required CSV Format
                            </div>
                            <div class="csv-code">
<span class="csv-header">title,description</span>
Advanced Web Development,"Learn HTML, CSS, JS and modern frameworks"
Python for Beginners,"Start your programming journey with Python"
Data Science Fundamentals,"Explore data analysis and machine learning basics"
                            </div>
                            <div class="csv-guide__note">
                                <i class="fas fa-lightbulb"></i>
                                <span>First row must be the header. The <strong>title</strong> column is required. <strong>description</strong> is optional — if missing, it will be left empty. Fields with commas should be wrapped in double quotes.</span>
                            </div>
                        </div>

                        <form method="POST" enctype="multipart/form-data" id="csvForm">
                            <div class="form-group">
                                <label class="form-label">CSV File <span class="req">*</span></label>
                                <div class="file-upload" id="csvUpload">
                                    <input type="file" name="csv_file" accept=".csv" id="csvInput" required>
                                    <div class="file-upload__icon file-upload__icon--csv"><i class="fas fa-file-csv"></i></div>
                                    <div class="file-upload__text" id="csvTextDefault">
                                        <strong>Click to upload</strong> your CSV file
                                    </div>
                                    <div class="file-upload__text" id="csvTextSelected" style="display:none;">
                                        <strong id="csvFileName">file.csv</strong> selected
                                    </div>
                                    <div class="file-upload__hint">.csv files only, max 5MB</div>
                                </div>
                            </div>
                            <div style="display:flex; gap:10px; margin-top:24px;">
                                <button type="submit" name="csv_submit" value="1" class="btn btn--success" id="csvSubmitBtn">
                                    <span class="btn__text"><i class="fas fa-file-import"></i> Import Courses</span>
                                    <span class="btn__spinner"></span>
                                </button>
                                <button type="reset" class="btn btn--ghost" onclick="resetCsvUpload()">
                                    <i class="fas fa-rotate-left"></i> Clear
                                </button>
                            </div>
                        </form>

                        <div style="margin-top:20px; padding:14px 18px; background:#f8fafc; border-radius:var(--radius-sm); border:1px solid var(--border);">
                            <div style="display:flex; align-items:center; gap:8px; font-size:12px; color:var(--text-muted); font-weight:600;">
                                <i class="fas fa-shield-halved" style="color:var(--success);"></i>
                                Safe Import
                            </div>
                            <p style="font-size:12px; color:var(--text-muted); margin-top:4px; line-height:1.6;">
                                Rows with empty titles are automatically skipped. Duplicate titles are allowed. Each row becomes a separate course entry.
                            </p>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Existing Courses Table -->
            <div class="form-card">
                <div class="form-card-header">
                    <div class="form-card-header-left">
                        <div class="form-card-header-icon form-card-header-icon--blue">
                            <i class="fas fa-list"></i>
                        </div>
                        <div>
                            <h2>All Courses</h2>
                            <p>Currently in the database</p>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th style="width:40%;">Course</th>
                                <th style="width:12%;">Image</th>
                                <th style="width:16%;">Created</th>
                                <th style="width:14%;">Creator</th>
                                <th style="width:18%; text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($coursesList) > 0): ?>
                                <?php foreach($coursesList as $course): ?>
                                <tr>
                                    <td>
                                        <div class="course-text">
                                            <h4><?= htmlspecialchars($course['title']) ?></h4>
                                            <p><?= htmlspecialchars(substr($course['description'], 0, 80)) ?><?= strlen($course['description']) > 80 ? '...' : '' ?></p>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if(!empty($course['image'])): ?>
                                            <img src="../assets/uploads/<?= $course['image'] ?>" class="course-thumb" alt="">
                                        <?php else: ?>
                                            <div class="course-thumb" style="display:flex; align-items:center; justify-content:center; color:#94a3b8; font-size:11px; font-weight:600;">No Img</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span style="font-size:13px; color:var(--text-body);"><?= date('M d, Y', strtotime($course['created_at'])) ?></span></td>
                                    <td><span class="status-badge status-badge--muted">ID: <?= $course['created_by'] ?></span></td>
                                    <td style="text-align:right;">
                                        <div class="action-btns" style="justify-content:flex-end;">
                                            <a href="edit_course.php?id=<?= $course['id'] ?>" class="action-btn" title="Edit"><i class="fas fa-pen"></i></a>
                                            <a href="delete_course.php?id=<?= $course['id'] ?>" class="action-btn delete" title="Delete" onclick="return confirm('Delete this course? This cannot be undone.');"><i class="fas fa-trash"></i></a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <i class="fas fa-folder-open"></i>
                                            <p>No courses yet. Add one manually or import via CSV!</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <script>
        // --- Tab Switching ---
        function switchTab(tab) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            
            if (tab === 'single') {
                document.querySelectorAll('.tab-btn')[0].classList.add('active');
                document.getElementById('tab-single').classList.add('active');
            } else {
                document.querySelectorAll('.tab-btn')[1].classList.add('active');
                document.getElementById('tab-csv').classList.add('active');
            }
        }

        // --- Character Counter ---
        const descInput = document.getElementById('descInput');
        const charCount = document.getElementById('charCount');
        if (descInput) {
            descInput.addEventListener('input', () => {
                const len = descInput.value.length;
                charCount.textContent = `${len} / 2000`;
                charCount.style.color = len > 1800 ? 'var(--error)' : len > 1400 ? 'var(--warning)' : '';
            });
        }

        // --- Image Upload Preview ---
        const fileUpload = document.getElementById('fileUpload');
        const fileInput = document.getElementById('fileInput');
        const imagePreview = document.getElementById('imagePreview');

        if (fileInput) {
            fileInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        imagePreview.src = e.target.result;
                        fileUpload.classList.add('has-file');
                    };
                    reader.readAsDataURL(file);
                }
            });
        }

        function resetImageUpload() {
            fileInput.value = '';
            imagePreview.src = '';
            fileUpload.classList.remove('has-file');
        }

        // --- CSV File Selection ---
        const csvUpload = document.getElementById('csvUpload');
        const csvInput = document.getElementById('csvInput');
        const csvFileName = document.getElementById('csvFileName');
        const csvTextDefault = document.getElementById('csvTextDefault');
        const csvTextSelected = document.getElementById('csvTextSelected');

        if (csvInput) {
            csvInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    csvFileName.textContent = file.name;
                    csvTextDefault.style.display = 'none';
                    csvTextSelected.style.display = 'block';
                    csvUpload.classList.add('has-file');
                } else {
                    resetCsvUpload();
                }
            });
        }

        function resetCsvUpload() {
            csvInput.value = '';
            csvTextDefault.style.display = 'block';
            csvTextSelected.style.display = 'none';
            csvUpload.classList.remove('has-file');
        }

        // --- Form Submit Loading States ---
        const singleForm = document.getElementById('singleForm');
        const singleSubmitBtn = document.getElementById('singleSubmitBtn');
        const csvForm = document.getElementById('csvForm');
        const csvSubmitBtn = document.getElementById('csvSubmitBtn');

        if (singleForm) {
            singleForm.addEventListener('submit', () => {
                singleSubmitBtn.classList.add('btn--loading');
                singleSubmitBtn.disabled = true;
            });
        }
        if (csvForm) {
            csvForm.addEventListener('submit', () => {
                csvSubmitBtn.classList.add('btn--loading');
                csvSubmitBtn.disabled = true;
            });
        }

        // --- Auto-dismiss Alerts ---
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.style.transition = 'all 0.35s ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-6px)';
                setTimeout(() => alert.remove(), 350);
            }, 8000);
        });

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