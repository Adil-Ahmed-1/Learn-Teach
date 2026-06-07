<?php
require_once '../Backend/includes/config.php';
require_once '../Backend/includes/functions.php';

 $courses = getAllCourses();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Web-TeachHub - Online Web-Teaching Platform</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --white: #ffffff;
            --bg: #fafafa;
            --bg-alt: #f5f5f7;
            --bg-card: #ffffff;
            --text-primary: #1a1a2e;
            --text-secondary: #555770;
            --text-muted: #9496a8;
            --accent: #4f46e5;
            --accent-light: #eef2ff;
            --accent-hover: #4338ca;
            --border: #e8e8ed;
            --border-light: #f0f0f4;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04), 0 1px 2px rgba(0,0,0,0.03);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.06), 0 1px 4px rgba(0,0,0,0.04);
            --shadow-lg: 0 12px 40px rgba(0,0,0,0.08), 0 4px 12px rgba(0,0,0,0.04);
            --shadow-xl: 0 20px 60px rgba(0,0,0,0.1), 0 8px 20px rgba(0,0,0,0.04);
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 20px;
            --radius-xl: 24px;
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--white);
            color: var(--text-primary);
            line-height: 1.6;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        ::selection {
            background: var(--accent);
            color: white;
        }

        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #d1d1d6; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #b0b0b8; }

        /* ===== NAVBAR ===== */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            padding: 20px 32px;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .navbar.scrolled {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-light);
            padding: 14px 32px;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text-primary);
            font-weight: 700;
            font-size: 19px;
            letter-spacing: -0.03em;
        }

        .nav-brand-icon {
            width: 36px;
            height: 36px;
            background: var(--accent);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 15px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 4px;
            list-style: none;
        }

        .nav-link {
            text-decoration: none;
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: var(--radius-sm);
            transition: all 0.2s ease;
        }

        .nav-link:hover {
            color: var(--text-primary);
            background: var(--bg-alt);
        }

        .nav-btn {
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            padding: 9px 20px;
            border-radius: var(--radius-sm);
            transition: all 0.25s ease;
            border: none;
            cursor: pointer;
            font-family: inherit;
        }

        .nav-btn-ghost {
            color: var(--text-secondary);
            background: transparent;
        }

        .nav-btn-ghost:hover {
            color: var(--text-primary);
            background: var(--bg-alt);
        }

        .nav-btn-primary {
            color: white;
            background: var(--accent);
            margin-left: 4px;
        }

        .nav-btn-primary:hover {
            background: var(--accent-hover);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.35);
        }

        .mobile-toggle {
            display: none;
            background: var(--bg-alt);
            border: 1px solid var(--border);
            color: var(--text-primary);
            width: 40px;
            height: 40px;
            border-radius: var(--radius-sm);
            font-size: 15px;
            cursor: pointer;
            transition: all 0.2s ease;
            align-items: center;
            justify-content: center;
        }

        .mobile-toggle:hover {
            background: var(--border);
        }

        .mobile-menu {
            display: none;
            position: fixed;
            top: 72px;
            left: 20px;
            right: 20px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 12px;
            z-index: 999;
            box-shadow: var(--shadow-xl);
            animation: slideDown 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .mobile-menu.active { display: block; }

        .mobile-menu a {
            display: block;
            text-decoration: none;
            color: var(--text-secondary);
            font-size: 15px;
            font-weight: 500;
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            transition: all 0.2s ease;
        }

        .mobile-menu a:hover {
            color: var(--text-primary);
            background: var(--bg-alt);
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .nav-links { display: none; }
            .mobile-toggle { display: flex; }
            .navbar { padding: 16px 20px; }
            .navbar.scrolled { padding: 12px 20px; }
        }

        /* ===== HERO ===== */
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            padding: 140px 32px 100px;
            overflow: hidden;
            background: linear-gradient(180deg, var(--white) 0%, var(--bg) 100%);
        }

        .hero-decoration {
            position: absolute;
            pointer-events: none;
        }

        .hero-circle-1 {
            width: 600px;
            height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(79,70,229,0.06) 0%, transparent 70%);
            top: -100px;
            right: -150px;
            animation: gentleFloat 10s ease-in-out infinite;
        }

        .hero-circle-2 {
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(79,70,229,0.04) 0%, transparent 70%);
            bottom: -50px;
            left: -100px;
            animation: gentleFloat 10s ease-in-out infinite 4s;
        }

        .hero-dots {
            position: absolute;
            top: 20%;
            right: 10%;
            width: 80px;
            height: 80px;
            background-image: radial-gradient(circle, #d1d5db 1px, transparent 1px);
            background-size: 16px 16px;
            opacity: 0.5;
        }

        @keyframes gentleFloat {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(15px, -15px); }
        }

        .hero-content {
            position: relative;
            z-index: 2;
            text-align: center;
            max-width: 780px;
            margin: 0 auto;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 16px 6px 8px;
            background: var(--accent-light);
            border: 1px solid rgba(79,70,229,0.12);
            border-radius: 100px;
            font-size: 13px;
            font-weight: 500;
            color: var(--accent);
            margin-bottom: 32px;
            animation: fadeUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
        }

        .hero-badge-dot {
            width: 7px;
            height: 7px;
            background: var(--accent);
            border-radius: 50%;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.85); }
        }

        .hero-title {
            font-size: clamp(38px, 6.5vw, 68px);
            font-weight: 700;
            line-height: 1.08;
            letter-spacing: -0.04em;
            color: var(--text-primary);
            margin-bottom: 24px;
            animation: fadeUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) 0.1s forwards;
            opacity: 0;
        }

        .hero-title span {
            background: linear-gradient(135deg, var(--accent) 0%, #7c3aed 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-subtitle {
            font-size: 18px;
            color: var(--text-secondary);
            font-weight: 400;
            line-height: 1.7;
            max-width: 560px;
            margin: 0 auto 40px;
            animation: fadeUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) 0.2s forwards;
            opacity: 0;
        }

        .hero-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            animation: fadeUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) 0.3s forwards;
            opacity: 0;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 28px;
            background: var(--accent);
            color: white;
            font-size: 15px;
            font-weight: 500;
            border-radius: var(--radius-md);
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.25s ease;
        }

        .btn-primary:hover {
            background: var(--accent-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(79, 70, 229, 0.3);
        }

        .btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 28px;
            background: var(--white);
            color: var(--text-primary);
            font-size: 15px;
            font-weight: 500;
            border-radius: var(--radius-md);
            text-decoration: none;
            border: 1px solid var(--border);
            cursor: pointer;
            font-family: inherit;
            transition: all 0.25s ease;
        }

        .btn-secondary:hover {
            border-color: #ccc;
            background: var(--bg-alt);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .hero-stats {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 48px;
            margin-top: 72px;
            animation: fadeUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) 0.4s forwards;
            opacity: 0;
        }

        .hero-stat { text-align: center; }

        .hero-stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--text-primary);
            letter-spacing: -0.03em;
        }

        .hero-stat-label {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 2px;
            font-weight: 400;
        }

        .hero-stat-divider {
            width: 1px;
            height: 36px;
            background: var(--border);
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 640px) {
            .hero { padding: 120px 20px 80px; }
            .hero-stats { gap: 24px; }
            .hero-stat-value { font-size: 22px; }
            .hero-stat-divider { display: none; }
            .hero-dots { display: none; }
        }

        /* ===== LOGOS MARQUEE ===== */
        .logos-section {
            padding: 48px 0;
            border-top: 1px solid var(--border-light);
            border-bottom: 1px solid var(--border-light);
            background: var(--white);
            overflow: hidden;
        }

        .logos-label {
            text-align: center;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--text-muted);
            margin-bottom: 28px;
        }

        .logos-track {
            display: flex;
            gap: 56px;
            animation: marquee 35s linear infinite;
            width: max-content;
        }

        .logo-item {
            font-size: 18px;
            font-weight: 600;
            color: #c8c8d0;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 10px;
            user-select: none;
        }

        .logo-item i { font-size: 20px; }

        @keyframes marquee {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }

        /* ===== SECTIONS ===== */
        .section {
            padding: 120px 32px;
            position: relative;
        }

        .section-alt { background: var(--bg); }

        .section-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-header {
            text-align: center;
            margin-bottom: 64px;
        }

        .section-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--accent);
            margin-bottom: 16px;
        }

        .section-label::before,
        .section-label::after {
            content: '';
            width: 20px;
            height: 1px;
            background: var(--accent);
            opacity: 0.3;
        }

        .section-title {
            font-size: clamp(28px, 4vw, 44px);
            font-weight: 700;
            letter-spacing: -0.035em;
            line-height: 1.15;
            color: var(--text-primary);
            margin-bottom: 16px;
        }

        .section-desc {
            font-size: 17px;
            color: var(--text-secondary);
            max-width: 520px;
            margin: 0 auto;
            line-height: 1.7;
            font-weight: 400;
        }

        /* ===== FEATURES ===== */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .feature-card {
            padding: 36px 32px;
            background: var(--white);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-lg);
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
        }

        .feature-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 24px;
            right: 24px;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--accent), transparent);
            opacity: 0;
            transition: opacity 0.4s ease;
            border-radius: 0 0 2px 2px;
        }

        .feature-card:hover {
            border-color: var(--border);
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .feature-card:hover::after { opacity: 1; }

        .feature-icon {
            width: 50px;
            height: 50px;
            background: var(--accent-light);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            color: var(--accent);
            margin-bottom: 22px;
            transition: all 0.3s ease;
        }

        .feature-card:hover .feature-icon {
            background: var(--accent);
            color: white;
            transform: scale(1.05);
        }

        .feature-card:nth-child(2) .feature-icon { background: #fef3c7; color: #d97706; }
        .feature-card:nth-child(2):hover .feature-icon { background: #d97706; color: white; }
        .feature-card:nth-child(3) .feature-icon { background: #d1fae5; color: #059669; }
        .feature-card:nth-child(3):hover .feature-icon { background: #059669; color: white; }
        .feature-card:nth-child(4) .feature-icon { background: #fce7f3; color: #db2777; }
        .feature-card:nth-child(4):hover .feature-icon { background: #db2777; color: white; }
        .feature-card:nth-child(5) .feature-icon { background: #e0e7ff; color: #4f46e5; }
        .feature-card:nth-child(5):hover .feature-icon { background: #4f46e5; color: white; }
        .feature-card:nth-child(6) .feature-icon { background: #ccfbf1; color: #0d9488; }
        .feature-card:nth-child(6):hover .feature-icon { background: #0d9488; color: white; }

        .feature-title {
            font-size: 17px;
            font-weight: 600;
            margin-bottom: 8px;
            letter-spacing: -0.02em;
            color: var(--text-primary);
        }

        .feature-desc {
            font-size: 14px;
            color: var(--text-muted);
            line-height: 1.7;
        }

        @media (max-width: 768px) {
            .features-grid { grid-template-columns: 1fr; }
        }

        /* ===== COURSES ===== */
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        .course-card {
            background: var(--white);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-lg);
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .course-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-xl);
            border-color: var(--border);
        }

        .course-card-img {
            position: relative;
            width: 100%;
            height: 200px;
            overflow: hidden;
            background: var(--bg-alt);
        }

        .course-card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .course-card:hover .course-card-img img {
            transform: scale(1.06);
        }

        .course-card-img-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: var(--text-muted);
        }

        .course-card-img-placeholder i { font-size: 28px; opacity: 0.4; }
        .course-card-img-placeholder span { font-size: 13px; font-weight: 500; }

        .course-card-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            padding: 4px 10px;
            background: rgba(255,255,255,0.9);
            backdrop-filter: blur(8px);
            border-radius: 8px;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-primary);
            letter-spacing: 0.02em;
        }

        .course-card-body { padding: 24px; }

        .course-card-category {
            font-size: 11px;
            font-weight: 600;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 8px;
        }

        .course-card-title {
            font-size: 17px;
            font-weight: 600;
            margin-bottom: 8px;
            letter-spacing: -0.02em;
            line-height: 1.4;
            color: var(--text-primary);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .course-card-desc {
            font-size: 13px;
            color: var(--text-muted);
            line-height: 1.65;
            margin-bottom: 20px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .course-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 16px;
            border-top: 1px solid var(--border-light);
        }

        .course-card-meta {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 400;
        }

        .course-card-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .course-card-meta i { font-size: 11px; }

        .course-card-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 500;
            color: var(--accent);
            text-decoration: none;
            padding: 7px 14px;
            border-radius: var(--radius-sm);
            background: var(--accent-light);
            transition: all 0.25s ease;
        }

        .course-card-btn:hover {
            background: var(--accent);
            color: white;
        }

        .course-card-btn i {
            font-size: 10px;
            transition: transform 0.2s ease;
        }

        .course-card-btn:hover i {
            transform: translateX(2px);
        }

        .courses-empty {
            grid-column: 1 / -1;
            text-align: center;
            padding: 80px 20px;
        }

        .courses-empty i {
            font-size: 40px;
            color: var(--border);
            margin-bottom: 16px;
            display: block;
        }

        .courses-empty p {
            color: var(--text-muted);
            font-size: 15px;
        }

        @media (max-width: 1024px) {
            .courses-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 640px) {
            .courses-grid { grid-template-columns: 1fr; }
        }

        /* ===== NEWSLETTER ===== */
        .newsletter-wrap {
            max-width: 680px;
            margin: 0 auto;
        }

        .newsletter-card {
            position: relative;
            padding: 52px 48px;
            background: var(--white);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-xl);
            text-align: center;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .newsletter-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--accent), #7c3aed, #a855f7);
        }

        .newsletter-illustration {
            width: 64px;
            height: 64px;
            background: var(--accent-light);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--accent);
            margin: 0 auto 24px;
        }

        .newsletter-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
            letter-spacing: -0.03em;
            color: var(--text-primary);
        }

        .newsletter-desc {
            font-size: 15px;
            color: var(--text-muted);
            margin-bottom: 28px;
            line-height: 1.6;
        }

        .newsletter-form {
            display: flex;
            gap: 10px;
            max-width: 440px;
            margin: 0 auto;
        }

        .newsletter-input {
            flex: 1;
            padding: 13px 18px;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            color: var(--text-primary);
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: all 0.25s ease;
        }

        .newsletter-input::placeholder { color: var(--text-muted); }

        .newsletter-input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
            background: var(--white);
        }

        .newsletter-submit {
            padding: 13px 24px;
            background: var(--accent);
            color: white;
            font-family: inherit;
            font-size: 14px;
            font-weight: 500;
            border: none;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all 0.25s ease;
            white-space: nowrap;
        }

        .newsletter-submit:hover {
            background: var(--accent-hover);
            transform: translateY(-1px);
            box-shadow: 0 4px 16px rgba(79, 70, 229, 0.3);
        }

        .newsletter-note {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 14px;
        }

        @media (max-width: 640px) {
            .newsletter-card { padding: 36px 24px; }
            .newsletter-form { flex-direction: column; }
            .section { padding: 80px 20px; }
        }

        /* ===== FOOTER ===== */
        .footer {
            border-top: 1px solid var(--border-light);
            padding: 72px 32px 36px;
            background: var(--white);
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 48px;
            margin-bottom: 52px;
        }

        .footer-brand-desc {
            font-size: 14px;
            color: var(--text-muted);
            line-height: 1.7;
            margin-top: 16px;
            max-width: 280px;
        }

        .footer-socials {
            display: flex;
            gap: 8px;
            margin-top: 22px;
        }

        .footer-social-link {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--radius-sm);
            background: var(--bg-alt);
            border: 1px solid var(--border-light);
            color: var(--text-muted);
            text-decoration: none;
            font-size: 14px;
            transition: all 0.25s ease;
        }

        .footer-social-link:hover {
            color: var(--white);
            background: var(--accent);
            border-color: var(--accent);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
        }

        .footer-heading {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--text-primary);
            margin-bottom: 20px;
        }

        .footer-links {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .footer-links a {
            text-decoration: none;
            color: var(--text-muted);
            font-size: 14px;
            transition: color 0.2s ease;
        }

        .footer-links a:hover { color: var(--text-primary); }

        .footer-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 32px;
            border-top: 1px solid var(--border-light);
        }

        .footer-copyright {
            font-size: 13px;
            color: var(--text-muted);
        }

        @media (max-width: 768px) {
            .footer-grid {
                grid-template-columns: 1fr 1fr;
                gap: 36px;
            }
            .footer-brand-col { grid-column: 1 / -1; }
            .footer-bottom { flex-direction: column; gap: 12px; text-align: center; }
        }

        @media (max-width: 480px) {
            .footer-grid { grid-template-columns: 1fr; }
            .footer { padding: 56px 20px 28px; }
        }

        /* ===== REVEAL ANIMATIONS ===== */
        .reveal {
            opacity: 0;
            transform: translateY(28px);
            transition: all 0.7s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .reveal-d1 { transition-delay: 0.08s; }
        .reveal-d2 { transition-delay: 0.16s; }
        .reveal-d3 { transition-delay: 0.24s; }
        .reveal-d4 { transition-delay: 0.32s; }
        .reveal-d5 { transition-delay: 0.40s; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <a class="nav-brand" href="index.php">
                <div class="nav-brand-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                Web-TeachHub
            </a>
            <ul class="nav-links">
                <li><a class="nav-link" href="index.php">Home</a></li>
                <li><a class="nav-link" href="courses.php">Courses</a></li>
                <?php if(isLoggedIn()): ?>
                    <li><a class="nav-link" href="../Backend/includes/dashboard.php">Dashboard</a></li>
                    <li><a class="nav-btn nav-btn-ghost" href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a class="nav-btn nav-btn-ghost" href="login.php">Log In</a></li>
                    <li><a class="nav-btn nav-btn-primary" href="register.php">Sign Up</a></li>
                <?php endif; ?>
            </ul>
            <button class="mobile-toggle" id="mobileToggle" aria-label="Toggle menu">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        <div class="mobile-menu" id="mobileMenu">
            <a href="index.php">Home</a>
            <a href="courses.php">Courses</a>
            <?php if(isLoggedIn()): ?>
                <a href="../Backend/includes/dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Log In</a>
                <a href="register.php">Sign Up</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Hero -->
    <section class="hero">
        <div class="hero-decoration hero-circle-1"></div>
        <div class="hero-decoration hero-circle-2"></div>
        <div class="hero-decoration hero-dots"></div>
        <div class="hero-content">
            <div class="hero-badge">
                <span class="hero-badge-dot"></span>
                Platform v2.0 — Now with flipbook viewer
            </div>
            <h1 class="hero-title">Web-Teach Something<br><span>New Every Day</span></h1>
            <p class="hero-subtitle">
                Join thousands of students Web-Teaching from the best instructors worldwide. Video lessons, PDF resources, and verified certificates.
            </p>
            <div class="hero-actions">
                <a href="courses.php" class="btn-primary">
                    Browse Courses
                    <i class="fas fa-arrow-right" style="font-size:12px"></i>
                </a>
                <a href="#features" class="btn-secondary">
                    <i class="fas fa-play" style="font-size:10px"></i>
                    How it works
                </a>
            </div>
            <div class="hero-stats">
                <div class="hero-stat">
                    <div class="hero-stat-value">10K+</div>
                    <div class="hero-stat-label">Students</div>
                </div>
                <div class="hero-stat-divider"></div>
                <div class="hero-stat">
                    <div class="hero-stat-value">200+</div>
                    <div class="hero-stat-label">Courses</div>
                </div>
                <div class="hero-stat-divider"></div>
                <div class="hero-stat">
                    <div class="hero-stat-value">50+</div>
                    <div class="hero-stat-label">Instructors</div>
                </div>
                <div class="hero-stat-divider"></div>
                <div class="hero-stat">
                    <div class="hero-stat-value">4.9</div>
                    <div class="hero-stat-label">Avg Rating</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Logos Marquee -->
    <div class="logos-section">
        <div class="logos-label">Topics you can explore</div>
        <div class="logos-track">
            <span class="logo-item"><i class="fab fa-python"></i> Python</span>
            <span class="logo-item"><i class="fab fa-js-square"></i> JavaScript</span>
            <span class="logo-item"><i class="fab fa-react"></i> React</span>
            <span class="logo-item"><i class="fab fa-php"></i> PHP</span>
            <span class="logo-item"><i class="fas fa-database"></i> SQL</span>
            <span class="logo-item"><i class="fab fa-figma"></i> Figma</span>
            <span class="logo-item"><i class="fab fa-aws"></i> AWS</span>
            <span class="logo-item"><i class="fab fa-docker"></i> Docker</span>
            <span class="logo-item"><i class="fas fa-brain"></i> Machine Web-Teaching</span>
            <span class="logo-item"><i class="fas fa-palette"></i> UI/UX Design</span>
            <span class="logo-item"><i class="fab fa-python"></i> Python</span>
            <span class="logo-item"><i class="fab fa-js-square"></i> JavaScript</span>
            <span class="logo-item"><i class="fab fa-react"></i> React</span>
            <span class="logo-item"><i class="fab fa-php"></i> PHP</span>
            <span class="logo-item"><i class="fas fa-database"></i> SQL</span>
            <span class="logo-item"><i class="fab fa-figma"></i> Figma</span>
            <span class="logo-item"><i class="fab fa-aws"></i> AWS</span>
            <span class="logo-item"><i class="fab fa-docker"></i> Docker</span>
            <span class="logo-item"><i class="fas fa-brain"></i> Machine Web-Teaching</span>
            <span class="logo-item"><i class="fas fa-palette"></i> UI/UX Design</span>
        </div>
    </div>

    <!-- Features -->
    <section class="section" id="features">
        <div class="section-container">
            <div class="section-header reveal">
                <div class="section-label">Why Web-TeachHub</div>
                <h2 class="section-title">Everything you need<br>to succeed</h2>
                <p class="section-desc">A thoughtfully designed platform combining technology and expert instruction for an exceptional Web-Teaching experience.</p>
            </div>
            <div class="features-grid">
                <div class="feature-card reveal reveal-d1">
                    <div class="feature-icon"><i class="fas fa-video"></i></div>
                    <h3 class="feature-title">HD Video Lessons</h3>
                    <p class="feature-desc">High-quality video content with playback controls, speed adjustment, and bookmarking for flexible Web-Teaching.</p>
                </div>
                <div class="feature-card reveal reveal-d2">
                    <div class="feature-icon"><i class="fas fa-book-open"></i></div>
                    <h3 class="feature-title">Interactive Flipbooks</h3>
                    <p class="feature-desc">Beautiful PDF flipbook viewer that makes reading course materials feel natural and engaging.</p>
                </div>
                <div class="feature-card reveal reveal-d3">
                    <div class="feature-icon"><i class="fas fa-certificate"></i></div>
                    <h3 class="feature-title">Verified Certificates</h3>
                    <p class="feature-desc">Earn certificates upon completion to showcase your skills and boost your professional profile.</p>
                </div>
                <div class="feature-card reveal reveal-d1">
                    <div class="feature-icon"><i class="fas fa-users"></i></div>
                    <h3 class="feature-title">Community Access</h3>
                    <p class="feature-desc">Discussion forums to connect with peers and get help from instructors and fellow students.</p>
                </div>
                <div class="feature-card reveal reveal-d2">
                    <div class="feature-icon"><i class="fas fa-mobile-alt"></i></div>
                    <h3 class="feature-title">Web-Teach Anywhere</h3>
                    <p class="feature-desc">Fully responsive design lets you Web-Teach on phone, tablet, or desktop — anytime, anywhere.</p>
                </div>
                <div class="feature-card reveal reveal-d3">
                    <div class="feature-icon"><i class="fas fa-infinity"></i></div>
                    <h3 class="feature-title">Lifetime Access</h3>
                    <p class="feature-desc">Once enrolled, enjoy lifetime access to all course materials including future updates.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Courses -->
    <section class="section section-alt">
        <div class="section-container">
            <div class="section-header reveal">
                <div class="section-label">Featured Courses</div>
                <h2 class="section-title">Start Web-Teaching today</h2>
                <p class="section-desc">Hand-picked courses from top instructors to help you build in-demand skills.</p>
            </div>
            <div class="courses-grid">
                <?php
                $categories = ['Development', 'Design', 'Marketing', 'Data Science', 'Business', 'Photography'];
                foreach(array_slice($courses, 0, 6) as $index => $course):
                ?>
                <div class="course-card reveal reveal-d<?php echo ($index % 3) + 1; ?>">
                    <div class="course-card-img">
                        <?php if($course['image']): ?>
                            <img src="assets/uploads/<?= $course['image'] ?>" alt="<?= htmlspecialchars($course['title']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="course-card-img-placeholder">
                                <i class="fas fa-image"></i>
                                <span>Course Image</span>
                            </div>
                        <?php endif; ?>
                        <span class="course-card-badge"><?= $categories[$index % count($categories)] ?? 'Course' ?></span>
                    </div>
                    <div class="course-card-body">
                        <div class="course-card-category">Featured</div>
                        <h3 class="course-card-title"><?= htmlspecialchars($course['title']) ?></h3>
                        <p class="course-card-desc"><?= htmlspecialchars($course['description']) ?></p>
                        <div class="course-card-footer">
                            <div class="course-card-meta">
                                <span><i class="fas fa-clock"></i> 12h</span>
                                <span><i class="fas fa-signal"></i> Beginner</span>
                            </div>
                            <a href="course-details.php?id=<?= $course['id'] ?>" class="course-card-btn">
                                View <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if(count($courses) === 0): ?>
                    <div class="courses-empty">
                        <i class="fas fa-book-open"></i>
                        <p>No courses available yet. Check back soon!</p>
                    </div>
                <?php endif; ?>
            </div>
            <?php if(count($courses) > 6): ?>
            <div style="text-align:center;margin-top:52px" class="reveal">
                <a href="courses.php" class="btn-secondary">
                    View All Courses
                    <i class="fas fa-arrow-right" style="font-size:12px"></i>
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Newsletter -->
    <section class="section">
        <div class="section-container">
            <div class="newsletter-wrap reveal">
                <div class="newsletter-card">
                    <div class="newsletter-illustration">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <h3 class="newsletter-title">Stay in the loop</h3>
                    <p class="newsletter-desc">Get notified about new courses, exclusive offers, and Web-Teaching tips. No spam, ever.</p>
                    <form action="subscribe.php" method="POST" class="newsletter-form">
                        <input type="email" name="email" class="newsletter-input" placeholder="Enter your email" required>
                        <button type="submit" class="newsletter-submit">Subscribe</button>
                    </form>
                    <p class="newsletter-note">Unsubscribe at any time. We respect your privacy.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-grid">
                <div class="footer-brand-col">
                    <a class="nav-brand" href="index.php">
                        <div class="nav-brand-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        Web-TeachHub
                    </a>
                    <p class="footer-brand-desc">Empowering Web-Teachers worldwide with quality education, interactive tools, and a supportive community.</p>
                    <div class="footer-socials">
                        <a href="#" class="footer-social-link" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="footer-social-link" aria-label="Twitter"><i class="fab fa-x-twitter"></i></a>
                        <a href="#" class="footer-social-link" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#" class="footer-social-link" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                <div>
                    <h4 class="footer-heading">Platform</h4>
                    <ul class="footer-links">
                        <li><a href="courses.php">Browse Courses</a></li>
                        <li><a href="#">Pricing</a></li>
                        <li><a href="#">For Teams</a></li>
                        <li><a href="#">Become Instructor</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="footer-heading">Company</h4>
                    <ul class="footer-links">
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="#">Careers</a></li>
                        <li><a href="#">Blog</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="footer-heading">Support</h4>
                    <ul class="footer-links">
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Terms of Service</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Accessibility</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <span class="footer-copyright">&copy; <?php echo date('Y'); ?> Web-TeachHub. All rights reserved.</span>
                <span class="footer-copyright">Built with <i class="fas fa-heart" style="color:var(--accent);font-size:11px"></i> for Web-Teachers</span>
            </div>
        </div>
    </footer>

    <script>
        // Navbar scroll
        const navbar = document.getElementById('navbar');
        window.addEventListener('scroll', () => {
            navbar.classList.toggle('scrolled', window.scrollY > 50);
        });

        // Mobile menu
        const mobileToggle = document.getElementById('mobileToggle');
        const mobileMenu = document.getElementById('mobileMenu');
        let menuOpen = false;

        mobileToggle.addEventListener('click', () => {
            menuOpen = !menuOpen;
            mobileMenu.classList.toggle('active', menuOpen);
            mobileToggle.innerHTML = menuOpen
                ? '<i class="fas fa-times"></i>'
                : '<i class="fas fa-bars"></i>';
        });

        mobileMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                menuOpen = false;
                mobileMenu.classList.remove('active');
                mobileToggle.innerHTML = '<i class="fas fa-bars"></i>';
            });
        });

        // Scroll reveal
        const revealEls = document.querySelectorAll('.reveal');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

        revealEls.forEach(el => observer.observe(el));

        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    </script>
</body>
</html>