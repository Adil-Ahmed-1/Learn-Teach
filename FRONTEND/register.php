<?php
require_once '../Backend/includes/config.php';

// Ensure session is started (in case config.php doesn't start it)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

 $error = '';
 $success = '';

// Rate limiting check
 $maxAttempts = 3;
 $lockoutTime = 300; // 5 minutes

if (isset($_SESSION['register_attempts']) && 
    $_SESSION['register_attempts'] >= $maxAttempts && 
    (time() - $_SESSION['last_attempt_time']) < $lockoutTime) {
    $error = "Too many registration attempts. Please try again in " . 
             ceil(($lockoutTime - (time() - $_SESSION['last_attempt_time'])) / 60) . " minutes.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || 
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid request. Please try again.";
    } else {
        // Sanitize and validate inputs
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Track attempts
        $_SESSION['register_attempts'] = ($_SESSION['register_attempts'] ?? 0) + 1;
        $_SESSION['last_attempt_time'] = time();
        
        // Validation
        if (empty($name) || empty($email) || empty($password)) {
            $error = "All fields are required.";
        } elseif (strlen($name) < 2 || strlen($name) > 100) {
            $error = "Name must be between 2 and 100 characters.";
        } elseif (!preg_match('/^[a-zA-Z\s\-\'\.]+$/', $name)) {
            $error = "Name contains invalid characters.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters long.";
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $error = "Password must contain at least one uppercase letter.";
        } elseif (!preg_match('/[a-z]/', $password)) {
            $error = "Password must contain at least one lowercase letter.";
        } elseif (!preg_match('/[0-9]/', $password)) {
            $error = "Password must contain at least one number.";
        } elseif ($password !== $confirmPassword) {
            $error = "Passwords do not match.";
        } else {
            try {
                // Check if email exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                
                if ($stmt->rowCount() > 0) {
                    $error = "Email already registered!";
                } else {
                    // Hash password with strong options
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT, [
                        'cost' => 12
                    ]);
                    
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, created_at) 
                                          VALUES (?, ?, ?, 'student', NOW())");
                    
                    if ($stmt->execute([$name, $email, $passwordHash])) {
                        // Clear attempt tracking on success
                        unset($_SESSION['register_attempts'], $_SESSION['last_attempt_time']);
                        
                        // Regenerate session ID to prevent session fixation
                        session_regenerate_id(true);
                        
                        $_SESSION['user_id'] = $pdo->lastInsertId();
                        $_SESSION['user_name'] = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
                        $_SESSION['user_email'] = $email;
                        $_SESSION['user_role'] = 'student';
                        $_SESSION['just_registered'] = true;
                        
                        header("Location: index.php");
                        exit();
                    } else {
                        $error = "Registration failed. Please try again.";
                    }
                }
            } catch (PDOException $e) {
                error_log("Registration error: " . $e->getMessage());
                $error = "An error occurred. Please try again later.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <title>Register - Web-TeachHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --bg: #050505;
            --bg-el: rgba(255,255,255,0.02);
            --bg-in: rgba(255,255,255,0.04);
            --border: rgba(255,255,255,0.06);
            --border-h: rgba(255,255,255,0.12);
            --text: #ffffff;
            --text-2: rgba(255,255,255,0.55);
            --text-3: rgba(255,255,255,0.25);
            --accent: #34d399;
            --accent-2: #6ee7b7;
            --accent-3: #059669;
            --accent-glow: rgba(52,211,153,0.12);
            --error-bg: rgba(239,68,68,0.08);
            --error-border: rgba(239,68,68,0.2);
            --error-text: #fca5a5;
            --blue: #3b82f6;
            --pink: #ec4899;
            --violet: #a78bfa;
            --amber: #fbbf24;
        }

        html {
            scroll-behavior: smooth;
            scrollbar-width: thin;
            scrollbar-color: rgba(52,211,153,0.3) transparent;
        }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(52,211,153,0.3); border-radius: 10px; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* ═══════════ CANVAS / BG ═══════════ */
        #bgCanvas {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
        }

        .bg-mesh {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            background:
                radial-gradient(ellipse 80% 60% at 80% 10%, rgba(52,211,153,0.05) 0%, transparent 60%),
                radial-gradient(ellipse 60% 50% at 20% 90%, rgba(59,130,246,0.04) 0%, transparent 60%),
                radial-gradient(ellipse 50% 40% at 50% 50%, rgba(167,139,250,0.025) 0%, transparent 60%);
        }

        .grid-overlay {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(255,255,255,0.012) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.012) 1px, transparent 1px);
            background-size: 80px 80px;
            mask-image: radial-gradient(ellipse 70% 70% at 50% 50%, black 20%, transparent 70%);
            -webkit-mask-image: radial-gradient(ellipse 70% 70% at 50% 50%, black 20%, transparent 70%);
        }

        /* ═══════════ HERO ═══════════ */
        .hero {
            position: relative;
            z-index: 2;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 40px 24px;
            overflow: hidden;
        }

        .orbit-ring {
            position: absolute;
            width: 550px;
            height: 550px;
            border: 1px solid rgba(52,211,153,0.05);
            border-radius: 50%;
            animation: orbitSpin 45s linear infinite;
            pointer-events: none;
        }

        .orbit-ring::before {
            content: '';
            position: absolute;
            top: -4px; left: 50%;
            width: 8px; height: 8px;
            background: var(--accent);
            border-radius: 50%;
            box-shadow: 0 0 20px var(--accent);
        }

        .orbit-ring-2 {
            width: 400px; height: 400px;
            border-color: rgba(59,130,246,0.04);
            animation-duration: 32s;
            animation-direction: reverse;
        }

        .orbit-ring-2::before {
            background: var(--blue);
            box-shadow: 0 0 20px var(--blue);
            width: 6px; height: 6px;
        }

        @keyframes orbitSpin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 16px 6px 8px;
            background: rgba(52,211,153,0.06);
            border: 1px solid rgba(52,211,153,0.12);
            border-radius: 100px;
            font-size: 12px;
            color: var(--text-2);
            font-weight: 500;
            margin-bottom: 32px;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .hero-badge.visible { opacity: 1; transform: translateY(0); }

        .hero-badge-dot {
            width: 20px; height: 20px;
            background: linear-gradient(135deg, var(--accent), var(--accent-3));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 9px;
            color: white;
        }

        .hero-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(38px, 7vw, 76px);
            font-weight: 700;
            line-height: 1.05;
            letter-spacing: -0.03em;
            margin-bottom: 20px;
            opacity: 0;
            transform: translateY(40px);
            transition: all 1s cubic-bezier(0.16, 1, 0.3, 1) 0.15s;
        }

        .hero-title.visible { opacity: 1; transform: translateY(0); }

        .hero-title .gt {
            background: linear-gradient(135deg, var(--accent) 0%, var(--blue) 50%, var(--violet) 100%);
            background-size: 200% 200%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: gradShift 6s ease-in-out infinite;
        }

        @keyframes gradShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .hero-sub {
            font-size: clamp(15px, 2vw, 18px);
            color: var(--text-2);
            font-weight: 300;
            max-width: 520px;
            line-height: 1.7;
            margin-bottom: 40px;
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1) 0.3s;
        }

        .hero-sub.visible { opacity: 1; transform: translateY(0); }

        .hero-cta {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 16px 36px;
            background: linear-gradient(135deg, var(--accent), var(--accent-3));
            border: none;
            border-radius: 14px;
            color: white;
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 30px rgba(52,211,153,0.3), 0 0 0 0 rgba(52,211,153,0.2);
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1) 0.45s, box-shadow 0.3s ease, transform 0.3s ease;
            animation: ctaPulse 3s ease-in-out infinite 2s;
        }

        .hero-cta.visible { opacity: 1; transform: translateY(0); }

        @keyframes ctaPulse {
            0%, 100% { box-shadow: 0 4px 30px rgba(52,211,153,0.3), 0 0 0 0 rgba(52,211,153,0.2); }
            50% { box-shadow: 0 4px 30px rgba(52,211,153,0.3), 0 0 0 12px rgba(52,211,153,0); }
        }

        .hero-cta:hover {
            transform: translateY(-2px) scale(1.02);
            box-shadow: 0 8px 40px rgba(52,211,153,0.4);
        }

        .hero-cta .shimmer {
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            animation: shimmer 3s ease-in-out infinite;
        }

        @keyframes shimmer { 0% { left: -100%; } 50% { left: 100%; } 100% { left: 100%; } }
        .hero-cta span { position: relative; z-index: 1; }

        .scroll-ind {
            position: absolute;
            bottom: 40px; left: 50%;
            transform: translateX(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            opacity: 0;
            transition: opacity 1s ease 1.5s;
        }

        .scroll-ind.visible { opacity: 1; }

        .scroll-ind span {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.15em;
            color: var(--text-3);
            font-weight: 500;
        }

        .scroll-mouse {
            width: 24px; height: 38px;
            border: 2px solid rgba(255,255,255,0.15);
            border-radius: 12px;
            position: relative;
        }

        .scroll-mouse::before {
            content: '';
            position: absolute;
            top: 6px; left: 50%;
            transform: translateX(-50%);
            width: 3px; height: 8px;
            background: var(--accent);
            border-radius: 3px;
            animation: scrollDot 2s ease-in-out infinite;
        }

        @keyframes scrollDot {
            0%, 100% { opacity: 1; transform: translateX(-50%) translateY(0); }
            50% { opacity: 0.3; transform: translateX(-50%) translateY(12px); }
        }

        /* ═══════════ BENEFITS ═══════════ */
        .benefits {
            position: relative;
            z-index: 2;
            padding: 80px 24px 100px;
            max-width: 1100px;
            margin: 0 auto;
        }

        .sec-label {
            text-align: center;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.2em;
            color: var(--accent);
            font-weight: 600;
            margin-bottom: 12px;
            opacity: 0;
            transform: translateY(15px);
            transition: all 0.6s ease;
        }

        .sec-label.visible { opacity: 1; transform: translateY(0); }

        .sec-heading {
            text-align: center;
            font-family: 'Playfair Display', serif;
            font-size: clamp(26px, 4vw, 38px);
            font-weight: 600;
            letter-spacing: -0.02em;
            margin-bottom: 60px;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1) 0.1s;
        }

        .sec-heading.visible { opacity: 1; transform: translateY(0); }

        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .ben-card {
            background: var(--bg-el);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 32px 28px;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            opacity: 0;
            transform: translateY(40px) scale(0.96);
            position: relative;
            overflow: hidden;
        }

        .ben-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(52,211,153,0.3), transparent);
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .ben-card.visible { opacity: 1; transform: translateY(0) scale(1); }

        .ben-card:hover {
            border-color: var(--border-h);
            transform: translateY(-4px) scale(1.01);
            background: rgba(255,255,255,0.035);
        }

        .ben-card:hover::before { opacity: 1; }

        .ben-icon {
            width: 48px; height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 20px;
            transition: transform 0.3s ease;
        }

        .ben-card:hover .ben-icon { transform: scale(1.1) rotate(-3deg); }

        .bi-green { background: rgba(52,211,153,0.1); color: var(--accent); }
        .bi-blue { background: rgba(59,130,246,0.1); color: var(--blue); }
        .bi-pink { background: rgba(236,72,153,0.1); color: var(--pink); }

        .ben-card h3 { font-size: 16px; font-weight: 600; margin-bottom: 8px; }
        .ben-card p { font-size: 13px; line-height: 1.7; color: var(--text-2); }

        /* ═══════════ REGISTER SECTION ═══════════ */
        .reg-section {
            position: relative;
            z-index: 2;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 80px 24px 60px;
        }

        .reg-section::before {
            content: '';
            position: absolute;
            top: -200px; left: 50%;
            transform: translateX(-50%);
            width: 800px; height: 400px;
            background: radial-gradient(ellipse, rgba(52,211,153,0.05) 0%, transparent 70%);
            pointer-events: none;
        }

        .reg-container {
            width: 100%;
            max-width: 480px;
            opacity: 0;
            transform: translateY(50px);
            transition: all 1s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .reg-container.visible { opacity: 1; transform: translateY(0); }

        .reg-brand {
            text-align: center;
            margin-bottom: 32px;
        }

        .reg-brand-icon {
            width: 52px; height: 52px;
            background: linear-gradient(135deg, var(--accent), var(--accent-3));
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
            margin-bottom: 16px;
            box-shadow: 0 8px 32px rgba(52,211,153,0.25);
        }

        .reg-brand h1 {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 600;
            letter-spacing: -0.02em;
            margin-bottom: 4px;
        }

        .reg-brand p {
            font-size: 13px;
            color: var(--text-2);
            font-weight: 300;
        }

        .reg-card {
            background: rgba(255,255,255,0.02);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 36px 32px;
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .reg-card:hover {
            border-color: var(--border-h);
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .reg-header { margin-bottom: 28px; }
        .reg-header h2 { font-size: 20px; font-weight: 600; margin-bottom: 4px; }
        .reg-header p { font-size: 13px; color: var(--text-2); font-weight: 300; }

        /* Error */
        .error-alert {
            background: var(--error-bg);
            border: 1px solid var(--error-border);
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: shakeIn 0.5s ease-out;
        }

        @keyframes shakeIn {
            0% { transform: translateX(-10px); opacity: 0; }
            25% { transform: translateX(8px); }
            50% { transform: translateX(-4px); }
            75% { transform: translateX(2px); }
            100% { transform: translateX(0); opacity: 1; }
        }

        .error-alert i { color: #ef4444; font-size: 15px; flex-shrink: 0; }
        .error-alert span { color: var(--error-text); font-size: 13px; }

        /* Form */
        .fg {
            margin-bottom: 18px;
            opacity: 0;
            transform: translateX(-15px);
            transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .fg.visible { opacity: 1; transform: translateX(0); }

        .fl {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-2);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .iw { position: relative; }

        .iw .ii {
            position: absolute;
            left: 16px; top: 50%;
            transform: translateY(-50%);
            color: var(--text-3);
            font-size: 14px;
            transition: color 0.3s ease;
            pointer-events: none;
            z-index: 1;
        }

        .fi {
            width: 100%;
            background: var(--bg-in);
            border: 1.5px solid var(--border);
            border-radius: 12px;
            padding: 14px 16px 14px 44px;
            color: var(--text);
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 400;
            outline: none;
            transition: all 0.3s ease;
        }

        .fi::placeholder { color: var(--text-3); font-weight: 300; }

        .fi:focus {
            border-color: rgba(52,211,153,0.4);
            background: rgba(52,211,153,0.02);
            box-shadow: 0 0 0 4px var(--accent-glow);
        }

        .fi:focus ~ .ii { color: var(--accent); }

        /* Validation states */
        .fi.valid { border-color: rgba(52,211,153,0.3); }
        .fi.valid ~ .ii { color: var(--accent); }
        .fi.invalid { border-color: rgba(239,68,68,0.3); }
        .fi.invalid ~ .ii { color: #ef4444; }

        .iw .toggle-pw {
            position: absolute;
            right: 14px; top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-3);
            cursor: pointer;
            font-size: 13px;
            padding: 4px;
            transition: color 0.2s;
            z-index: 1;
        }

        .toggle-pw:hover { color: var(--text-2); }

        .field-hint {
            font-size: 11px;
            color: var(--text-3);
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: color 0.2s;
        }

        .field-hint.error-hint { color: #fca5a5; }
        .field-hint.success-hint { color: var(--accent); }

        /* Password Strength */
        .pw-strength {
            margin-top: 10px;
            opacity: 0;
            transform: translateY(-5px);
            transition: all 0.3s ease;
        }

        .pw-strength.show { opacity: 1; transform: translateY(0); }

        .pw-bar-track {
            width: 100%;
            height: 4px;
            background: rgba(255,255,255,0.06);
            border-radius: 4px;
            overflow: hidden;
        }

        .pw-bar-fill {
            height: 100%;
            width: 0%;
            border-radius: 4px;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .pw-bar-fill.weak { width: 25%; background: #ef4444; }
        .pw-bar-fill.fair { width: 50%; background: #f59e0b; }
        .pw-bar-fill.good { width: 75%; background: #eab308; }
        .pw-bar-fill.strong { width: 100%; background: var(--accent); }

        .pw-label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 6px;
        }

        .pw-label span {
            font-size: 11px;
            font-weight: 500;
            transition: color 0.3s;
        }

        .pw-label .pw-text { color: var(--text-3); }
        .pw-label .pw-text.weak { color: #ef4444; }
        .pw-label .pw-text.fair { color: #f59e0b; }
        .pw-label .pw-text.good { color: #eab308; }
        .pw-label .pw-text.strong { color: var(--accent); }

        .pw-reqs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px 12px;
            margin-top: 10px;
        }

        .pw-req {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            color: var(--text-3);
            transition: color 0.2s;
        }

        .pw-req.met { color: var(--accent); }

        .pw-req i {
            font-size: 10px;
            width: 14px;
            height: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255,255,255,0.04);
            transition: all 0.2s;
            flex-shrink: 0;
        }

        .pw-req.met i {
            background: rgba(52,211,153,0.15);
            color: var(--accent);
        }

        /* Terms */
        .terms-row {
            margin-bottom: 24px;
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.5s ease;
        }

        .terms-row.visible { opacity: 1; transform: translateY(0); }

        .terms-label {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            cursor: pointer;
            user-select: none;
        }

        .terms-label input { display: none; }

        .cmark {
            width: 18px; height: 18px;
            border: 1.5px solid var(--border-h);
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .cmark i {
            font-size: 9px;
            color: white;
            opacity: 0;
            transform: scale(0);
            transition: all 0.2s ease;
        }

        .terms-label input:checked + .cmark {
            background: var(--accent);
            border-color: var(--accent);
        }

        .terms-label input:checked + .cmark i { opacity: 1; transform: scale(1); }

        .terms-label span {
            font-size: 12px;
            color: var(--text-2);
            line-height: 1.5;
        }

        .terms-label a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 500;
        }

        .terms-label a:hover { text-decoration: underline; }

        /* Submit */
        .btn-reg {
            width: 100%;
            padding: 15px 24px;
            background: linear-gradient(135deg, var(--accent), var(--accent-3));
            border: none;
            border-radius: 12px;
            color: white;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 4px 24px rgba(52,211,153,0.3);
            opacity: 0;
            transform: translateY(10px);
        }

        .btn-reg.visible { opacity: 1; transform: translateY(0); }

        .btn-reg:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 36px rgba(52,211,153,0.4);
        }

        .btn-reg:active { transform: translateY(0); }

        .btn-reg .btn-s {
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transition: left 0.5s ease;
        }

        .btn-reg:hover .btn-s { left: 100%; }

        .btn-reg .btn-t {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-reg:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }

        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            gap: 16px;
            margin: 24px 0;
            opacity: 0;
            transition: opacity 0.5s ease;
        }

        .divider.visible { opacity: 1; }

        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        .divider span {
            font-size: 11px;
            color: var(--text-3);
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-weight: 500;
        }

        /* Social */
        .social-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 24px;
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.5s ease;
        }

        .social-row.visible { opacity: 1; transform: translateY(0); }

        .btn-social {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px;
            background: var(--bg-in);
            border: 1px solid var(--border);
            border-radius: 12px;
            color: var(--text-2);
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-social:hover {
            background: rgba(255,255,255,0.07);
            border-color: var(--border-h);
            color: var(--text);
            transform: translateY(-1px);
        }

        .btn-social i { font-size: 16px; }

        .reg-footer {
            text-align: center;
            opacity: 0;
            transition: opacity 0.5s ease;
        }

        .reg-footer.visible { opacity: 1; }

        .reg-footer p { font-size: 13px; color: var(--text-2); }
        .reg-footer a { color: var(--accent); text-decoration: none; font-weight: 600; transition: color 0.2s; }
        .reg-footer a:hover { color: var(--accent-2); }

        /* ═══════════ SCROLL PROGRESS NAV ═══════════ */
        .scroll-progress {
            position: fixed;
            right: 24px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 100;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }

        .sp-dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: rgba(255,255,255,0.1);
            border: 1.5px solid rgba(255,255,255,0.1);
            transition: all 0.4s ease;
            cursor: pointer;
        }

        .sp-dot.active {
            background: var(--accent);
            border-color: var(--accent);
            box-shadow: 0 0 12px rgba(52,211,153,0.4);
            transform: scale(1.3);
        }

        .sp-line {
            width: 1.5px; height: 24px;
            background: rgba(255,255,255,0.06);
            position: relative;
            overflow: hidden;
        }

        .sp-line-fill {
            width: 100%; height: 0%;
            background: var(--accent);
            transition: height 0.3s ease;
        }

        /* ═══════════ FOOTER ═══════════ */
        .page-footer {
            position: relative;
            z-index: 2;
            text-align: center;
            padding: 40px 24px;
            border-top: 1px solid var(--border);
        }

        .page-footer p { font-size: 12px; color: var(--text-3); }
        .page-footer a { color: var(--text-2); text-decoration: none; transition: color 0.2s; }
        .page-footer a:hover { color: var(--accent); }

        /* ═══════════ RESPONSIVE ═══════════ */
        @media (max-width: 768px) {
            .benefits-grid { grid-template-columns: 1fr; }
            .scroll-progress { display: none; }
            .orbit-ring, .orbit-ring-2 { display: none; }
            .pw-reqs { grid-template-columns: 1fr; }
        }

        @media (max-width: 480px) {
            .reg-card { padding: 28px 20px; border-radius: 18px; }
            .social-row { grid-template-columns: 1fr; }
        }

        *:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        .fi:focus-visible { outline: none; }
    </style>
</head>
<body>

    <canvas id="bgCanvas"></canvas>
    <div class="bg-mesh"></div>
    <div class="grid-overlay"></div>

    <!-- Scroll Progress -->
    <nav class="scroll-progress" id="scrollProgress">
        <div class="sp-dot active" data-target="hero"></div>
        <div class="sp-line"><div class="sp-line-fill" id="line1"></div></div>
        <div class="sp-dot" data-target="benefits"></div>
        <div class="sp-line"><div class="sp-line-fill" id="line2"></div></div>
        <div class="sp-dot" data-target="register"></div>
    </nav>

    <!-- ═════════ HERO ═════════ -->
    <!-- <section class="hero" id="hero">
        <div class="orbit-ring"></div>
        <div class="orbit-ring orbit-ring-2"></div>

        <div class="hero-badge" data-anim>
            <span class="hero-badge-dot"><i class="fas fa-rocket"></i></span>
            Join 50,000+ Web-Teachers today — it's free
        </div>

        <h1 class="hero-title" data-anim>
            Start Your<br><span class="gt">Web-Teaching Journey</span>
        </h1>

        <p class="hero-sub" data-anim>
            Create a free account and unlock access to thousands of courses, hands-on projects, and a global community of Web-Teachers.
        </p>

        <a href="#register" class="hero-cta" data-anim>
            <span class="shimmer"></span>
            <span>Create Free Account <i class="fas fa-arrow-down" style="font-size:12px;"></i></span>
        </a>

        <div class="scroll-ind" data-anim>
            <div class="scroll-mouse"></div>
            <span>Scroll</span>
        </div>
    </section> -->

    <!-- ═════════ BENEFITS ═════════ -->
    <!-- <section class="benefits" id="benefits">
        <div class="sec-label" data-anim>Why Sign Up</div>
        <h2 class="sec-heading" data-anim>Everything free, forever</h2>

        <div class="benefits-grid">
            <div class="ben-card" data-anim data-delay="0">
                <div class="ben-icon bi-green"><i class="fas fa-infinity"></i></div>
                <h3>Free Forever</h3>
                <p>No hidden fees, no trial periods. Create your account and start Web-Teaching immediately at zero cost.</p>
            </div>
            <div class="ben-card" data-anim data-delay="100">
                <div class="ben-icon bi-blue"><i class="fas fa-shield-halved"></i></div>
                <h3>Secure Account</h3>
                <p>Your data is encrypted, your password is hashed with industry-standard algorithms, and we never share your info.</p>
            </div>
            <div class="ben-card" data-anim data-delay="200">
                <div class="ben-icon bi-pink"><i class="fas fa-bolt"></i></div>
                <h3>Instant Access</h3>
                <p>Sign up in under 30 seconds. No email verification delays — jump straight into your first course.</p>
            </div>
        </div>
    </section> -->

    <!-- ═════════ REGISTER ═════════ -->
    <section class="reg-section" id="register">
        <div class="reg-container" id="regContainer">
            <div class="reg-brand">
                <div class="reg-brand-icon"><i class="fas fa-user-plus"></i></div>
                <h1>Create Account</h1>
                <p>Fill in your details to get started</p>
            </div>

            <div class="reg-card" id="regCard">
                <div class="reg-header">
                    <h2>Sign Up</h2>
                    <p>All fields are required</p>
                </div>

                <?php if(!empty($error)): ?>
                    <div class="error-alert">
                        <i class="fas fa-circle-exclamation"></i>
                        <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" novalidate id="regForm">
                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <!-- Name -->
                    <div class="fg" data-anim data-delay="0">
                        <label class="fl" for="name">Full Name</label>
                        <div class="iw">
                            <input type="text"
                                   name="name"
                                   id="name"
                                   class="fi"
                                   value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                   required
                                   minlength="2"
                                   maxlength="100"
                                   autocomplete="name"
                                   placeholder="John Doe">
                            <i class="fas fa-user ii"></i>
                        </div>
                        <div class="field-hint" id="nameHint">
                            <i class="fas fa-info-circle" style="font-size:10px;"></i>
                            2–100 characters, letters, spaces, hyphens
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="fg" data-anim data-delay="80">
                        <label class="fl" for="email">Email Address</label>
                        <div class="iw">
                            <input type="email"
                                   name="email"
                                   id="email"
                                   class="fi"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                   required
                                   autocomplete="email"
                                   placeholder="you@example.com">
                            <i class="fas fa-envelope ii"></i>
                        </div>
                        <div class="field-hint" id="emailHint"></div>
                    </div>

                    <!-- Password -->
                    <div class="fg" data-anim data-delay="160">
                        <label class="fl" for="password">Password</label>
                        <div class="iw">
                            <input type="password"
                                   name="password"
                                   id="password"
                                   class="fi"
                                   required
                                   minlength="8"
                                   autocomplete="new-password"
                                   placeholder="Create a strong password">
                            <i class="fas fa-lock ii"></i>
                            <button type="button" class="toggle-pw" data-target="password" aria-label="Toggle password visibility">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>

                        <!-- Strength meter -->
                        <div class="pw-strength" id="pwStrength">
                            <div class="pw-bar-track">
                                <div class="pw-bar-fill" id="pwBarFill"></div>
                            </div>
                            <div class="pw-label">
                                <span class="pw-text" id="pwText">Enter a password</span>
                                <span id="pwScore" style="font-size:11px;color:var(--text-3);"></span>
                            </div>
                            <div class="pw-reqs">
                                <div class="pw-req" id="reqLen"><i class="fas fa-circle"></i> 8+ characters</div>
                                <div class="pw-req" id="reqUpper"><i class="fas fa-circle"></i> Uppercase letter</div>
                                <div class="pw-req" id="reqLower"><i class="fas fa-circle"></i> Lowercase letter</div>
                                <div class="pw-req" id="reqNum"><i class="fas fa-circle"></i> Number</div>
                            </div>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div class="fg" data-anim data-delay="240">
                        <label class="fl" for="confirm_password">Confirm Password</label>
                        <div class="iw">
                            <input type="password"
                                   name="confirm_password"
                                   id="confirm_password"
                                   class="fi"
                                   required
                                   autocomplete="new-password"
                                   placeholder="Re-enter your password">
                            <i class="fas fa-lock ii"></i>
                            <button type="button" class="toggle-pw" data-target="confirm_password" aria-label="Toggle password visibility">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="field-hint" id="confirmHint"></div>
                    </div>

                    <!-- Terms -->
                    <div class="terms-row" data-anim data-delay="320">
                        <label class="terms-label">
                            <input type="checkbox" id="terms" required>
                            <span class="cmark"><i class="fas fa-check"></i></span>
                            <span>I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></span>
                        </label>
                    </div>

                    <button type="submit" class="btn-reg" id="submitBtn" data-anim data-delay="400">
                        <span class="btn-s"></span>
                        <span class="btn-t">
                            <span>Create Account</span>
                            <i class="fas fa-arrow-right" style="font-size:12px;"></i>
                        </span>
                    </button>
                </form>

                <div class="divider" data-anim data-delay="440">or sign up with</div>

                <div class="social-row" data-anim data-delay="480">
                    <a href="#" class="btn-social"><i class="fab fa-google"></i> Google</a>
                    <a href="#" class="btn-social"><i class="fab fa-github"></i> GitHub</a>
                </div>

                <div class="reg-footer" data-anim data-delay="520">
                    <p>Already have an account? <a href="login.php">Sign in</a></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="page-footer">
        <p>&copy; 2025 Web-TeachHub. Built with <i class="fas fa-heart" style="color:var(--pink);font-size:10px;"></i> for Web-Teachers everywhere.</p>
    </footer>

    <script>
        // ═══════════ CANVAS PARTICLES ═══════════
        const canvas = document.getElementById('bgCanvas');
        const ctx = canvas.getContext('2d');
        let particles = [];
        let mouse = { x: -1000, y: -1000 };
        let scrollY = 0;

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight * 3;
        }

        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);
        document.addEventListener('mousemove', e => { mouse.x = e.clientX; mouse.y = e.clientY + scrollY; });
        window.addEventListener('scroll', () => { scrollY = window.scrollY; });

        class Particle {
            constructor() { this.reset(); }
            reset() {
                this.x = Math.random() * canvas.width;
                this.y = Math.random() * canvas.height;
                this.size = Math.random() * 1.5 + 0.5;
                this.speedX = (Math.random() - 0.5) * 0.3;
                this.speedY = (Math.random() - 0.5) * 0.3;
                this.opacity = Math.random() * 0.4 + 0.1;
                this.hue = Math.random() > 0.5 ? 160 : 220;
            }
            update() {
                this.x += this.speedX;
                this.y += this.speedY;
                const dx = mouse.x - this.x, dy = mouse.y - this.y;
                const dist = Math.sqrt(dx * dx + dy * dy);
                if (dist < 150) { this.x -= dx * 0.005; this.y -= dy * 0.005; }
                if (this.x < 0 || this.x > canvas.width || this.y < 0 || this.y > canvas.height) this.reset();
            }
            draw() {
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.fillStyle = `hsla(${this.hue}, 70%, 65%, ${this.opacity})`;
                ctx.fill();
            }
        }

        for (let i = 0; i < 100; i++) particles.push(new Particle());

        function drawLines() {
            for (let i = 0; i < particles.length; i++) {
                for (let j = i + 1; j < particles.length; j++) {
                    const dx = particles[i].x - particles[j].x, dy = particles[i].y - particles[j].y;
                    const dist = Math.sqrt(dx * dx + dy * dy);
                    if (dist < 120) {
                        ctx.beginPath();
                        ctx.moveTo(particles[i].x, particles[i].y);
                        ctx.lineTo(particles[j].x, particles[j].y);
                        ctx.strokeStyle = `rgba(52, 211, 153, ${0.035 * (1 - dist / 120)})`;
                        ctx.lineWidth = 0.5;
                        ctx.stroke();
                    }
                }
            }
        }

        function animateCanvas() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            particles.forEach(p => { p.update(); p.draw(); });
            drawLines();
            requestAnimationFrame(animateCanvas);
        }
        animateCanvas();

        // ═══════════ SCROLL ANIMATIONS ═══════════
        const animEls = document.querySelectorAll('[data-anim]');
        const obs = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const d = entry.target.dataset.delay || 0;
                    setTimeout(() => entry.target.classList.add('visible'), parseInt(d));
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -50px 0px' });
        animEls.forEach(el => obs.observe(el));

        const regObs = new IntersectionObserver((entries) => {
            entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
        }, { threshold: 0.1 });
        regObs.observe(document.getElementById('regContainer'));

        // ═══════════ SCROLL PROGRESS ═══════════
        const sectionIds = ['hero', 'benefits', 'register'];
        const dots = document.querySelectorAll('.sp-dot');
        const lines = [document.getElementById('line1'), document.getElementById('line2')];

        function updateProgress() {
            const sp = window.scrollY + window.innerHeight / 2;
            let active = 0;
            sectionIds.forEach((id, i) => {
                const s = document.getElementById(id);
                if (s && sp >= s.offsetTop) active = i;
            });
            dots.forEach((d, i) => d.classList.toggle('active', i <= active));
            lines.forEach((l, i) => {
                if (i < active) l.style.height = '100%';
                else if (i === active) {
                    const s1 = document.getElementById(sectionIds[i]);
                    const s2 = document.getElementById(sectionIds[i + 1]);
                    if (s1 && s2) {
                        const p = Math.min(1, Math.max(0, (sp - s1.offsetTop) / (s2.offsetTop - s1.offsetTop)));
                        l.style.height = (p * 100) + '%';
                    }
                } else l.style.height = '0%';
            });
        }

        window.addEventListener('scroll', updateProgress);
        updateProgress();
        dots.forEach(d => d.addEventListener('click', () => {
            const t = document.getElementById(d.dataset.target);
            if (t) t.scrollIntoView({ behavior: 'smooth' });
        }));

        // ═══════════ PARALLAX ═══════════
        const hTitle = document.querySelector('.hero-title');
        const hSub = document.querySelector('.hero-sub');
        const hCta = document.querySelector('.hero-cta');

        window.addEventListener('scroll', () => {
            const s = window.scrollY;
            if (hTitle) hTitle.style.transform = `translateY(${s * 0.15}px)`;
            if (hSub) hSub.style.transform = `translateY(${s * 0.1}px)`;
            if (hCta) hCta.style.transform = `translateY(${s * 0.08}px)`;
            const fade = Math.max(0, 1 - s / 600);
            document.querySelectorAll('.hero-badge,.hero-title,.hero-sub,.hero-cta,.scroll-ind').forEach(el => {
                el.style.opacity = fade;
            });
        });

        // ═══════════ 3D CARD TILT ═══════════
        const regCard = document.getElementById('regCard');
        document.getElementById('register').addEventListener('mousemove', e => {
            const r = regCard.getBoundingClientRect();
            const x = e.clientX - r.left, y = e.clientY - r.top;
            const rx = ((y - r.height / 2) / (r.height / 2)) * -2;
            const ry = ((x - r.width / 2) / (r.width / 2)) * 2;
            regCard.style.transform = `perspective(800px) rotateX(${rx}deg) rotateY(${ry}deg)`;
            regCard.style.transition = 'transform 0.1s ease-out';
        });
        document.getElementById('register').addEventListener('mouseleave', () => {
            regCard.style.transform = 'perspective(800px) rotateX(0) rotateY(0)';
            regCard.style.transition = 'transform 0.6s ease-out';
        });

        // Benefit card glow follow
        document.querySelectorAll('.ben-card').forEach(card => {
            card.addEventListener('mousemove', e => {
                const r = card.getBoundingClientRect();
                card.style.background = `radial-gradient(circle 200px at ${e.clientX - r.left}px ${e.clientY - r.top}px, rgba(52,211,153,0.04), rgba(255,255,255,0.02))`;
            });
            card.addEventListener('mouseleave', () => { card.style.background = 'var(--bg-el)'; });
        });

        // ═══════════ TOGGLE PASSWORDS ═══════════
        document.querySelectorAll('.toggle-pw').forEach(btn => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.dataset.target);
                const type = target.type === 'password' ? 'text' : 'password';
                target.type = type;
                const icon = btn.querySelector('i');
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
        });

        // ═══════════ REAL-TIME VALIDATION ═══════════
        const nameInput = document.getElementById('name');
        const emailInput = document.getElementById('email');
        const pwInput = document.getElementById('password');
        const confirmInput = document.getElementById('confirm_password');
        const nameHint = document.getElementById('nameHint');
        const emailHint = document.getElementById('emailHint');
        const confirmHint = document.getElementById('confirmHint');
        const pwStrength = document.getElementById('pwStrength');
        const pwBarFill = document.getElementById('pwBarFill');
        const pwText = document.getElementById('pwText');
        const pwScore = document.getElementById('pwScore');

        // Name validation
        nameInput.addEventListener('input', function () {
            const v = this.value.trim();
            this.classList.remove('valid', 'invalid');
            if (v.length === 0) {
                nameHint.className = 'field-hint';
                nameHint.innerHTML = '<i class="fas fa-info-circle" style="font-size:10px;"></i> 2–100 characters, letters, spaces, hyphens';
            } else if (v.length < 2) {
                this.classList.add('invalid');
                nameHint.className = 'field-hint error-hint';
                nameHint.innerHTML = '<i class="fas fa-times-circle" style="font-size:10px;"></i> Too short';
            } else if (!/^[a-zA-Z\s\-\'\.]+$/.test(v)) {
                this.classList.add('invalid');
                nameHint.className = 'field-hint error-hint';
                nameHint.innerHTML = '<i class="fas fa-times-circle" style="font-size:10px;"></i> Invalid characters';
            } else {
                this.classList.add('valid');
                nameHint.className = 'field-hint success-hint';
                nameHint.innerHTML = '<i class="fas fa-check-circle" style="font-size:10px;"></i> Looks good';
            }
        });

        // Email validation
        emailInput.addEventListener('input', function () {
            const v = this.value.trim();
            this.classList.remove('valid', 'invalid');
            if (v.length === 0) {
                emailHint.className = 'field-hint';
                emailHint.innerHTML = '';
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) {
                this.classList.add('invalid');
                emailHint.className = 'field-hint error-hint';
                emailHint.innerHTML = '<i class="fas fa-times-circle" style="font-size:10px;"></i> Enter a valid email';
            } else {
                this.classList.add('valid');
                emailHint.className = 'field-hint success-hint';
                emailHint.innerHTML = '<i class="fas fa-check-circle" style="font-size:10px;"></i> Valid email';
            }
        });

        // Password strength
        const reqs = {
            len: { el: document.getElementById('reqLen'), test: v => v.length >= 8 },
            upper: { el: document.getElementById('reqUpper'), test: v => /[A-Z]/.test(v) },
            lower: { el: document.getElementById('reqLower'), test: v => /[a-z]/.test(v) },
            num: { el: document.getElementById('reqNum'), test: v => /[0-9]/.test(v) }
        };

        pwInput.addEventListener('input', function () {
            const v = this.value;
            this.classList.remove('valid', 'invalid');

            if (v.length === 0) {
                pwStrength.classList.remove('show');
                pwBarFill.className = 'pw-bar-fill';
                pwText.className = 'pw-text';
                pwText.textContent = 'Enter a password';
                pwScore.textContent = '';
                Object.values(reqs).forEach(r => { r.el.classList.remove('met'); r.el.querySelector('i').className = 'fas fa-circle'; });
                return;
            }

            pwStrength.classList.add('show');

            let score = 0;
            Object.entries(reqs).forEach(([key, r]) => {
                const met = r.test(v);
                if (met) score++;
                r.el.classList.toggle('met', met);
                r.el.querySelector('i').className = met ? 'fas fa-check' : 'fas fa-circle';
            });

            // Bonus for special chars
            if (/[^A-Za-z0-9]/.test(v)) score = Math.min(score + 0.5, 4.5);

            pwBarFill.className = 'pw-bar-fill';
            pwText.className = 'pw-text';

            if (score <= 1) {
                pwBarFill.classList.add('weak');
                pwText.classList.add('weak');
                pwText.textContent = 'Weak';
            } else if (score <= 2) {
                pwBarFill.classList.add('fair');
                pwText.classList.add('fair');
                pwText.textContent = 'Fair';
            } else if (score <= 3) {
                pwBarFill.classList.add('good');
                pwText.classList.add('good');
                pwText.textContent = 'Good';
            } else {
                pwBarFill.classList.add('strong');
                pwText.classList.add('strong');
                pwText.textContent = 'Strong';
            }

            pwScore.textContent = Math.round((score / 4.5) * 100) + '%';

            // Check confirm match if confirm has value
            if (confirmInput.value.length > 0) validateConfirm();
        });

        // Confirm password
        function validateConfirm() {
            const v = confirmInput.value;
            confirmInput.classList.remove('valid', 'invalid');
            if (v.length === 0) {
                confirmHint.className = 'field-hint';
                confirmHint.innerHTML = '';
            } else if (v !== pwInput.value) {
                confirmInput.classList.add('invalid');
                confirmHint.className = 'field-hint error-hint';
                confirmHint.innerHTML = '<i class="fas fa-times-circle" style="font-size:10px;"></i> Passwords do not match';
            } else {
                confirmInput.classList.add('valid');
                confirmHint.className = 'field-hint success-hint';
                confirmHint.innerHTML = '<i class="fas fa-check-circle" style="font-size:10px;"></i> Passwords match';
            }
        }

        confirmInput.addEventListener('input', validateConfirm);

        // ═══════════ FORM SUBMIT ═══════════
        document.getElementById('regForm').addEventListener('submit', function (e) {
            // Client-side check for password match
            if (pwInput.value !== confirmInput.value) {
                e.preventDefault();
                confirmInput.classList.add('invalid');
                confirmHint.className = 'field-hint error-hint';
                confirmHint.innerHTML = '<i class="fas fa-times-circle" style="font-size:10px;"></i> Passwords do not match';
                confirmInput.focus();
                return;
            }

            // Terms check
            if (!document.getElementById('terms').checked) {
                e.preventDefault();
                const termsLabel = document.querySelector('.terms-label');
                termsLabel.style.animation = 'shakeIn 0.5s ease-out';
                setTimeout(() => termsLabel.style.animation = '', 500);
                return;
            }

            const btn = document.getElementById('submitBtn');
            const txt = btn.querySelector('.btn-t');
            txt.innerHTML = '<i class="fas fa-circle-notch fa-spin" style="font-size:14px;"></i> <span>Creating account...</span>';
            btn.style.pointerEvents = 'none';
            btn.style.opacity = '0.7';
        });
    </script>
</body>
</html>