<?php
require_once '../Backend/includes/config.php';

 $problems = [];
 $fixes = [];
 $tables = [];
 $coursesData = [];
 $coursesStructure = [];
 $enrollmentsData = [];
 $pdfsData = [];
 $dbName = '';

// ========== DB CONNECTION ==========
try {
    $pdo->query("SELECT 1");
    $dbName = $pdo->query("SELECT DATABASE()")->fetchColumn();
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $problems[] = "Database connection FAILED: " . $e->getMessage();
}

// ========== CHECK courses TABLE ==========
 $coursesExists = in_array('courses', $tables);

if (!$coursesExists) {
    $problems[] = "'courses' table DOES NOT EXIST in database '" . $dbName . "'";
    $fixes[] = "CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);";
} else {
    // Structure
    try {
        $coursesStructure = $pdo->query("DESCRIBE courses")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}

    // FETCH ALL DATA — raw, no assumptions about columns
    try {
        $coursesData = $pdo->query("SELECT * FROM courses ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $problems[] = "Error reading courses: " . $e->getMessage();
    }

    if (empty($coursesData)) {
        $problems[] = "'courses' table exists but is EMPTY — 0 rows found.";
        $fixes[] = "INSERT INTO courses (title, description, created_by) VALUES
('Web Development Fundamentals', 'Learn HTML, CSS, and JavaScript from scratch with practical projects.', 1),
('Python Programming Masterclass', 'Master Python programming with real-world projects and exercises.', 1),
('Database Design & SQL', 'Learn SQL, database normalization, and how to design efficient databases.', 1);";
    }
}

// ========== CHECK enrollments ==========
 $enrollmentsExists = in_array('enrollments', $tables);
if (!$enrollmentsExists) {
    $problems[] = "'enrollments' table DOES NOT EXIST.";
    $fixes[] = "CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    user_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enrollment (course_id, user_id)
);";
} else {
    try { $enrollmentsData = $pdo->query("SELECT * FROM enrollments LIMIT 10")->fetchAll(PDO::FETCH_ASSOC); } catch (PDOException $e) {}
}

// ========== CHECK pdfs ==========
 $pdfsExists = in_array('pdfs', $tables);
if (!$pdfsExists) {
    $problems[] = "'pdfs' table DOES NOT EXIST.";
    $fixes[] = "CREATE TABLE pdfs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    title VARCHAR(255),
    file_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);";
} else {
    try { $pdfsData = $pdo->query("SELECT * FROM pdfs LIMIT 10")->fetchAll(PDO::FETCH_ASSOC); } catch (PDOException $e) {}
}

// ========== CHECK users ==========
 $usersExists = in_array('users', $tables);
 $usersData = [];
if ($usersExists) {
    try { $usersData = $pdo->query("SELECT id, name, email, role FROM users LIMIT 10")->fetchAll(PDO::FETCH_ASSOC); } catch (PDOException $e) {}
}

 $allGood = empty($problems);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DB Check - Web-Teach</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Plus Jakarta Sans',sans-serif;background:#0c0c14;color:#d0d0e0;min-height:100vh;padding:32px 20px}
        .wrap{max-width:1000px;margin:0 auto}

        /* Top */
        .top{display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;flex-wrap:wrap;gap:12px}
        .top h1{font-size:22px;font-weight:800;display:flex;align-items:center;gap:10px}
        .top h1 i{color:#6366f1}
        .top a{padding:8px 16px;border-radius:8px;font-size:13px;font-weight:600;color:#6366f1;background:rgba(99,102,241,0.08);border:1px solid rgba(99,102,241,0.15);text-decoration:none;transition:all .2s}
        .top a:hover{background:rgba(99,102,241,0.15)}

        /* Banner */
        .banner{display:flex;align-items:center;gap:14px;padding:18px 22px;border-radius:12px;margin-bottom:24px;font-size:14px;font-weight:600;animation:up .4s ease}
        .banner--ok{background:rgba(16,185,129,.06);border:1px solid rgba(16,185,129,.15);color:#34d399}
        .banner--err{background:rgba(239,68,68,.06);border:1px solid rgba(239,68,68,.15);color:#f87171}
        .banner i{font-size:20px}
        .banner span{flex:1}

        /* Card */
        .card{background:#151520;border:1px solid #222233;border-radius:12px;overflow:hidden;margin-bottom:18px;animation:up .5s ease both}
        .card--err{border-color:rgba(239,68,68,.15)}
        .card--fix{border-color:rgba(99,102,241,.15)}
        .card--ok{border-color:rgba(16,185,129,.12)}
        .card__head{padding:14px 20px;border-bottom:1px solid #222233;display:flex;align-items:center;gap:10px;font-size:13px;font-weight:700}
        .card__head i{font-size:14px}
        .card--err .card__head{color:#f87171}
        .card--fix .card__head{color:#a5b4fc}
        .card--ok .card__head{color:#34d399}
        .card__head .count{margin-left:auto;font-size:11px;font-weight:500;color:#555;background:#1a1a28;padding:3px 10px;border-radius:6px}
        .card__body{padding:16px 20px}

        /* Problem */
        .prob{display:flex;align-items:flex-start;gap:10px;padding:10px 14px;border-radius:8px;background:rgba(239,68,68,.04);margin-bottom:8px;font-size:13px;color:#fca5a5;line-height:1.6}
        .prob:last-child{margin-bottom:0}
        .prob i{color:#ef4444;margin-top:2px;flex-shrink:0;font-size:12px}

        /* SQL */
        .sql{background:#0c0c14;border:1px solid #222233;border-radius:8px;padding:16px 18px;font-family:'JetBrains Mono',monospace;font-size:12px;color:#a5b4fc;line-height:1.8;position:relative;overflow-x:auto;white-space:pre-wrap;word-break:break-all}
        .sql-copy{position:absolute;top:8px;right:8px;padding:5px 11px;border-radius:6px;background:#222233;border:1px solid #333;color:#888;cursor:pointer;font-size:11px;font-family:'Plus Jakarta Sans',sans-serif;font-weight:600;transition:all .2s}
        .sql-copy:hover{background:#6366f1;color:#fff;border-color:#6366f1}
        .sql-copy.done{background:#059669;color:#fff;border-color:#059669}

        /* Table */
        .dt{width:100%;border-collapse:collapse;font-size:12.5px}
        .dt th{background:#0c0c14;color:#555;font-weight:600;font-size:10.5px;text-transform:uppercase;letter-spacing:.5px;padding:10px 14px;text-align:left;border-bottom:1px solid #222233;position:sticky;top:0}
        .dt td{padding:10px 14px;border-bottom:1px solid #1a1a26;color:#b0b0c8;vertical-align:top;max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .dt tr:hover td{background:#1a1a26}
        .dt .id{color:#6366f1;font-family:'JetBrains Mono',monospace;font-weight:600;font-size:12px}
        .dt .null{color:#444;font-style:italic}
        .dt .img{width:48px;height:32px;border-radius:5px;object-fit:cover;background:#1a1a28}
        .dt .desc{white-space:normal;max-width:280px;line-height:1.5;font-size:12px;color:#888}
        .dtwrap{overflow-x:auto;max-height:400px;overflow-y:auto}
        .empty{text-align:center;padding:28px;color:#444;font-size:13px}

        /* Tags */
        .tags{display:flex;flex-wrap:wrap;gap:6px}
        .tag{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:6px;font-size:12px;font-weight:600;border:1px solid #222233;background:#0c0c14;color:#999}
        .tag--ok{border-color:rgba(16,185,129,.25);color:#34d399}
        .tag--ok i{color:#10b981}
        .tag--no{border-color:rgba(239,68,68,.25);color:#f87171}
        .tag--no i{color:#ef4444}
        .tag i{font-size:10px}

        /* Info */
        .info{display:flex;align-items:center;gap:10px;padding:9px 0;font-size:13px;border-bottom:1px solid #1a1a26}
        .info:last-child{border-bottom:none}
        .info__l{color:#555;min-width:130px;font-weight:500;font-size:12px}
        .info__v{color:#e0e0f0;font-weight:600;font-family:'JetBrains Mono',monospace;font-size:12px}

        @keyframes up{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
    </style>
</head>
<body>
<div class="wrap">

    <div class="top">
        <h1><i class="fas fa-stethoscope"></i> Database Diagnostic</h1>
        <a href="courses.php"><i class="fas fa-arrow-left" style="margin-right:4px;font-size:11px;"></i> Back to Courses</a>
    </div>

    <?php if($allGood): ?>
    <div class="banner banner--ok"><i class="fas fa-circle-check"></i><span>All tables exist with data — everything looks good!</span></div>
    <?php else: ?>
    <div class="banner banner--err"><i class="fas fa-triangle-exclamation"></i><span>Found <?= count($problems) ?> issue<?= count($problems)>1?'s':'' ?> — fix them below</span></div>
    <?php endif; ?>

    <!-- DB Info -->
    <div class="card card--ok" style="animation-delay:.05s">
        <div class="card__head"><i class="fas fa-database"></i> Database Info</div>
        <div class="card__body">
            <div class="info"><span class="info__l">Database</span><span class="info__v"><?= $dbName ?></span></div>
            <div class="info"><span class="info__l">Tables Found</span><span class="info__v"><?= count($tables) ?></span></div>
            <div class="info"><span class="info__l">Connection</span><span class="info__v" style="color:#34d399">OK</span></div>
        </div>
    </div>

    <!-- All Tables -->
    <div class="card card--ok" style="animation-delay:.1s">
        <div class="card__head"><i class="fas fa-layer-group"></i> All Tables</div>
        <div class="card__body">
            <div class="tags">
                <?php foreach($tables as $t):
                    $req = in_array($t,['courses','enrollments','pdfs','users']);
                ?>
                <div class="tag <?= $req?'tag--ok':'' ?>"><i class="fas fa-<?= $req?'check':'table' ?>"></i><?= $t ?></div>
                <?php endforeach; ?>
                <?php foreach(['courses','enrollments','pdfs','users'] as $t): if(!in_array($t,$tables)): ?>
                <div class="tag tag--no"><i class="fas fa-xmark"></i><?= $t ?> (MISSING)</div>
                <?php endif; endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Problems -->
    <?php if($problems): ?>
    <div class="card card--err" style="animation-delay:.15s">
        <div class="card__head"><i class="fas fa-bug"></i> Problems</div>
        <div class="card__body">
            <?php foreach($problems as $p): ?>
            <div class="prob"><i class="fas fa-circle-xmark"></i><span><?= $p ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- SQL Fixes -->
    <?php if($fixes): ?>
    <div class="card card--fix" style="animation-delay:.2s">
        <div class="card__head"><i class="fas fa-wrench"></i> Run This SQL in phpMyAdmin</div>
        <div class="card__body">
            <?php foreach($fixes as $i=>$sql): ?>
            <?php if(count($fixes)>1): ?><div style="font-size:10px;font-weight:700;color:#555;text-transform:uppercase;letter-spacing:.8px;margin-bottom:5px;">Fix #<?= $i+1 ?></div><?php endif; ?>
            <div class="sql" id="s<?= $i ?>">
                <button class="sql-copy" onclick="cp('s<?= $i ?>')"><i class="fas fa-copy"></i> Copy</button>
                <pre style="margin:0"><?= htmlspecialchars($sql) ?></pre>
            </div>
            <?php if($i<count($fixes)-1): ?><div style="height:10px"></div><?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========== COURSES ========== -->
    <?php if($coursesExists): ?>
    <div class="card card--ok" style="animation-delay:.25s">
        <div class="card__head">
            <i class="fas fa-graduation-cap"></i> courses Table
            <span class="count"><?= count($coursesData) ?> rows</span>
        </div>
        <?php if(count($coursesData)>0): ?>
        <div class="dtwrap">
            <table class="dt">
                <thead><tr>
                    <?php foreach(array_keys($coursesData[0]) as $col): ?>
                    <th><?= $col ?></th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                    <?php foreach($coursesData as $row): ?>
                    <tr>
                        <?php foreach($row as $col=>$val): ?>
                        <td class="<?= $col==='id'?'id':($val===null?'null':'') ?>">
                            <?php
                            if($val===null) echo '<span class="null">NULL</span>';
                            elseif($col==='image' && !empty($val)) echo '<img src="../Backend/assets/uploads/'.$val.'" class="img" alt="">';
                            elseif($col==='description') echo '<span class="desc">'.htmlspecialchars(substr($val,0,120)).'</span>';
                            elseif($col==='id' || $col==='created_by') echo '#'.$val;
                            else echo htmlspecialchars($val);
                            ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="card__body"><div class="empty"><i class="fas fa-inbox" style="display:block;font-size:22px;margin-bottom:8px;opacity:.3"></i>Table exists but has 0 rows</div></div>
        <?php endif; ?>
    </div>

    <!-- Courses Structure -->
    <?php if($coursesStructure): ?>
    <div class="card" style="animation-delay:.3s">
        <div class="card__head"><i class="fas fa-code"></i> courses — Structure</div>
        <div class="dtwrap">
            <table class="dt">
                <thead><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr></thead>
                <tbody>
                    <?php foreach($coursesStructure as $c): ?>
                    <tr>
                        <td style="color:#e0e0f0;font-weight:600"><?= $c['Field'] ?></td>
                        <td style="font-family:'JetBrains Mono',monospace;font-size:11.5px;color:#a5b4fc"><?= $c['Type'] ?></td>
                        <td style="color:<?= $c['Null']==='YES'?'#fbbf24':'#34d399' ?>"><?= $c['Null'] ?></td>
                        <td style="color:#555;font-size:12px"><?= $c['Key']?:'—' ?></td>
                        <td style="color:#555;font-size:12px"><?= $c['Default']??'NULL' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- ========== ENROLLMENTS ========== -->
    <?php if($enrollmentsExists): ?>
    <div class="card card--ok" style="animation-delay:.35s">
        <div class="card__head"><i class="fas fa-user-check"></i> enrollments Table <span class="count"><?= count($enrollmentsData) ?> shown</span></div>
        <?php if(count($enrollmentsData)>0): ?>
        <div class="dtwrap">
            <table class="dt">
                <thead><tr><?php foreach(array_keys($enrollmentsData[0]) as $col): ?><th><?= $col ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                    <?php foreach($enrollmentsData as $row): ?>
                    <tr><?php foreach($row as $col=>$val): ?><td class="<?= $col==='id'||$col==='course_id'||$col==='user_id'?'id':'' ?>"><?= $val===null?'<span class="null">NULL</span>':$val ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="card__body"><div class="empty">Table exists but has 0 rows</div></div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ========== PDFS ========== -->
    <?php if($pdfsExists): ?>
    <div class="card card--ok" style="animation-delay:.4s">
        <div class="card__head"><i class="fas fa-file-pdf"></i> pdfs Table <span class="count"><?= count($pdfsData) ?> shown</span></div>
        <?php if(count($pdfsData)>0): ?>
        <div class="dtwrap">
            <table class="dt">
                <thead><tr><?php foreach(array_keys($pdfsData[0]) as $col): ?><th><?= $col ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                    <?php foreach($pdfsData as $row): ?>
                    <tr><?php foreach($row as $col=>$val): ?><td class="<?= ($col==='id'||$col==='course_id')?'id':'' ?>"><?= $val===null?'<span class="null">NULL</span>':htmlspecialchars($val) ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="card__body"><div class="empty">Table exists but has 0 rows</div></div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ========== USERS ========== -->
    <?php if($usersExists): ?>
    <div class="card card--ok" style="animation-delay:.45s">
        <div class="card__head"><i class="fas fa-users"></i> users Table <span class="count"><?= count($usersData) ?> shown</span></div>
        <?php if(count($usersData)>0): ?>
        <div class="dtwrap">
            <table class="dt">
                <thead><tr><?php foreach(array_keys($usersData[0]) as $col): ?><th><?= $col ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                    <?php foreach($usersData as $row): ?>
                    <tr><?php foreach($row as $col=>$val): ?><td class="<?= $col==='id'?'id':'' ?>"><?= htmlspecialchars($val) ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="card__body"><div class="empty">No users found</div></div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</div>

<script>
function cp(id){const b=document.getElementById(id);navigator.clipboard.writeText(b.querySelector('pre').textContent).then(()=>{const c=b.querySelector('.sql-copy');c.innerHTML='<i class="fas fa-check"></i> Copied!';c.classList.add('done');setTimeout(()=>{c.innerHTML='<i class="fas fa-copy"></i> Copy';c.classList.remove('done')},2000)})}
</script>
</body>
</html>