<?php
require_once '../Backend/includes/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        
        if ($user['role'] === 'admin') {
            header("Location: ../backend/includes/dashboard.php");
        } else {
            header("Location: index.php");
        }
        exit();
    } else {
        $error = "Invalid email or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Web-TeachHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --bg: #050505;
            --bg-elevated: rgba(255,255,255,0.02);
            --bg-input: rgba(255,255,255,0.04);
            --border: rgba(255,255,255,0.06);
            --border-hover: rgba(255,255,255,0.12);
            --text: #ffffff;
            --text-2: rgba(255,255,255,0.55);
            --text-3: rgba(255,255,255,0.25);
            --accent: #a78bfa;
            --accent-2: #c4b5fd;
            --accent-3: #7c3aed;
            --accent-glow: rgba(167,139,250,0.12);
            --error-bg: rgba(239,68,68,0.08);
            --error-border: rgba(239,68,68,0.2);
            --error-text: #fca5a5;
            --blue: #3b82f6;
            --pink: #ec4899;
            --emerald: #34d399;
            --amber: #fbbf24;
        }

        html {
            scroll-behavior: smooth;
            scrollbar-width: thin;
            scrollbar-color: rgba(167,139,250,0.3) transparent;
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(167,139,250,0.3); border-radius: 10px; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* ═══════════ GLOBAL CANVAS / BACKGROUND ═══════════ */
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
                radial-gradient(ellipse 80% 60% at 20% 10%, rgba(167,139,250,0.06) 0%, transparent 60%),
                radial-gradient(ellipse 60% 50% at 80% 90%, rgba(59,130,246,0.04) 0%, transparent 60%),
                radial-gradient(ellipse 50% 40% at 50% 50%, rgba(236,72,153,0.03) 0%, transparent 60%);
        }

        .grid-overlay {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(255,255,255,0.015) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.015) 1px, transparent 1px);
            background-size: 80px 80px;
            mask-image: radial-gradient(ellipse 70% 70% at 50% 50%, black 20%, transparent 70%);
            -webkit-mask-image: radial-gradient(ellipse 70% 70% at 50% 50%, black 20%, transparent 70%);
        }

        /* ═══════════ SECTION 1 — HERO ═══════════ */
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

        /* Orbiting ring */
        .orbit-ring {
            position: absolute;
            width: 600px;
            height: 600px;
            border: 1px solid rgba(167,139,250,0.06);
            border-radius: 50%;
            animation: orbitSpin 40s linear infinite;
            pointer-events: none;
        }

        .orbit-ring::before {
            content: '';
            position: absolute;
            top: -4px;
            left: 50%;
            width: 8px;
            height: 8px;
            background: var(--accent);
            border-radius: 50%;
            box-shadow: 0 0 20px var(--accent);
        }

        .orbit-ring-2 {
            width: 450px;
            height: 450px;
            border-color: rgba(59,130,246,0.05);
            animation-duration: 30s;
            animation-direction: reverse;
        }

        .orbit-ring-2::before {
            background: var(--blue);
            box-shadow: 0 0 20px var(--blue);
            width: 6px;
            height: 6px;
        }

        @keyframes orbitSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 16px 6px 8px;
            background: rgba(167,139,250,0.06);
            border: 1px solid rgba(167,139,250,0.12);
            border-radius: 100px;
            font-size: 12px;
            color: var(--text-2);
            font-weight: 500;
            margin-bottom: 32px;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .hero-badge.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .hero-badge-dot {
            width: 20px;
            height: 20px;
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
            font-size: clamp(40px, 8vw, 80px);
            font-weight: 700;
            line-height: 1.05;
            letter-spacing: -0.03em;
            margin-bottom: 20px;
            opacity: 0;
            transform: translateY(40px);
            transition: all 1s cubic-bezier(0.16, 1, 0.3, 1) 0.15s;
        }

        .hero-title.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .hero-title .gradient-text {
            background: linear-gradient(135deg, var(--accent) 0%, var(--blue) 50%, var(--pink) 100%);
            background-size: 200% 200%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: gradientShift 6s ease-in-out infinite;
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .hero-subtitle {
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

        .hero-subtitle.visible {
            opacity: 1;
            transform: translateY(0);
        }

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
            box-shadow: 0 4px 30px rgba(167,139,250,0.3), 0 0 0 0 rgba(167,139,250,0.2);
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1) 0.45s, box-shadow 0.3s ease, transform 0.3s ease;
            animation: ctaPulse 3s ease-in-out infinite 2s;
        }

        .hero-cta.visible {
            opacity: 1;
            transform: translateY(0);
        }

        @keyframes ctaPulse {
            0%, 100% { box-shadow: 0 4px 30px rgba(167,139,250,0.3), 0 0 0 0 rgba(167,139,250,0.2); }
            50% { box-shadow: 0 4px 30px rgba(167,139,250,0.3), 0 0 0 12px rgba(167,139,250,0); }
        }

        .hero-cta:hover {
            transform: translateY(-2px) scale(1.02);
            box-shadow: 0 8px 40px rgba(167,139,250,0.4);
        }

        .hero-cta .shimmer {
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            animation: shimmer 3s ease-in-out infinite;
        }

        @keyframes shimmer {
            0% { left: -100%; }
            50% { left: 100%; }
            100% { left: 100%; }
        }

        .hero-cta span { position: relative; z-index: 1; }

        /* Scroll indicator */
        .scroll-indicator {
            position: absolute;
            bottom: 40px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            opacity: 0;
            transition: opacity 1s ease 1.5s;
        }

        .scroll-indicator.visible { opacity: 1; }

        .scroll-indicator span {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.15em;
            color: var(--text-3);
            font-weight: 500;
        }

        .scroll-mouse {
            width: 24px;
            height: 38px;
            border: 2px solid rgba(255,255,255,0.15);
            border-radius: 12px;
            position: relative;
        }

        .scroll-mouse::before {
            content: '';
            position: absolute;
            top: 6px;
            left: 50%;
            transform: translateX(-50%);
            width: 3px;
            height: 8px;
            background: var(--accent);
            border-radius: 3px;
            animation: scrollDot 2s ease-in-out infinite;
        }

        @keyframes scrollDot {
            0%, 100% { opacity: 1; transform: translateX(-50%) translateY(0); }
            50% { opacity: 0.3; transform: translateX(-50%) translateY(12px); }
        }

        /* ═══════════ SECTION 2 — FEATURES ═══════════ */
        .features {
            position: relative;
            z-index: 2;
            padding: 80px 24px 100px;
            max-width: 1100px;
            margin: 0 auto;
        }

        .features-label {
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

        .features-label.visible { opacity: 1; transform: translateY(0); }

        .features-heading {
            text-align: center;
            font-family: 'Playfair Display', serif;
            font-size: clamp(28px, 4vw, 40px);
            font-weight: 600;
            letter-spacing: -0.02em;
            margin-bottom: 60px;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1) 0.1s;
        }

        .features-heading.visible { opacity: 1; transform: translateY(0); }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .feature-card {
            background: var(--bg-elevated);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 32px 28px;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            opacity: 0;
            transform: translateY(40px) scale(0.96);
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(167,139,250,0.3), transparent);
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .feature-card.visible {
            opacity: 1;
            transform: translateY(0) scale(1);
        }

        .feature-card:hover {
            border-color: var(--border-hover);
            transform: translateY(-4px) scale(1.01);
            background: rgba(255,255,255,0.035);
        }

        .feature-card:hover::before { opacity: 1; }

        .feature-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 20px;
            transition: transform 0.3s ease;
        }

        .feature-card:hover .feature-icon { transform: scale(1.1) rotate(-3deg); }

        .fi-purple { background: rgba(167,139,250,0.1); color: var(--accent); }
        .fi-blue { background: rgba(59,130,246,0.1); color: var(--blue); }
        .fi-pink { background: rgba(236,72,153,0.1); color: var(--pink); }
        .fi-emerald { background: rgba(52,211,153,0.1); color: var(--emerald); }
        .fi-amber { background: rgba(251,191,36,0.1); color: var(--amber); }
        .fi-violet { background: rgba(124,58,237,0.1); color: #a78bfa; }

        .feature-card h3 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text);
        }

        .feature-card p {
            font-size: 13px;
            line-height: 1.7;
            color: var(--text-2);
            font-weight: 400;
        }

        /* ═══════════ SECTION 3 — STATS BAR ═══════════ */
        .stats-bar {
            position: relative;
            z-index: 2;
            max-width: 900px;
            margin: 0 auto 80px;
            padding: 0 24px;
        }

        .stats-inner {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1px;
            background: var(--border);
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: hidden;
        }

        .stat-item {
            background: var(--bg);
            padding: 32px 24px;
            text-align: center;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .stat-item.visible { opacity: 1; transform: translateY(0); }

        .stat-number {
            font-size: clamp(28px, 3vw, 36px);
            font-weight: 800;
            background: linear-gradient(135deg, var(--text), var(--text-2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
            margin-bottom: 6px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-3);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* ═══════════ SECTION 4 — LOGIN ═══════════ */
        .login-section {
            position: relative;
            z-index: 2;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 80px 24px;
        }

        .login-section::before {
            content: '';
            position: absolute;
            top: -200px;
            left: 50%;
            transform: translateX(-50%);
            width: 800px;
            height: 400px;
            background: radial-gradient(ellipse, rgba(167,139,250,0.06) 0%, transparent 70%);
            pointer-events: none;
        }

        .login-container {
            width: 100%;
            max-width: 440px;
            opacity: 0;
            transform: translateY(50px);
            transition: all 1s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .login-container.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .login-brand {
            text-align: center;
            margin-bottom: 36px;
        }

        .login-brand-icon {
            width: 52px;
            height: 52px;
            background: linear-gradient(135deg, var(--accent), var(--accent-3));
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
            margin-bottom: 16px;
            box-shadow: 0 8px 32px rgba(167,139,250,0.25);
        }

        .login-brand h1 {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 600;
            letter-spacing: -0.02em;
            margin-bottom: 4px;
        }

        .login-brand p {
            font-size: 13px;
            color: var(--text-2);
            font-weight: 300;
        }

        .login-card {
            background: rgba(255,255,255,0.02);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 36px 32px;
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .login-card:hover {
            border-color: var(--border-hover);
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .login-card-header {
            margin-bottom: 28px;
        }

        .login-card-header h2 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .login-card-header p {
            font-size: 13px;
            color: var(--text-2);
            font-weight: 300;
        }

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

        /* Form Fields */
        .form-group {
            margin-bottom: 18px;
            opacity: 0;
            transform: translateX(-15px);
            transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .form-group.visible {
            opacity: 1;
            transform: translateX(0);
        }

        .form-label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-2);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap .i-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-3);
            font-size: 14px;
            transition: color 0.3s ease;
            pointer-events: none;
            z-index: 1;
        }

        .f-input {
            width: 100%;
            background: var(--bg-input);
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

        .f-input::placeholder { color: var(--text-3); font-weight: 300; }

        .f-input:focus {
            border-color: rgba(167,139,250,0.4);
            background: rgba(167,139,250,0.02);
            box-shadow: 0 0 0 4px var(--accent-glow);
        }

        .f-input:focus ~ .i-icon { color: var(--accent); }

        .toggle-pw {
            position: absolute;
            right: 14px;
            top: 50%;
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

        /* Options Row */
        .form-opts {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.5s ease;
        }

        .form-opts.visible { opacity: 1; transform: translateY(0); }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            user-select: none;
        }

        .remember input { display: none; }

        .cmark {
            width: 18px;
            height: 18px;
            border: 1.5px solid var(--border-hover);
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .cmark i { font-size: 9px; color: white; opacity: 0; transform: scale(0); transition: all 0.2s ease; }

        .remember input:checked + .cmark {
            background: var(--accent);
            border-color: var(--accent);
        }

        .remember input:checked + .cmark i { opacity: 1; transform: scale(1); }

        .remember span { font-size: 13px; color: var(--text-2); }

        .forgot {
            font-size: 13px;
            color: var(--accent);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }

        .forgot:hover { color: var(--accent-2); }

        /* Submit */
        .btn-login {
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
            box-shadow: 0 4px 24px rgba(167,139,250,0.3);
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s ease, transform 0.3s ease;
        }

        .btn-login.visible { opacity: 1; transform: translateY(0); }

        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 36px rgba(167,139,250,0.4);
        }

        .btn-login:active { transform: translateY(0); }

        .btn-login .btn-s {
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transition: left 0.5s ease;
        }

        .btn-login:hover .btn-s { left: 100%; }

        .btn-login .btn-t {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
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
            background: var(--bg-input);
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
            border-color: var(--border-hover);
            color: var(--text);
            transform: translateY(-1px);
        }

        .btn-social i { font-size: 16px; }

        /* Footer */
        .login-footer {
            text-align: center;
            opacity: 0;
            transition: opacity 0.5s ease;
        }

        .login-footer.visible { opacity: 1; }

        .login-footer p {
            font-size: 13px;
            color: var(--text-2);
        }

        .login-footer a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }

        .login-footer a:hover { color: var(--accent-2); }

        /* Demo */
        .demo-pill {
            text-align: center;
            margin-top: 28px;
            opacity: 0;
            transition: opacity 0.5s ease 0.3s;
        }

        .demo-pill.visible { opacity: 1; }

        .demo-pill-inner {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 18px;
            background: rgba(167,139,250,0.04);
            border: 1px solid rgba(167,139,250,0.08);
            border-radius: 100px;
            font-size: 11px;
            color: var(--text-3);
        }

        .demo-pill-inner i { color: var(--accent); font-size: 11px; }

        .demo-pill-inner code {
            color: var(--accent-2);
            font-family: 'SF Mono', 'Fira Code', monospace;
            font-size: 10px;
            background: rgba(167,139,250,0.06);
            padding: 2px 6px;
            border-radius: 4px;
        }

        /* ═══════════ PROGRESS INDICATOR (side) ═══════════ */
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
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: rgba(255,255,255,0.1);
            border: 1.5px solid rgba(255,255,255,0.1);
            transition: all 0.4s ease;
            cursor: pointer;
        }

        .sp-dot.active {
            background: var(--accent);
            border-color: var(--accent);
            box-shadow: 0 0 12px rgba(167,139,250,0.4);
            transform: scale(1.3);
        }

        .sp-line {
            width: 1.5px;
            height: 24px;
            background: rgba(255,255,255,0.06);
            position: relative;
            overflow: hidden;
        }

        .sp-line-fill {
            width: 100%;
            height: 0%;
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

        .page-footer p {
            font-size: 12px;
            color: var(--text-3);
            font-weight: 400;
        }

        .page-footer a {
            color: var(--text-2);
            text-decoration: none;
            transition: color 0.2s;
        }

        .page-footer a:hover { color: var(--accent); }

        /* ═══════════ RESPONSIVE ═══════════ */
        @media (max-width: 768px) {
            .features-grid { grid-template-columns: 1fr; }
            .stats-inner { grid-template-columns: repeat(2, 1fr); }
            .scroll-progress { display: none; }
            .orbit-ring, .orbit-ring-2 { display: none; }
        }

        @media (max-width: 480px) {
            .login-card { padding: 28px 20px; border-radius: 18px; }
            .social-row { grid-template-columns: 1fr; }
        }

        *:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        .f-input:focus-visible { outline: none; }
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
        <div class="sp-dot" data-target="features"></div>
        <div class="sp-line"><div class="sp-line-fill" id="line2"></div></div>
        <div class="sp-dot" data-target="stats"></div>
        <div class="sp-line"><div class="sp-line-fill" id="line3"></div></div>
        <div class="sp-dot" data-target="login"></div>
    </nav>

    <!-- ═════════ HERO ═════════ -->
    <!-- <section class="hero" id="hero">
        <div class="orbit-ring"></div>
        <div class="orbit-ring orbit-ring-2"></div>

        <div class="hero-badge" data-anim>
            <span class="hero-badge-dot"><i class="fas fa-bolt"></i></span>
            Trusted by 50,000+ Web-Teachers worldwide
        </div>

        <h1 class="hero-title" data-anim>
            Web-Teach Without<br><span class="gradient-text">Limits</span>
        </h1>

        <p class="hero-subtitle" data-anim>
            Access world-class courses, connect with expert instructors, and build skills that matter — all in one place.
        </p>

        <a href="#login" class="hero-cta" data-anim>
            <span class="shimmer"></span>
            <span>Get Started <i class="fas fa-arrow-down" style="font-size:12px;"></i></span>
        </a>

        <div class="scroll-indicator" data-anim>
            <div class="scroll-mouse"></div>
            <span>Scroll</span>
        </div>
    </section> -->

    <!-- ═════════ FEATURES ═════════ -->
    <!-- <section class="features" id="features">
        <div class="features-label" data-anim>Why Web-TeachHub</div>
        <h2 class="features-heading" data-anim>Everything you need to grow</h2>

        <div class="features-grid">
            <div class="feature-card" data-anim data-delay="0">
                <div class="feature-icon fi-purple"><i class="fas fa-play-circle"></i></div>
                <h3>HD Video Courses</h3>
                <p>Binge-worthy lessons filmed in studio quality with downloadable resources.</p>
            </div>
            <div class="feature-card" data-anim data-delay="100">
                <div class="feature-icon fi-blue"><i class="fas fa-code"></i></div>
                <h3>Interactive Labs</h3>
                <p>Write, run, and test code directly in the browser — no setup needed.</p>
            </div>
            <div class="feature-card" data-anim data-delay="200">
                <div class="feature-icon fi-pink"><i class="fas fa-certificate"></i></div>
                <h3>Verified Certificates</h3>
                <p>Earn industry-recognized certificates to boost your résumé and LinkedIn.</p>
            </div>
            <div class="feature-card" data-anim data-delay="300">
                <div class="feature-icon fi-emerald"><i class="fas fa-users"></i></div>
                <h3>Community Access</h3>
                <p>Join study groups, forums, and live Q&A sessions with peers and mentors.</p>
            </div>
            <div class="feature-card" data-anim data-delay="400">
                <div class="feature-icon fi-amber"><i class="fas fa-brain"></i></div>
                <h3>AI-Powered Paths</h3>
                <p>Personalized Web-Teaching roadmaps that adapt to your pace and goals.</p>
            </div>
            <div class="feature-card" data-anim data-delay="500">
                <div class="feature-icon fi-violet"><i class="fas fa-mobile-alt"></i></div>
                <h3>Web-Teach Anywhere</h3>
                <p>Seamless experience across desktop, tablet, and mobile with offline support.</p>
            </div>
        </div>
    </section> -->

    <!-- ═════════ STATS ═════════ -->
    <!-- <section class="stats-bar" id="stats">
        <div class="stats-inner">
            <div class="stat-item" data-anim data-delay="0">
                <div class="stat-number" data-count="50000">0</div>
                <div class="stat-label">Students</div>
            </div>
            <div class="stat-item" data-anim data-delay="100">
                <div class="stat-number" data-count="1200">0</div>
                <div class="stat-label">Courses</div>
            </div>
            <div class="stat-item" data-anim data-delay="200">
                <div class="stat-number" data-count="350">0</div>
                <div class="stat-label">Instructors</div>
            </div>
            <div class="stat-item" data-anim data-delay="300">
                <div class="stat-number" data-count="98">0</div>
                <div class="stat-label">% Satisfaction</div>
            </div>
        </div>
    </section> -->

    <!-- ═════════ LOGIN ═════════ -->
    <section class="login-section" id="login">
        <div class="login-container" id="loginContainer">
            <div class="login-brand">
                <div class="login-brand-icon"><i class="fas fa-graduation-cap"></i></div>
                <h1>Welcome Back</h1>
                <p>Sign in to continue to Web-TeachHub</p>
            </div>

            <div class="login-card">
                <div class="login-card-header">
                    <h2>Sign In</h2>
                    <p>Enter your credentials to access your account</p>
                </div>

                <?php if(isset($error)): ?>
                    <div class="error-alert">
                        <i class="fas fa-circle-exclamation"></i>
                        <span><?= $error ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" id="loginForm">
                    <div class="form-group" data-anim data-delay="0">
                        <label class="form-label" for="email">Email Address</label>
                        <div class="input-wrap">
                            <input type="email" name="email" id="email" class="f-input" placeholder="you@example.com" required autocomplete="email">
                            <i class="fas fa-envelope i-icon"></i>
                        </div>
                    </div>

                    <div class="form-group" data-anim data-delay="100">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-wrap">
                            <input type="password" name="password" id="password" class="f-input" placeholder="Enter your password" required autocomplete="current-password">
                            <i class="fas fa-lock i-icon"></i>
                            <button type="button" class="toggle-pw" id="togglePw" aria-label="Toggle password visibility">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-opts" data-anim data-delay="200">
                        <label class="remember">
                            <input type="checkbox" name="remember">
                            <span class="cmark"><i class="fas fa-check"></i></span>
                            <span>Remember me</span>
                        </label>
                        <a href="#" class="forgot">Forgot password?</a>
                    </div>

                    <button type="submit" class="btn-login" id="submitBtn" data-anim data-delay="300">
                        <span class="btn-s"></span>
                        <span class="btn-t">
                            <span>Sign In</span>
                            <i class="fas fa-arrow-right" style="font-size:12px;"></i>
                        </span>
                    </button>
                </form>

                <div class="divider" data-anim data-delay="350">or continue with</div>

                <div class="social-row" data-anim data-delay="400">
                    <a href="#" class="btn-social"><i class="fab fa-google"></i> Google</a>
                    <a href="#" class="btn-social"><i class="fab fa-github"></i> GitHub</a>
                </div>

                <div class="login-footer" data-anim data-delay="450">
                    <p>Don't have an account? <a href="register.php">Create one</a></p>
                </div>
            </div>

            <div class="demo-pill" data-anim data-delay="500">
                <div class="demo-pill-inner">
                    <i class="fas fa-flask"></i>
                    Demo: <code>admin@example.com</code> / <code>admin123</code>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="page-footer">
        <p>&copy; 2025 Web-TeachHub. Built with <i class="fas fa-heart" style="color:var(--pink);font-size:10px;"></i> for Web-Teachers everywhere.</p>
    </footer>

    <script>
        // ═══════════ CANVAS PARTICLE BACKGROUND ═══════════
        const canvas = document.getElementById('bgCanvas');
        const ctx = canvas.getContext('2d');
        let particles = [];
        let mouse = { x: -1000, y: -1000 };
        let scrollY = 0;

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight * 4;
        }

        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);

        document.addEventListener('mousemove', e => {
            mouse.x = e.clientX;
            mouse.y = e.clientY + scrollY;
        });

        window.addEventListener('scroll', () => {
            scrollY = window.scrollY;
        });

        class Particle {
            constructor() {
                this.reset();
            }
            reset() {
                this.x = Math.random() * canvas.width;
                this.y = Math.random() * canvas.height;
                this.size = Math.random() * 1.5 + 0.5;
                this.speedX = (Math.random() - 0.5) * 0.3;
                this.speedY = (Math.random() - 0.5) * 0.3;
                this.opacity = Math.random() * 0.4 + 0.1;
                this.hue = Math.random() > 0.5 ? 260 : 220;
            }
            update() {
                this.x += this.speedX;
                this.y += this.speedY;

                const dx = mouse.x - this.x;
                const dy = mouse.y - this.y;
                const dist = Math.sqrt(dx * dx + dy * dy);
                if (dist < 150) {
                    this.x -= dx * 0.005;
                    this.y -= dy * 0.005;
                }

                if (this.x < 0 || this.x > canvas.width || this.y < 0 || this.y > canvas.height) {
                    this.reset();
                }
            }
            draw() {
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.fillStyle = `hsla(${this.hue}, 70%, 70%, ${this.opacity})`;
                ctx.fill();
            }
        }

        for (let i = 0; i < 120; i++) particles.push(new Particle());

        function drawLines() {
            for (let i = 0; i < particles.length; i++) {
                for (let j = i + 1; j < particles.length; j++) {
                    const dx = particles[i].x - particles[j].x;
                    const dy = particles[i].y - particles[j].y;
                    const dist = Math.sqrt(dx * dx + dy * dy);
                    if (dist < 120) {
                        ctx.beginPath();
                        ctx.moveTo(particles[i].x, particles[i].y);
                        ctx.lineTo(particles[j].x, particles[j].y);
                        ctx.strokeStyle = `rgba(167, 139, 250, ${0.04 * (1 - dist / 120)})`;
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

        // ═══════════ SCROLL-TRIGGERED ANIMATIONS ═══════════
        const animElements = document.querySelectorAll('[data-anim]');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const delay = entry.target.dataset.delay || 0;
                    setTimeout(() => {
                        entry.target.classList.add('visible');
                    }, parseInt(delay));

                    // Counter animation
                    if (entry.target.querySelector('[data-count]')) {
                        const el = entry.target.querySelector('[data-count]');
                        const target = parseInt(el.dataset.count);
                        animateCounter(el, target);
                    }
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -50px 0px' });

        animElements.forEach(el => observer.observe(el));

        // Also observe the login container
        const loginObs = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, { threshold: 0.1 });

        loginObs.observe(document.getElementById('loginContainer'));

        // ═══════════ COUNTER ANIMATION ═══════════
        function animateCounter(el, target) {
            let current = 0;
            const increment = target / 60;
            const suffix = target >= 1000 ? '+' : (el.closest('.stat-item').querySelector('.stat-label').textContent.includes('%') ? '%' : '+');

            function step() {
                current += increment;
                if (current >= target) {
                    current = target;
                    el.textContent = target >= 1000
                        ? (target / 1000).toFixed(0) + 'K+'
                        : target + suffix;
                    return;
                }
                el.textContent = current >= 1000
                    ? (current / 1000).toFixed(1) + 'K'
                    : Math.floor(current) + (target < 100 ? suffix : '');
                requestAnimationFrame(step);
            }
            step();
        }

        // ═══════════ SCROLL PROGRESS NAV ═══════════
        const sections = ['hero', 'features', 'stats', 'login'];
        const dots = document.querySelectorAll('.sp-dot');
        const lines = [
            document.getElementById('line1'),
            document.getElementById('line2'),
            document.getElementById('line3')
        ];

        function updateProgress() {
            const scrollPos = window.scrollY + window.innerHeight / 2;
            let activeIndex = 0;

            sections.forEach((id, i) => {
                const section = document.getElementById(id);
                if (section && scrollPos >= section.offsetTop) {
                    activeIndex = i;
                }
            });

            dots.forEach((dot, i) => {
                dot.classList.toggle('active', i <= activeIndex);
            });

            lines.forEach((line, i) => {
                if (i < activeIndex) {
                    line.style.height = '100%';
                } else if (i === activeIndex) {
                    const section = document.getElementById(sections[i]);
                    const nextSection = document.getElementById(sections[i + 1]);
                    if (section && nextSection) {
                        const progress = Math.min(1, Math.max(0,
                            (scrollPos - section.offsetTop) / (nextSection.offsetTop - section.offsetTop)
                        ));
                        line.style.height = (progress * 100) + '%';
                    }
                } else {
                    line.style.height = '0%';
                }
            });
        }

        window.addEventListener('scroll', updateProgress);
        updateProgress();

        // Dot click navigation
        dots.forEach(dot => {
            dot.addEventListener('click', () => {
                const target = document.getElementById(dot.dataset.target);
                if (target) target.scrollIntoView({ behavior: 'smooth' });
            });
        });

        // ═══════════ PARALLAX ON SCROLL ═══════════
        const heroTitle = document.querySelector('.hero-title');
        const heroSub = document.querySelector('.hero-subtitle');
        const heroCta = document.querySelector('.hero-cta');

        window.addEventListener('scroll', () => {
            const s = window.scrollY;
            if (heroTitle) heroTitle.style.transform = `translateY(${s * 0.15}px)`;
            if (heroSub) heroSub.style.transform = `translateY(${s * 0.1}px)`;
            if (heroCta) heroCta.style.transform = `translateY(${s * 0.08}px)`;

            // Fade hero elements
            const fade = Math.max(0, 1 - s / 600);
            document.querySelectorAll('.hero-badge, .hero-title, .hero-subtitle, .hero-cta, .scroll-indicator').forEach(el => {
                el.style.opacity = fade;
            });
        });

        // ═══════════ TOGGLE PASSWORD ═══════════
        const togglePw = document.getElementById('togglePw');
        const pwInput = document.getElementById('password');

        togglePw.addEventListener('click', () => {
            const type = pwInput.type === 'password' ? 'text' : 'password';
            pwInput.type = type;
            const icon = togglePw.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });

        // ═══════════ FORM SUBMIT LOADING ═══════════
        document.getElementById('loginForm').addEventListener('submit', () => {
            const btn = document.getElementById('submitBtn');
            const txt = btn.querySelector('.btn-t');
            txt.innerHTML = '<i class="fas fa-circle-notch fa-spin" style="font-size:14px;"></i> <span>Signing in...</span>';
            btn.style.pointerEvents = 'none';
            btn.style.opacity = '0.7';
        });

        // ═══════════ 3D CARD TILT ═══════════
        const loginCard = document.querySelector('.login-card');

        document.getElementById('login').addEventListener('mousemove', e => {
            const rect = loginCard.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const cx = rect.width / 2;
            const cy = rect.height / 2;
            const rx = ((y - cy) / cy) * -2;
            const ry = ((x - cx) / cx) * 2;
            loginCard.style.transform = `perspective(800px) rotateX(${rx}deg) rotateY(${ry}deg)`;
            loginCard.style.transition = 'transform 0.1s ease-out';
        });

        document.getElementById('login').addEventListener('mouseleave', () => {
            loginCard.style.transform = 'perspective(800px) rotateX(0) rotateY(0)';
            loginCard.style.transition = 'transform 0.6s ease-out';
        });

        // ═══════════ FEATURE CARD GLOW FOLLOW ═══════════
        document.querySelectorAll('.feature-card').forEach(card => {
            card.addEventListener('mousemove', e => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                card.style.background = `radial-gradient(circle 200px at ${x}px ${y}px, rgba(167,139,250,0.04), rgba(255,255,255,0.02))`;
            });
            card.addEventListener('mouseleave', () => {
                card.style.background = 'var(--bg-elevated)';
            });
        });
    </script>
</body>
</html>