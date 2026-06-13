<?php
/**
 * index.php - Dual-Mode Desktop Website & Mobile App Viewport
 * Anti-Gravity Taxi Booking System
 */
session_start();
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}
require_once 'setup.php';

// Check if there is an active session user to load database booking history
$userBookings = [];
$latestBooking = null;
$sessionUser = null;

if (isset($_SESSION['user_email'])) {
    $email = $_SESSION['user_email'];
    try {
        $uStmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
        $uStmt->execute(['email' => $email]);
        $sessionUser = $uStmt->fetch();
        
        if ($sessionUser) {
            $userId = $sessionUser['id'];
            $bStmt = $pdo->prepare("SELECT * FROM bookings WHERE user_id = :uid ORDER BY booking_date DESC");
            $bStmt->execute(['uid' => $userId]);
            $userBookings = $bStmt->fetchAll();
            if (!empty($userBookings)) {
                $latestBooking = $userBookings[0];
            }
        }
    } catch (PDOException $e) {
        // Fallback if schema doesn't match or table is locked
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>AntiGravity Taxi | Chennai's Premium Hover Service</title>

    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-site: #ffffff;
            --bg-card: #ffffff;
            --accent: #1e1b4b;
            --accent-light: #312e81;
            --primary: #6366f1;
            --primary-dark: #2563eb;
            --primary-light: #eef2ff;
            --success: #10b981;
            --success-light: #ecfdf5;
            --warning: #f59e0b;
            --warning-light: #fffbeb;
            --danger: #f43f5e;
            --danger-light: #fff1f2;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --shadow: 0 4px 20px rgba(0,0,0,0.03);
            --shadow-lg: 0 10px 30px rgba(0,0,0,0.06);
            --radius: 12px;
            --radius-lg: 20px;
            --transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        html { scroll-behavior: smooth; scroll-padding-top: 80px; }
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-site);
            color: var(--text-main);
            overflow-x: hidden;
            transition: background-color var(--transition);
        }

        h1, h2, h3, h4, h5, h6, .brand-logo {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
        }

        /* ===== BUTTONS ===== */
        .btn-theme {
            background: linear-gradient(135deg, #6366f1, #2563eb);
            color: #fff;
            font-weight: 600;
            border-radius: var(--radius);
            padding: 13px 28px;
            border: none;
            transition: all 0.4s ease;
            box-shadow: 0 4px 20px rgba(99,102,241,0.4);
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-theme::before {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.6s;
        }
        .btn-theme:hover::before { left: 100%; }
        .btn-theme:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(99,102,241,0.55);
            color: #fff;
        }

        /* ===== VIEW MODE ===== */
        .desktop-layout { display: block; }
        .mobile-app-layout { display: none; }
        body.mode-app-view .desktop-layout { display: none !important; }
        body.mode-app-view .mobile-app-layout { display: flex !important; }

        @media (max-width: 991px) {
            .desktop-layout { display: none !important; }
            .mobile-app-layout { display: flex !important; }
        }

        /* ===== DESKTOP NAVBAR ===== */
        .desktop-nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(15,23,42,0.1);
            padding: 16px 0;
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .brand-logo {
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--accent);
            text-decoration: none;
        }
        .brand-logo i {
            background: linear-gradient(135deg, #6366f1, #2563eb);
            color: #fff;
            width: 38px; height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 1.1rem;
            box-shadow: 0 4px 15px rgba(99,102,241,0.45);
        }

        .nav-link-hero {
            color: rgba(15, 23, 42, 0.7);
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s;
            position: relative;
        }
        .nav-link-hero::after {
            content: '';
            position: absolute;
            bottom: -3px; left: 0;
            width: 0; height: 2px;
            background: #6366f1;
            transition: width 0.3s;
        }
        .nav-link-hero:hover { color: #0f172a; }
        .nav-link-hero:hover::after { width: 100%; }

        /* ===== MODE SWITCHER ===== */
        .mode-switcher-pill {
            background: rgba(255,255,255,0.1);
            padding: 4px;
            border-radius: 100px;
            display: flex;
            gap: 4px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .mode-switcher-btn {
            border: none;
            background: transparent;
            padding: 6px 14px;
            border-radius: 100px;
            font-size: 0.82rem;
            font-weight: 600;
            color: rgba(255,255,255,0.6);
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .mode-switcher-btn.active {
            background: linear-gradient(135deg, #6366f1, #2563eb);
            color: #fff;
            box-shadow: 0 2px 10px rgba(99,102,241,0.4);
        }

        /* ===== HERO SECTION ===== */
        .hero-section {
            padding-top: 100px;
            padding-bottom: 0;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        /* Animated bg glow blobs */
        .hero-blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            pointer-events: none;
        }
        .hero-blob-1 {
            top: -100px; left: -100px;
            width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(99,102,241,0.25), transparent 70%);
            animation: blobFloat 9s ease-in-out infinite;
        }
        .hero-blob-2 {
            bottom: -80px; right: -80px;
            width: 450px; height: 450px;
            background: radial-gradient(circle, rgba(37,99,235,0.2), transparent 70%);
            animation: blobFloat 12s ease-in-out infinite ;
        }
        .hero-blob-3 {
            top: 40%; left: 40%;
            width: 300px; height: 300px;
            background: radial-gradient(circle, rgba(167,139,250,0.1), transparent 70%);
            animation: blobFloat 7s ease-in-out infinite 2s;
        }
        @keyframes blobFloat {
            0%, 100% { transform: translate(0,0) scale(1); }
            33% { transform: translate(40px,-30px) scale(1.06); }
            66% { transform: translate(-25px,20px) scale(0.94); }
        }

        /* Floating particles */
        .hero-particles { position: absolute; inset: 0; pointer-events: none; overflow: hidden; }
        .particle {
            position: absolute;
            border-radius: 50%;
            opacity: 0;
            animation: particleFloat linear infinite;
        }
        @keyframes particleFloat {
            0%   { transform: translateY(110vh) rotate(0deg); opacity: 0; }
            10%  { opacity: 0.5; }
            90%  { opacity: 0.5; }
            100% { transform: translateY(-50px) rotate(720deg); opacity: 0; }
        }

        /* Grid overlay */
        .hero-grid {
            position: absolute; inset: 0;
            background-image:
                linear-gradient(rgba(99,102,241,0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(99,102,241,0.04) 1px, transparent 1px);
            background-size: 60px 60px;
            pointer-events: none;
        }

        .hero-content { position: relative; z-index: 2; }

        .hero-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(99,102,241,0.15);
            border: 1px solid rgba(99,102,241,0.35);
            color: #a78bfa;
            padding: 7px 18px;
            border-radius: 100px;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 24px;
        }
        .hero-tag-dot {
            width: 7px; height: 7px;
            background: #a78bfa;
            border-radius: 50%;
            animation: dotPulse 2s ease-in-out infinite;
        }
        @keyframes dotPulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50%       { transform: scale(1.4); opacity: 0.6; }
        }

        .hero-title {
            font-size: 3.6rem;
            line-height: 1.08;
            color: var(--accent);
            margin-bottom: 22px;
        }
        .hero-title .gradient-text {
            background: linear-gradient(135deg, #a78bfa 0%, #60a5fa 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-desc {
            font-size: 1.1rem;
            color: var(--text-muted);
            margin-bottom: 36px;
            line-height: 1.75;
            max-width: 520px;
        }

        .hero-cta-group {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }

        .btn-outline-hero {
            background: transparent;
            color: var(--accent);
            border: 1px solid rgba(15,23,42,0.2);
            border-radius: var(--radius);
            padding: 13px 24px;
            font-weight: 600;
            font-size: 0.95rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        .btn-outline-hero:hover {
            background: rgba(99,102,241,0.05);
            border-color: rgba(99,102,241,0.4);
            color: var(--accent);
            transform: translateY(-2px);
        }

        .hero-stats {
            display: flex;
            gap: 16px;
            margin-top: 50px;
            flex-wrap: wrap;
        }

        .hero-stat-item {
            background: #ffffff;
            border: 1px solid var(--border);
            padding: 18px 22px;
            border-radius: var(--radius);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        .hero-stat-item:hover {
            background: #f8fafc;
            transform: translateY(-3px);
            border-color: rgba(99,102,241,0.3);
        }
        .hero-stat-value {
            font-size: 1.7rem;
            font-weight: 900;
            background: linear-gradient(135deg, #a78bfa, #60a5fa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-family: 'Outfit', sans-serif;
            line-height: 1.1;
        }
        .hero-stat-label {
            font-size: 0.72rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-top: 3px;
        }

        /* ===== HERO VISUAL / FLOATING TAXI ===== */
        .hero-visual {
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 0;
        }

        .taxi-orbit-ring {
            width: 360px; height: 360px;
            border-radius: 50%;
            border: 1px solid rgba(99,102,241,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            animation: ringGlow 4s ease-in-out infinite;
        }
        @keyframes ringGlow {
            0%, 100% { box-shadow: 0 0 0 0 rgba(99,102,241,0.1), 0 0 60px rgba(99,102,241,0.05); }
            50%       { box-shadow: 0 0 0 25px rgba(99,102,241,0.0), 0 0 80px rgba(99,102,241,0.12); }
        }
        .taxi-orbit-ring::before {
            content: '';
            position: absolute; inset: 25px;
            border-radius: 50%;
            border: 1px dashed rgba(99,102,241,0.25);
            animation: spin 25s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        .taxi-center {
            font-size: 7rem;
            animation: taxiFloat 3.5s ease-in-out infinite;
            filter: drop-shadow(0 0 40px rgba(99,102,241,0.6)) drop-shadow(0 20px 30px rgba(0,0,0,0.4));
            position: relative;
            z-index: 2;
        }
        @keyframes taxiFloat {
            0%, 100% { transform: translateY(0) rotate(-4deg) scale(1); }
            50%       { transform: translateY(-22px) rotate(4deg) scale(1.03); }
        }

        /* Orbiting dots */
        .orbit-dot {
            position: absolute;
            width: 12px; height: 12px;
            border-radius: 50%;
        }
        .orbit-dot-1 {
            background: linear-gradient(135deg, #a78bfa, #6366f1);
            box-shadow: 0 0 12px rgba(167,139,250,0.6);
            animation: orbit1 5s linear infinite;
        }
        .orbit-dot-2 {
            background: linear-gradient(135deg, #34d399, #10b981);
            box-shadow: 0 0 12px rgba(52,211,153,0.5);
            animation: orbit2 7s linear infinite;
        }
        .orbit-dot-3 {
            background: linear-gradient(135deg, #60a5fa, #2563eb);
            box-shadow: 0 0 12px rgba(96,165,250,0.5);
            width: 8px; height: 8px;
            animation: orbit3 4s linear infinite;
        }
        @keyframes orbit1 {
            0%   { transform: rotate(0deg) translateX(178px) rotate(0deg); }
            100% { transform: rotate(360deg) translateX(178px) rotate(-360deg); }
        }
        @keyframes orbit2 {
            0%   { transform: rotate(120deg) translateX(170px) rotate(-120deg); }
            100% { transform: rotate(480deg) translateX(170px) rotate(-480deg); }
        }
        @keyframes orbit3 {
            0%   { transform: rotate(240deg) translateX(160px) rotate(-240deg); }
            100% { transform: rotate(600deg) translateX(160px) rotate(-600deg); }
        }

        /* Info chips floating around */
        .hero-chip {
            position: absolute;
            background: #ffffff;
            backdrop-filter: blur(10px);
            border: 1px solid var(--border);
            border-radius: 50px;
            padding: 8px 14px;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--accent);
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .hero-chip-1 { top: 30px; left: -30px; animation: chipFloat1 4s ease-in-out infinite; }
        .hero-chip-2 { bottom: 60px; right: -20px; animation: chipFloat2 5s ease-in-out infinite; }
        .hero-chip-3 { top: 50%; right: -40px; animation: chipFloat1 6s ease-in-out infinite 1s; }
        @keyframes chipFloat1 {
            0%, 100% { transform: translateY(0); }
            50%       { transform: translateY(-8px); }
        }
        @keyframes chipFloat2 {
            0%, 100% { transform: translateY(0); }
            50%       { transform: translateY(8px); }
        }

        /* ===== BOOKING CARD ===== */
        .booking-card {
            background: rgba(255,255,255,0.97);
            border: 1px solid rgba(99,102,241,0.12);
            border-radius: var(--radius-lg);
            padding: 36px;
            box-shadow: 0 25px 70px rgba(0,0,0,0.35), 0 0 0 1px rgba(99,102,241,0.08);
            position: relative;
            z-index: 2;
        }
        .booking-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: linear-gradient(90deg, #6366f1, #2563eb, #a78bfa, #6366f1);
            background-size: 200% 100%;
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
            animation: gradientShift 4s linear infinite;
        }
        @keyframes gradientShift {
            0%   { background-position: 0% 50%; }
            100% { background-position: 200% 50%; }
        }

        .booking-card h3 { font-size: 1.5rem; margin-bottom: 6px; color: var(--accent); }
        .booking-card > p { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 24px; }

        .form-label-custom {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            letter-spacing: 0.6px;
            margin-bottom: 6px;
            display: block;
        }
        .input-group-custom { position: relative; }
        .input-icon-custom {
            position: absolute; left: 14px; top: 50%;
            transform: translateY(-50%);
            color: #6366f1; font-size: 0.95rem;
            pointer-events: none; z-index: 10;
        }
        .form-control-custom {
            width: 100%;
            background-color: #f8fafc;
            border: 1.5px solid var(--border);
            border-radius: var(--radius);
            padding: 13px 14px 13px 42px;
            font-size: 0.93rem;
            transition: var(--transition);
            font-family: 'Inter', sans-serif;
        }
        .form-control-custom:focus {
            outline: none;
            border-color: #6366f1;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(99,102,241,0.1);
        }
        select.form-control-custom {
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%236366f1' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 14px center;
            background-size: 12px;
            padding-right: 38px;
        }
        .invalid-feedback-custom { color: var(--danger); font-size: 0.75rem; margin-top: 5px; display: none; }
        .is-invalid + .invalid-feedback-custom { display: block; }
        .form-control-custom.is-invalid { border-color: var(--danger); background-color: #fff1f2; }

        /* ===== WAVE DIVIDER ===== */
        .wave-divider { line-height: 0; }
        .wave-divider svg { display: block; }

        /* ===== SERVICES SECTION ===== */
        .services-section {
            padding: 100px 0;
            background: #fff;
            position: relative;
        }

        .section-tag {
            background: linear-gradient(135deg, rgba(99,102,241,0.1), rgba(37,99,235,0.08));
            color: #6366f1;
            padding: 6px 18px;
            border-radius: 100px;
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            display: inline-block;
            margin-bottom: 12px;
            border: 1px solid rgba(99,102,241,0.2);
        }
        .section-title { font-size: 2.4rem; color: var(--accent); margin-bottom: 14px; }
        .section-desc { color: var(--text-muted); max-width: 580px; margin: 0 auto 56px; line-height: 1.75; }

        .service-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 36px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            position: relative;
            overflow: hidden;
        }
        .service-card::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: linear-gradient(90deg, #6366f1, #2563eb);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.4s ease;
        }
        .service-card:hover::after { transform: scaleX(1); }
        .service-card:hover {
            transform: translateY(-10px);
            border-color: rgba(99,102,241,0.25);
            box-shadow: 0 24px 50px rgba(99,102,241,0.12);
        }
        .service-icon {
            width: 58px; height: 58px;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 24px;
            transition: all 0.4s ease;
        }
        .service-card:hover .service-icon { transform: scale(1.1) rotate(6deg); }
        .service-card h4 { font-size: 1.2rem; margin-bottom: 12px; color: var(--accent); }
        .service-card p { color: var(--text-muted); font-size: 0.9rem; line-height: 1.65; margin: 0; }

        /* Price badge on cards */
        .service-price {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 18px;
            font-size: 0.8rem;
            font-weight: 700;
            color: #6366f1;
        }

        /* ===== STATS BANNER ===== */
        .stats-section {
            padding: 80px 0;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }
        .stats-section::before {
            display: none;
        }
        .stat-counter-item { text-align: center; position: relative; z-index: 2; }
        .stat-counter-value {
            font-size: 3.2rem;
            font-weight: 900;
            color: var(--accent);
            font-family: 'Outfit', sans-serif;
            line-height: 1;
            margin-bottom: 8px;
        }
        .stat-counter-label { font-size: 0.88rem; color: var(--text-muted); font-weight: 500; }
        .stat-divider {
            width: 1px; height: 60px;
            background: var(--border);
            margin: auto;
        }

        /* ===== HOW IT WORKS ===== */
        .steps-section {
            padding: 100px 0;
            background: #ffffff;
            position: relative;
            overflow: hidden;
        }
        .steps-section .section-tag { background: rgba(99,102,241,0.1); color: var(--primary); border-color: rgba(99,102,241,0.2); }
        .steps-section .section-title { color: var(--accent); }
        .steps-section .section-desc { color: var(--text-muted); }

        .step-card-desktop {
            background: #ffffff;
            border: 1px solid var(--border);
            padding: 36px;
            border-radius: var(--radius-lg);
            position: relative;
            height: 100%;
            backdrop-filter: blur(10px);
            transition: all 0.4s ease;
            overflow: hidden;
        }
        .step-card-desktop:hover {
            background: rgba(99,102,241,0.1);
            border-color: rgba(99,102,241,0.35);
            transform: translateY(-8px);
            box-shadow: 0 24px 50px rgba(0,0,0,0.35);
        }
        .step-num-desktop {
            font-size: 4.5rem;
            font-weight: 900;
            background: linear-gradient(135deg, rgba(99,102,241,0.35), rgba(37,99,235,0.2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-family: 'Outfit', sans-serif;
            position: absolute;
            top: 12px; right: 20px;
            line-height: 1;
        }
        .step-icon-badge {
            width: 48px; height: 48px;
            background: linear-gradient(135deg, #6366f1, #2563eb);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; color: #fff;
            margin-bottom: 20px;
            box-shadow: 0 6px 20px rgba(99,102,241,0.45);
            position: relative; z-index: 2;
        }
        .step-card-desktop h4 { font-size: 1.15rem; margin-top: 8px; margin-bottom: 12px; color: var(--accent); position: relative; z-index: 2; }
        .step-card-desktop p { color: var(--text-muted); font-size: 0.88rem; line-height: 1.65; margin: 0; position: relative; z-index: 2; }

        /* ===== TESTIMONIALS ===== */
        .testimonials-section {
            padding: 100px 0;
            background: #f8fafc;
            position: relative;
        }
        .testimonials-section::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, #6366f1, transparent);
        }

        .testimonial-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 32px;
            height: 100%;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }
        .testimonial-card::before {
            content: '"';
            position: absolute;
            top: 16px; right: 20px;
            font-size: 6rem;
            color: rgba(99,102,241,0.08);
            font-family: Georgia, serif;
            line-height: 1;
        }
        .testimonial-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 45px rgba(99,102,241,0.1);
            border-color: rgba(99,102,241,0.2);
        }
        .testimonial-stars { margin-bottom: 14px; }
        .testimonial-stars i { color: #f59e0b; font-size: 0.88rem; }
        .testimonial-text {
            color: var(--text-muted);
            font-size: 0.93rem;
            line-height: 1.75;
            margin-bottom: 22px;
            font-style: italic;
        }
        .testimonial-author { display: flex; align-items: center; gap: 12px; }
        .testimonial-avatar {
            width: 46px; height: 46px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; font-weight: 800; color: #fff;
        }
        .testimonial-name { font-weight: 700; font-size: 0.9rem; color: var(--accent); }
        .testimonial-role { font-size: 0.72rem; color: var(--text-muted); }

        /* ===== SCROLL REVEAL ===== */
        .reveal { opacity: 0; transform: translateY(35px); transition: opacity 0.75s ease, transform 0.75s ease; }
        .reveal.revealed { opacity: 1; transform: translateY(0); }
        .reveal-delay-1 { transition-delay: 0.1s; }
        .reveal-delay-2 { transition-delay: 0.2s; }
        .reveal-delay-3 { transition-delay: 0.3s; }
        .reveal-left  { opacity: 0; transform: translateX(-35px); transition: opacity 0.75s ease, transform 0.75s ease; }
        .reveal-right { opacity: 0; transform: translateX(35px);  transition: opacity 0.75s ease, transform 0.75s ease; }
        .reveal-left.revealed, .reveal-right.revealed { opacity: 1; transform: translateX(0); }

        /* ===== FOOTER ===== */
        .desktop-footer {
            background: #f8fafc;
            color: var(--text-muted);
            padding: 70px 0 28px;
            position: relative;
            overflow: hidden;
            border-top: 1px solid var(--border);
        }
        .desktop-footer::before {
            display: none;
        }
        .desktop-footer h5 { color: var(--accent); font-size: 0.98rem; margin-bottom: 18px; }
        .desktop-footer a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.88rem;
            display: inline-block;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }
        .desktop-footer a:hover { color: #6366f1; transform: translateX(4px); }
        .desktop-footer .brand-logo { color: var(--accent); margin-bottom: 16px; }
        .desktop-footer .brand-logo i { background: linear-gradient(135deg, #6366f1, #2563eb); color: #fff; }

        .footer-social { display: flex; gap: 10px; margin-top: 22px; }
        .footer-social a {
            width: 38px; height: 38px;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.3s ease;
            margin-bottom: 0;
            font-size: 0.92rem;
        }
        .footer-social a:hover {
            background: linear-gradient(135deg, #6366f1, #2563eb);
            border-color: transparent;
            color: #fff !important;
            transform: translateY(-4px);
        }

        /* Footer newsletter */
        .footer-newsletter {
            display: flex; gap: 8px; margin-top: 14px;
        }
        .footer-newsletter input {
            flex: 1;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 8px;
            padding: 10px 14px;
            color: #fff;
            font-size: 0.85rem;
            outline: none;
        }
        .footer-newsletter input::placeholder { color: rgba(255,255,255,0.4); }
        .footer-newsletter button {
            background: linear-gradient(135deg, #6366f1, #2563eb);
            border: none;
            border-radius: 8px;
            padding: 10px 16px;
            color: #fff;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            white-space: nowrap;
        }
        .footer-newsletter button:hover { opacity: 0.9; transform: translateY(-1px); }

        /* ===== ACTIVE BOOKING BANNER ===== */
        .active-booking-banner {
            background: linear-gradient(135deg, rgba(16,185,129,0.08), rgba(16,185,129,0.04));
            border: 1px solid rgba(16,185,129,0.2);
            border-radius: var(--radius);
            padding: 16px;
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 24px;
        }
        .abb-info { display: flex; align-items: center; gap: 12px; }
        .abb-icon {
            width: 38px; height: 38px;
            background: linear-gradient(135deg, #10b981, #059669);
            color: #fff; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; font-size: 1.1rem;
        }
        .abb-text h6 { margin: 0; font-size: 0.9rem; color: var(--accent); }
        .abb-text p { margin: 0; font-size: 0.78rem; color: var(--text-muted); }

        /* ============================== */
        /* ===== MOBILE APP STYLES ===== */
        /* ============================== */
        @media (min-width: 992px) {
            body.mode-app-view {
                background: #f8fafc;
                display: flex; align-items: center; justify-content: center;
                min-height: 100vh; padding: 40px 0;
            }
            body.mode-app-view .mobile-app-layout {
                display: flex !important;
                width: 385px; height: 812px;
                background-color: var(--bg-site);
                border: 12px solid #1e293b;
                border-radius: 44px;
                box-shadow: 0 30px 80px rgba(0,0,0,0.9), 0 0 0 1px rgba(99,102,241,0.2);
                position: relative; overflow: hidden;
                flex-direction: column; z-index: 100;
            }
            body.mode-app-view .mobile-app-layout::before {
                content: '';
                position: absolute; top: 0; left: 50%;
                transform: translateX(-50%);
                width: 130px; height: 24px;
                background: #1e293b;
                border-bottom-left-radius: 14px;
                border-bottom-right-radius: 14px;
                z-index: 1000;
            }
            .back-to-desktop-floating {
                position: fixed; bottom: 30px; left: 30px;
                z-index: 9999; display: block;
            }
        }
        @media (max-width: 991px) { 
            .back-to-desktop-floating { display: none !important; } 
            body.mode-app-view {
                background-color: var(--bg-site);
                overflow: hidden;
            }
            .mobile-app-layout {
                display: flex !important;
                width: 100vw;
                height: 100vh;
                height: 100dvh;
                border: none;
                border-radius: 0;
            }
        }

        .mobile-app-layout {
            display: none; flex-direction: column;
            height: 100vh; background: var(--bg-site);
        }

        .app-topbar {
            background: #ffffff;
            border-bottom: 1px solid var(--border);
            padding: 14px 20px;
            display: flex; justify-content: space-between; align-items: center;
            height: 60px; flex-shrink: 0; z-index: 500;
        }
        .app-topbar .brand-logo { font-size: 1.05rem; color: var(--accent); }
        .app-topbar .brand-logo i { width: 30px; height: 30px; font-size: 0.85rem; border-radius: 8px; }
        .app-topbar-right { display: flex; gap: 8px; }
        .app-topbar-btn {
            width: 34px; height: 34px;
            background: #f8fafc;
            color: var(--text-muted); border-radius: 50%; border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            font-size: 0.95rem; transition: var(--transition);
        }
        .app-topbar-btn:hover { background: #e2e8f0; }

        .app-screens-viewport { flex: 1; overflow-y: auto; padding-bottom: 80px; -webkit-overflow-scrolling: touch; }
        .app-screen { display: none; padding: 20px; animation: appScreenFade 0.25s ease-out; }
        .app-screen.active { display: block; }
        @keyframes appScreenFade { from { opacity:0; transform: translateY(8px); } to { opacity:1; transform: translateY(0); } }

        .app-greet-block { margin-bottom: 18px; }
        .app-greet-sub { font-size: 0.8rem; color: var(--text-muted); font-weight: 500; }
        .app-greet-main { font-size: 1.35rem; font-weight: 800; color: var(--accent); }

        .app-hero-card {
            background: #ffffff; border: 1px solid var(--border);
            border-radius: var(--radius); padding: 22px; color: var(--accent);
            margin-bottom: 20px; position: relative; overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .app-hero-card::after {
            content: ''; position: absolute; top: -40px; right: -40px;
            width: 130px; height: 130px; background: rgba(99,102,241,0.08); border-radius: 50%;
        }
        .app-hero-card h4 { font-size: 1.05rem; margin-bottom: 4px; font-weight: 700; position: relative; z-index: 2; color: var(--accent); }
        .app-hero-card p { font-size: 0.78rem; color: var(--text-muted); margin-bottom: 14px; position: relative; z-index: 2; }
        .app-hero-card button {
            background: linear-gradient(135deg, #6366f1, #2563eb);
            color: #fff; border: none; border-radius: 8px;
            font-weight: 700; font-size: 0.8rem; padding: 9px 18px;
            transition: var(--transition); position: relative; z-index: 2;
            box-shadow: 0 4px 14px rgba(99,102,241,0.45);
        }
        .app-hero-card button:hover { transform: scale(1.03); }

        .app-stats-row { display: flex; gap: 10px; overflow-x: auto; padding-bottom: 10px; margin-bottom: 18px; scrollbar-width: none; }
        .app-stats-row::-webkit-scrollbar { display: none; }
        .app-stat-pill {
            flex: 0 0 auto; background: #fff; border: 1px solid var(--border);
            border-radius: var(--radius); padding: 12px 16px; min-width: 115px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .asp-icon { width: 30px; height: 30px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.9rem; margin-bottom: 8px; }
        .asp-val { font-weight: 800; font-size: 1rem; color: var(--accent); }
        .asp-lbl { font-size: 0.65rem; color: var(--text-muted); text-transform: uppercase; }

        .app-trip-card { background: #fff; border: 1px solid var(--border); border-radius: var(--radius); padding: 16px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .atc-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .atc-header h5 { font-size: 0.85rem; margin: 0; display: flex; align-items: center; gap: 6px; }
        .atc-badge { background: var(--success-light); color: var(--success); font-size: 0.65rem; font-weight: 700; padding: 3px 8px; border-radius: 50px; text-transform: uppercase; }
        .atc-badge.demo { background: var(--primary-light); color: var(--primary); }
        .atc-route { display: flex; gap: 12px; }
        .atc-dots { display: flex; flex-direction: column; align-items: center; padding: 3px 0; }
        .atc-dot { width: 8px; height: 8px; border-radius: 50%; border: 2px solid var(--primary); }
        .atc-dot.end { border-color: var(--success); background: var(--success); }
        .atc-line { width: 2px; flex: 1; background: #e2e8f0; margin: 2px 0; }
        .atc-details { flex: 1; }
        .atc-point { margin-bottom: 10px; }
        .atc-point:last-child { margin-bottom: 0; }
        .atc-lbl { font-size: 0.62rem; color: var(--text-muted); text-transform: uppercase; }
        .atc-val { font-size: 0.82rem; font-weight: 600; }
        .atc-footer { margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--border); display: flex; justify-content: space-between; text-align: center; }
        .atcf-item { flex: 1; }
        .atcf-lbl { font-size: 0.6rem; color: var(--text-muted); text-transform: uppercase; }
        .atcf-val { font-weight: 700; font-size: 0.8rem; color: var(--accent); }

        .app-form-group { margin-bottom: 14px; }
        .app-form-group label { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.3px; margin-bottom: 4px; display: block; }

        .history-list { display: flex; flex-direction: column; gap: 12px; }
        .history-item { background: #fff; border: 1px solid var(--border); border-radius: var(--radius); padding: 14px; transition: var(--transition); }
        .hi-header { display: flex; justify-content: space-between; font-size: 0.72rem; color: var(--text-muted); margin-bottom: 8px; border-bottom: 1px solid #f1f5f9; padding-bottom: 6px; }
        .hi-status { font-weight: 700; text-transform: uppercase; }
        .hi-route { font-size: 0.82rem; font-weight: 600; color: var(--accent); display: flex; align-items: center; gap: 6px; }
        .hi-meta { font-size: 0.7rem; color: var(--text-muted); margin-top: 6px; }

        .app-bottombar {
            position: absolute; bottom: 0; left: 0; right: 0; height: 72px;
            background: #fff; border-top: 1px solid var(--border);
            display: flex; justify-content: space-around; align-items: center;
            z-index: 500; padding-bottom: env(safe-area-inset-bottom, 0px);
            box-shadow: 0 -6px 24px rgba(0,0,0,0.07);
        }
        @media (max-width: 991px) { .app-bottombar { position: fixed; } }

        .app-tab-btn { background: none; border: none; color: var(--text-muted); display: flex; flex-direction: column; align-items: center; gap: 3px; font-size: 0.63rem; font-weight: 600; cursor: pointer; transition: var(--transition); width: 60px; outline: none !important; }
        .app-tab-btn i { font-size: 1.2rem; }
        .app-tab-btn.active { color: #6366f1; }

        .app-tab-btn-center {
            width: 54px; height: 54px;
            background: linear-gradient(135deg, #6366f1, #2563eb);
            color: #fff; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; margin-top: -28px;
            box-shadow: 0 6px 24px rgba(99,102,241,0.55);
            border: 4px solid #fff; transition: var(--transition);
        }
        .app-tab-btn-center:hover { transform: scale(1.08); color: #fff; }

        .app-service-card { background: #fff; border: 1px solid var(--border); border-radius: var(--radius); padding: 14px; display: flex; align-items: center; gap: 12px; margin-bottom: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
        .asc-icon { width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
        .asc-info { flex: 1; }
        .asc-info h6 { font-size: 0.88rem; margin: 0 0 2px; }
        .asc-info p { font-size: 0.72rem; color: var(--text-muted); margin: 0; }
        .asc-tag { font-size: 0.6rem; font-weight: 700; padding: 3px 8px; border-radius: 50px; text-transform: uppercase; }

        .empty-state { text-align: center; padding: 40px 20px; }
        .empty-state i { font-size: 2.2rem; color: var(--text-muted); margin-bottom: 12px; display: block; }
        .empty-state h6 { font-weight: 700; margin-bottom: 4px; }
        .empty-state p { font-size: 0.78rem; color: var(--text-muted); margin: 0; }

        .app-step-item { display: flex; gap: 12px; margin-bottom: 12px; background: #fff; border: 1px solid var(--border); padding: 12px; border-radius: var(--radius); }
        .app-step-num { width: 28px; height: 28px; background: linear-gradient(135deg, #6366f1, #2563eb); color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.78rem; font-weight: 700; flex-shrink: 0; }
        .app-step-text h6 { font-size: 0.82rem; margin: 0 0 2px; }
        .app-step-text p { font-size: 0.7rem; color: var(--text-muted); margin: 0; }

        /* ===== OTP MODAL ===== */
        .otp-overlay {
            position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15,12,41,0.8);
            backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
            z-index: 9999; display: flex; align-items: center; justify-content: center;
            opacity: 0; pointer-events: none; transition: opacity 0.3s ease;
        }
        .otp-overlay.active { opacity: 1; pointer-events: auto; }
        .otp-card {
            background: #fff; border-radius: var(--radius-lg);
            padding: 40px 32px; max-width: 420px; width: 90%;
            box-shadow: 0 30px 70px rgba(0,0,0,0.35), 0 0 0 1px rgba(99,102,241,0.1);
            text-align: center;
            transform: scale(0.85) translateY(20px);
            transition: transform 0.4s cubic-bezier(0.34,1.56,0.64,1);
            position: relative;
        }
        .otp-card::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px;
            background: linear-gradient(90deg, #6366f1, #2563eb, #a78bfa);
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        }
        .otp-overlay.active .otp-card { transform: scale(1) translateY(0); }
        .otp-icon { width: 72px; height: 72px; background: linear-gradient(135deg, rgba(99,102,241,0.1), rgba(37,99,235,0.08)); color: #6366f1; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 20px; border: 1px solid rgba(99,102,241,0.15); }
        .otp-title { font-size: 1.4rem; font-weight: 800; color: var(--accent); margin-bottom: 8px; }
        .otp-desc { font-size: 0.9rem; color: var(--text-muted); margin-bottom: 24px; line-height: 1.55; }
        .otp-demo-badge { background: var(--warning-light); color: var(--warning); font-weight: 700; font-size: 0.85rem; padding: 6px 14px; border-radius: 50px; display: inline-block; margin-bottom: 24px; border: 1px dashed rgba(245,158,11,0.35); }
        .otp-input-container { display: flex; justify-content: center; gap: 8px; margin-bottom: 22px; }
        .otp-input-box { width: 45px; height: 52px; border: 2px solid var(--border); border-radius: 12px; font-size: 1.4rem; font-weight: 700; text-align: center; background: #f8fafc; transition: var(--transition); color: var(--accent); }
        .otp-input-box:focus { outline: none; border-color: #6366f1; background: #fff; box-shadow: 0 0 0 4px rgba(99,102,241,0.12); }
        .otp-error { color: var(--danger); font-size: 0.82rem; font-weight: 600; margin-bottom: 20px; display: none; }
        .otp-success { color: var(--success); font-size: 0.95rem; font-weight: 700; margin-bottom: 20px; display: none; }
        .otp-actions { display: flex; flex-direction: column; gap: 12px; }
        .btn-verify { background: linear-gradient(135deg, #6366f1, #2563eb); color: #fff; font-weight: 600; border-radius: var(--radius); padding: 13px 24px; border: none; transition: var(--transition); font-size: 0.95rem; box-shadow: 0 4px 18px rgba(99,102,241,0.35); }
        .btn-verify:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(99,102,241,0.45); }
        .btn-cancel { background: transparent; color: var(--text-muted); font-weight: 600; border: none; font-size: 0.85rem; transition: var(--transition); }
        .btn-cancel:hover { color: var(--text-main); }

        /* ================================================================
           MOBILE RESPONSIVE — DESKTOP LAYOUT (front-end customer site)
        ================================================================ */

        /* ---- Tablet (≤ 992px) ---- */
        @media (max-width: 992px) {
            .hero-section { padding-top: 80px; min-height: auto; }
            .hero-title { font-size: 2.6rem; }
            .hero-desc { font-size: 1rem; }
            .hero-visual { padding: 20px 0; }
            .taxi-orbit-ring { width: 280px; height: 280px; }
            .taxi-center { font-size: 5rem; }
            .hero-chip { display: none; }
            .services-section, .steps-section, .testimonials-section { padding: 60px 0; }
            .section-title { font-size: 2rem; }
            .stats-section { padding: 50px 0; }
            .stat-counter-value { font-size: 2.4rem; }
            .stat-divider { display: none; }
            .booking-card { padding: 28px; }
            .booking-card h3 { font-size: 1.3rem; }
            .desktop-footer { padding: 50px 0 20px; }
        }

        /* ---- Mobile (≤ 768px) ---- */
        @media (max-width: 768px) {
            /* Navbar: show hamburger, stack nav */
            .desktop-nav .container { flex-wrap: wrap; }
            .desktop-nav .d-flex.gap-4 { display: none !important; }
            .desktop-nav .d-flex.gap-3:last-child { margin-left: auto; }

            /* Hero section */
            .hero-section { padding-top: 80px; padding-bottom: 40px; text-align: center; }
            .hero-title { font-size: 2.2rem; line-height: 1.15; }
            .hero-desc { font-size: 0.95rem; max-width: 100%; margin-left: auto; margin-right: auto; margin-bottom: 24px; }
            .hero-tag { font-size: 0.7rem; padding: 5px 14px; margin-bottom: 16px; }
            .hero-cta-group { justify-content: center; }
            .hero-stats { justify-content: center; margin-top: 30px; }
            .hero-stat-item { padding: 14px 16px; }
            .hero-stat-value { font-size: 1.4rem; }

            /* Hero visual smaller */
            .hero-visual { order: -1; margin-bottom: 0; }
            .taxi-orbit-ring { width: 220px; height: 220px; }
            .taxi-center { font-size: 4rem; }
            .hero-blob { display: none; }
            .hero-chip { display: none; }

            /* Booking card full-width */
            .booking-card { padding: 22px; margin-top: 20px; }
            .booking-card h3 { font-size: 1.2rem; }

            /* Services cards single column */
            .services-section { padding: 50px 0; }
            .section-title { font-size: 1.7rem; }
            .section-desc { font-size: 0.88rem; margin-bottom: 36px; }
            .service-card { padding: 24px; }
            .service-card h4 { font-size: 1.05rem; }
            .service-icon { width: 48px; height: 48px; margin-bottom: 16px; }

            /* Stats: 2×2 grid */
            .stats-section { padding: 40px 0; }
            .stat-counter-value { font-size: 2rem; }
            .stat-counter-label { font-size: 0.8rem; }
            .stat-divider { display: none; }

            /* Steps */
            .steps-section { padding: 50px 0; }
            .step-card-desktop { padding: 24px; }
            .step-card-desktop h4 { font-size: 1rem; }
            .step-num-desktop { font-size: 3rem; }

            /* Testimonials */
            .testimonials-section { padding: 50px 0; }
            .testimonial-card { padding: 22px; }
            .testimonial-text { font-size: 0.88rem; }

            /* Footer */
            .desktop-footer { padding: 40px 0 18px; }
            .desktop-footer h5 { font-size: 0.9rem; margin-bottom: 12px; }

            /* OTP Modal */
            .otp-card { padding: 28px 20px; }
            .otp-input-box { width: 40px; height: 46px; font-size: 1.2rem; }
        }

        /* ---- Small Mobile (≤ 480px) ---- */
        @media (max-width: 480px) {
            .hero-title { font-size: 1.75rem; }
            .hero-desc { font-size: 0.88rem; line-height: 1.6; }
            .btn-theme { padding: 11px 20px; font-size: 0.88rem; }
            .btn-outline-hero { padding: 11px 18px; font-size: 0.88rem; }
            .hero-cta-group { flex-direction: column; align-items: center; }
            .hero-stats { gap: 10px; }
            .hero-stat-item { padding: 12px 14px; flex: 1; min-width: 0; }
            .hero-stat-value { font-size: 1.2rem; }
            .hero-stat-label { font-size: 0.62rem; }

            .taxi-orbit-ring { width: 180px; height: 180px; }
            .taxi-center { font-size: 3.2rem; }

            .booking-card { padding: 18px; }
            .booking-card h3 { font-size: 1.05rem; }
            .form-control-custom { padding: 11px 14px 11px 38px; font-size: 0.88rem; }

            .section-title { font-size: 1.45rem; }
            .section-desc { font-size: 0.82rem; }
            .service-card { padding: 20px; }

            .stat-counter-value { font-size: 1.6rem; }
            .stat-counter-label { font-size: 0.72rem; }

            .step-card-desktop { padding: 20px; }
            .step-num-desktop { font-size: 2.5rem; top: 8px; right: 14px; }
            .step-icon-badge { width: 40px; height: 40px; font-size: 1rem; border-radius: 10px; }

            .testimonial-card { padding: 18px; }
            .testimonial-text { font-size: 0.82rem; }
            .testimonial-avatar { width: 38px; height: 38px; font-size: 0.9rem; }

            .desktop-footer .col-md-3 { margin-bottom: 20px; }
            .footer-social a { width: 34px; height: 34px; font-size: 0.82rem; }

            .otp-card { padding: 24px 16px; }
            .otp-title { font-size: 1.15rem; }
            .otp-desc { font-size: 0.82rem; }
            .otp-input-box { width: 36px; height: 42px; font-size: 1.1rem; border-radius: 10px; }
        }

        /* ---- Very small (≤ 360px) ---- */
        @media (max-width: 360px) {
            .hero-title { font-size: 1.5rem; }
            .hero-desc { font-size: 0.82rem; }
            .hero-stat-item { padding: 10px 10px; }
            .hero-stat-value { font-size: 1.05rem; }
            .section-title { font-size: 1.3rem; }
            .stat-counter-value { font-size: 1.35rem; }
            .booking-card { padding: 14px; }
            .otp-input-container { gap: 5px; }
            .otp-input-box { width: 32px; height: 38px; font-size: 1rem; }
        }
    </style>
</head>
<body class="mode-desktop">

    <!-- ========== FLOATING SIMULATOR BUTTON (ONLY ON DESKTOP SCREEN RESOLUTIONS) ========== -->
    <div class="back-to-desktop-floating">
        <button class="btn btn-dark shadow-lg border border-secondary" onclick="toggleSimulatedView('desktop')" style="border-radius:50px; padding:10px 20px; font-size:0.85rem; font-weight:600; display:none;" id="floating-desktop-btn">
            <i class="bi bi-laptop me-2"></i> Exit Mobile View
        </button>
    </div>

    <!-- ======================================================== -->
    <!-- ================== DESKTOP WEBSITE LAYOUT ================ -->
    <!-- ======================================================== -->
    <div class="desktop-layout">
        
        <!-- Navbar -->
        <nav class="desktop-nav">
            <div class="container d-flex justify-content-between align-items-center">
                <a href="#" class="brand-logo">
                    <i class="bi bi-taxi-front-fill"></i>
                    <span>AntiGravity</span>
                </a>
                
                <div class="d-none d-lg-flex align-items-center gap-4">
                    <a href="#services-sect" class="text-secondary text-decoration-none small fw-semibold">Services</a>
                    <a href="#steps-sect" class="text-secondary text-decoration-none small fw-semibold">How It Works</a>
                    <a href="#book-sect" class="text-secondary text-decoration-none small fw-semibold">Book Ride</a>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <!-- Switcher widget removed -->
                    <?php if ($sessionUser): ?>
                        <div class="dropdown">
                            <button class="btn btn-outline-light dropdown-toggle btn-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="border-radius: 50px; padding: 6px 16px; font-size: 0.82rem; font-weight: 600;">
                                <i class="bi bi-person-circle me-1"></i> <?php echo htmlspecialchars(explode(' ', $sessionUser['name'])[0]); ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" style="border-radius: 12px;">
                                <li><a class="dropdown-item text-danger fw-semibold" href="index.php?logout=1" style="font-size: 0.85rem;"><i class="bi bi-box-arrow-left me-2"></i>Logout</a></li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <section class="hero-section">
            <div class="container">
                <div class="row align-items-center g-5">
                    
                    <div class="col-lg-6">
                        <span class="section-tag">Fly Above The Traffic</span>
                        <h1 class="hero-title">Ride Chennai's Premium <span>Hover Taxi</span> Service</h1>
                        <p class="hero-desc">Experience 100% traffic-free travel at 10 meters above the roads. Instant automated scheduling, light comfort cabins, and zero carbon emissions.</p>
                        
                        <a href="#book-sect" class="btn btn-theme px-4 py-3"><i class="bi bi-send-fill me-2"></i> Book A Ride Now</a>
                        
                        <div class="hero-stats">
                            <div class="hero-stat-item">
                                <div class="hero-stat-value">1.2m</div>
                                <div class="hero-stat-label">Avg Wait</div>
                            </div>
                            <div class="hero-stat-item">
                                <div class="hero-stat-value">48</div>
                                <div class="hero-stat-label">Hover Taxis</div>
                            </div>
                            <div class="hero-stat-item">
                                <div class="hero-stat-value">4.9★</div>
                                <div class="hero-stat-label">User Rating</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6" id="book-sect">
                        <!-- Booking Form Card -->
                        <div class="booking-card">
                            <?php if ($latestBooking && ($latestBooking['status'] === 'Pending' || $latestBooking['status'] === 'Confirmed')): ?>
                                <!-- Active Booking Notification -->
                                <div class="active-booking-banner">
                                    <div class="abb-info">
                                        <div class="abb-icon"><i class="bi bi-airplane-fill"></i></div>
                                        <div class="abb-text">
                                            <h6>Active Booking Status</h6>
                                            <p><?php echo htmlspecialchars($latestBooking['pickup_location']); ?> to <?php echo htmlspecialchars($latestBooking['drop_location']); ?> (<?php echo htmlspecialchars($latestBooking['status']); ?>)</p>
                                        </div>
                                    </div>
                                    <span class="badge bg-success">Live Tracking</span>
                                </div>
                            <?php endif; ?>

                            <h3>Book Your Hover Ride</h3>
                            <p>Fill out the details below to request a cabin immediately.</p>

                            <form id="desktopBookingForm" action="book.php" method="POST" novalidate>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label-custom">Full Name</label>
                                        <div class="input-group-custom">
                                            <i class="input-icon-custom bi bi-person"></i>
                                            <input type="text" class="form-control-custom" id="d-name" name="name" placeholder="e.g. John Doe" value="<?php echo htmlspecialchars($sessionUser['name'] ?? ''); ?>" required>
                                            <div class="invalid-feedback-custom">Please enter your name.</div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label-custom">Phone Number</label>
                                        <div class="input-group-custom">
                                            <i class="input-icon-custom bi bi-telephone"></i>
                                            <input type="tel" class="form-control-custom" id="d-phone" name="phone" placeholder="+91 98765 43210" value="<?php echo htmlspecialchars($sessionUser['phone'] ?? ''); ?>" required>
                                            <div class="invalid-feedback-custom">Valid phone is required (min 7 digits).</div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label-custom">Pickup Location</label>
                                        <div class="input-group-custom">
                                            <i class="input-icon-custom bi bi-geo-alt"></i>
                                            <select class="form-control-custom" id="d-pickup" name="pickup" required>
                                                <option value="" disabled selected>Select location</option>
                                                <option value="Chennai Central">Chennai Central</option>
                                                <option value="Anna Nagar Tower">Anna Nagar Tower</option>
                                                <option value="T. Nagar Bus Stand">T. Nagar Bus Stand</option>
                                                <option value="Velachery Junction">Velachery Junction</option>
                                                <option value="Tambaram Station">Tambaram Station</option>
                                                <option value="Adyar Signal">Adyar Signal</option>
                                                <option value="Guindy MRTS">Guindy MRTS</option>
                                                <option value="Porur Junction">Porur Junction</option>
                                                <option value="Sholinganallur">Sholinganallur</option>
                                                <option value="Mahabalipuram">Mahabalipuram</option>
                                                <option value="Koyambedu Bus Terminus">Koyambedu Bus Terminus</option>
                                                <option value="Marina Beach">Marina Beach</option>
                                                <option value="Chromepet">Chromepet</option>
                                                <option value="Perungudi Toll">Perungudi Toll</option>
                                                <option value="ECR - Akkarai">ECR - Akkarai</option>
                                            </select>
                                            <div class="invalid-feedback-custom">Pickup point is required.</div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label-custom">Drop-off Location</label>
                                        <div class="input-group-custom">
                                            <i class="input-icon-custom bi bi-geo-alt-fill text-primary"></i>
                                            <select class="form-control-custom" id="d-drop" name="drop" required>
                                                <option value="" disabled selected>Select location</option>
                                                <option value="Chennai Central">Chennai Central</option>
                                                <option value="Anna Nagar Tower">Anna Nagar Tower</option>
                                                <option value="T. Nagar Bus Stand">T. Nagar Bus Stand</option>
                                                <option value="Velachery Junction">Velachery Junction</option>
                                                <option value="Tambaram Station">Tambaram Station</option>
                                                <option value="Adyar Signal">Adyar Signal</option>
                                                <option value="Guindy MRTS">Guindy MRTS</option>
                                                <option value="Porur Junction">Porur Junction</option>
                                                <option value="Sholinganallur">Sholinganallur</option>
                                                <option value="Mahabalipuram">Mahabalipuram</option>
                                                <option value="Koyambedu Bus Terminus">Koyambedu Bus Terminus</option>
                                                <option value="Marina Beach">Marina Beach</option>
                                                <option value="Chromepet">Chromepet</option>
                                                <option value="Perungudi Toll">Perungudi Toll</option>
                                                <option value="ECR - Akkarai">ECR - Akkarai</option>
                                            </select>
                                            <div class="invalid-feedback-custom">Drop point is required.</div>
                                        </div>
                                    </div>

                                    <!-- Default Anti Gravity Level hidden -->
                                    <input type="hidden" name="anti_grav_level" value="Medium">

                                    <div class="col-12 mt-4">
                                        <button type="submit" class="btn-theme w-100 py-3"><i class="bi bi-airplane-fill me-2"></i> Request Hover Dispatch</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- Services Grid Section -->
        <section class="services-section" id="services-sect">
            <div class="container text-center">
                <span class="section-tag">Modern Fleet</span>
                <h2 class="section-title">Hover Service Levels</h2>
                <p class="section-desc">Choose the optimal gravity cancellation tier for your flight schedule.</p>
                
                <div class="row g-4 text-start">
                    <div class="col-md-4">
                        <div class="service-card">
                            <div class="service-icon" style="background:var(--primary-light); color:var(--primary);"><i class="bi bi-feather"></i></div>
                            <h4>Low-G Comfort</h4>
                            <p>Perfect for scenic weekend city rides. Keeps a comfortable, soft hover level at lower altitudes, offering a smooth glide.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="service-card">
                            <div class="service-icon" style="background:var(--warning-light); color:var(--warning);"><i class="bi bi-speedometer2"></i></div>
                            <h4>Medium-G Cruise</h4>
                            <p>Our most popular option. Flies at 10 meters above surface level to bypass regular road traffic completely. Balanced speed.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="service-card">
                            <div class="service-icon" style="background:var(--danger-light); color:var(--danger);"><i class="bi bi-rocket-takeoff-fill"></i></div>
                            <h4>High-G Apex</h4>
                            <p>Full gravity cancellation mode. Flies high-speed express paths through the city. Designed for urgent business travel.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Steps Section -->
        <section class="steps-section" id="steps-sect">
            <div class="container text-center">
                <span class="section-tag">Simple Process</span>
                <h2 class="section-title">How To Dispatch A Ride</h2>
                <p class="section-desc">Flying through Chennai takes only three quick clicks from your browser.</p>

                <div class="row g-4 text-start">
                    <div class="col-md-4">
                        <div class="step-card-desktop">
                            <div class="step-num-desktop">01</div>
                            <h4>Enter Details</h4>
                            <p>Fill in your basic passenger details and choose your pickup and drop-off points from our designated sky-ports.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="step-card-desktop">
                            <div class="step-num-desktop">02</div>
                            <h4>Submit Dispatch</h4>
                            <p>Confirm the details and click request. Our system checks database queues and auto-assigns the nearest taxi cabin.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="step-card-desktop">
                            <div class="step-num-desktop">03</div>
                            <h4>Board Cabin</h4>
                            <p>Verify your arrival code in the Activity log. Step in and enjoy a quiet flight above the Chennai skyline.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="desktop-footer">
            <div class="container">
                <div class="row g-4">
                    <div class="col-md-4">
                        <a href="#" class="brand-logo text-white">
                            <i class="bi bi-taxi-front-fill"></i>
                            <span>AntiGravity</span>
                        </a>
                        <p class="small mt-3">Chennai's pioneering urban flight network. Safe, eco-friendly, and traffic-free commutes at your command.</p>
                    </div>
                    <div class="col-md-4 text-md-center">
                        <h5>Explore Features</h5>
                        <a href="#services-sect">Fleet Tiers</a><br>
                        <a href="#steps-sect">Booking Guide</a><br>
                        <a href="#book-sect">Book Ride Now</a>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <h5>Contact sky-port</h5>
                        <p class="small mb-1">Central Hub: Anna Salai, Chennai</p>
                        <p class="small">Support: support@antigrav.taxi</p>
                    </div>
                </div>
                <hr class="my-4" style="border-color: rgba(255,255,255,0.1);">
                <div class="d-flex justify-content-between align-items-center small">
                    <p class="mb-0">&copy; 2026 AntiGravity Taxi. All rights reserved.</p>
                    <div class="d-flex gap-3">
                        <a href="#" class="mb-0"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="mb-0"><i class="bi bi-twitter-x"></i></a>
                        <a href="#" class="mb-0"><i class="bi bi-instagram"></i></a>
                    </div>
                </div>
            </div>
        </footer>

    </div>

    <!-- ======================================================== -->
    <!-- ================ MOBILE APPLICATION LAYOUT =============== -->
    <!-- ======================================================== -->
    <div class="mobile-app-layout">
        
        <!-- App Header Topbar -->
        <div class="app-topbar">
            <a href="#" class="brand-logo">
                <i class="bi bi-taxi-front-fill"></i>
                <span>AntiGravity</span>
            </a>
            <div class="app-topbar-right">
                <!-- Device view switcher shortcut inside app header (for simulation convenience) -->
                <button class="app-topbar-btn d-none d-lg-flex" onclick="toggleSimulatedView('desktop')" title="Switch back to Desktop View">
                    <i class="bi bi-laptop"></i>
                </button>
                <div class="app-topbar-btn"><i class="bi bi-bell"></i></div>
                <div class="app-topbar-btn"><i class="bi bi-person"></i></div>
            </div>
        </div>

        <!-- Scrollable screens viewport -->
        <div class="app-screens-viewport">

            <!-- APP HOME SCREEN -->
            <div class="app-screen active" id="screen-home">
                <div class="app-greet-block">
                    <div class="app-greet-sub">Welcome back 👋</div>
                    <div class="app-greet-main">Where to, <?php echo isset($sessionUser['name']) ? htmlspecialchars(explode(' ', $sessionUser['name'])[0]) : 'Flyer'; ?>?</div>
                </div>

                <!-- Banner card -->
                <div class="app-hero-card">
                    <h4>Request Hover Cabin</h4>
                    <p>Beat the traffic jams. Secure your sky cabin instantly.</p>
                    <button onclick="switchAppTab('book')"><i class="bi bi-chevron-right me-1"></i> Book Now</button>
                </div>

                <!-- Stats Pill Carousel -->
                <div class="app-stats-row">
                    <div class="app-stat-pill">
                        <div class="asp-icon" style="background: var(--primary-light); color: var(--primary);"><i class="bi bi-car-front-fill"></i></div>
                        <div class="asp-val">48</div>
                        <div class="asp-lbl">Active Rides</div>
                    </div>
                    <div class="app-stat-pill">
                        <div class="asp-icon" style="background: var(--success-light); color: var(--success);"><i class="bi bi-clock-fill"></i></div>
                        <div class="asp-val">1.2 min</div>
                        <div class="asp-lbl">Avg Wait</div>
                    </div>
                    <div class="app-stat-pill">
                        <div class="asp-icon" style="background: var(--warning-light); color: var(--warning);"><i class="bi bi-star-fill"></i></div>
                        <div class="asp-val">4.9</div>
                        <div class="asp-lbl">Rating</div>
                    </div>
                </div>

                <!-- Live Trip Panel -->
                <?php if ($latestBooking && ($latestBooking['status'] === 'Pending' || $latestBooking['status'] === 'Confirmed')): ?>
                    <!-- Real Active Booking Status -->
                    <div class="app-trip-card">
                        <div class="atc-header">
                            <h5><i class="bi bi-geo-alt-fill text-primary"></i> Current Ride</h5>
                            <span class="atc-badge"><?php echo htmlspecialchars($latestBooking['status']); ?></span>
                        </div>
                        <div class="atc-route">
                            <div class="atc-dots">
                                <div class="atc-dot"></div>
                                <div class="atc-line"></div>
                                <div class="atc-dot end"></div>
                            </div>
                            <div class="atc-details">
                                <div class="atc-point">
                                    <div class="atc-lbl">Pickup</div>
                                    <div class="atc-val"><?php echo htmlspecialchars($latestBooking['pickup_location']); ?></div>
                                </div>
                                <div class="atc-point">
                                    <div class="atc-lbl">Drop-off</div>
                                    <div class="atc-val"><?php echo htmlspecialchars($latestBooking['drop_location']); ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="atc-footer">
                            <div class="atcf-item">
                                <div class="atcf-lbl">Ref Code</div>
                                <div class="atcf-val">AGT-<?php echo str_pad($latestBooking['id'], 5, '0', STR_PAD_LEFT); ?></div>
                            </div>
                            <div class="atcf-item">
                                <div class="atcf-lbl">G-Level</div>
                                <div class="atcf-val"><?php echo htmlspecialchars($latestBooking['anti_grav_level']); ?></div>
                            </div>
                            <div class="atcf-item">
                                <div class="atcf-lbl">ETA</div>
                                <div class="atcf-val text-success">~5 min</div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Demo/Fallback Trip info if none exists in session -->
                    <div class="app-trip-card">
                        <div class="atc-header">
                            <h5><i class="bi bi-geo-alt-fill text-primary"></i> Demo Trip</h5>
                            <span class="atc-badge demo">Tracking</span>
                        </div>
                        <div class="atc-route">
                            <div class="atc-dots">
                                <div class="atc-dot"></div>
                                <div class="atc-line"></div>
                                <div class="atc-dot end"></div>
                            </div>
                            <div class="atc-details">
                                <div class="atc-point">
                                    <div class="atc-lbl">Pickup</div>
                                    <div class="atc-val">Chennai Central</div>
                                </div>
                                <div class="atc-point">
                                    <div class="atc-lbl">Drop-off</div>
                                    <div class="atc-val">Anna Nagar Tower</div>
                                </div>
                            </div>
                        </div>
                        <div class="atc-footer">
                            <div class="atcf-item">
                                <div class="atcf-lbl">Ref Code</div>
                                <div class="atcf-val">AGT-DEMO</div>
                            </div>
                            <div class="atcf-item">
                                <div class="atcf-lbl">ETA</div>
                                <div class="atcf-val text-success">3 mins</div>
                            </div>
                            <div class="atcf-item">
                                <div class="atcf-lbl">G-Level</div>
                                <div class="atcf-val">Medium</div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- APP SERVICES SCREEN -->
            <div class="app-screen" id="screen-services">
                <div class="app-greet-block">
                    <div class="app-greet-main">Fleet Levels</div>
                </div>

                <div class="app-service-card">
                    <div class="asc-icon" style="background:var(--primary-light); color:var(--primary);"><i class="bi bi-feather"></i></div>
                    <div class="asc-info">
                        <h6>Low-G Comfort</h6>
                        <p>Gentle hover glide</p>
                    </div>
                    <span class="asc-tag" style="background:var(--primary-light); color:var(--primary);">Smooth</span>
                </div>

                <div class="app-service-card">
                    <div class="asc-icon" style="background:var(--warning-light); color:var(--warning);"><i class="bi bi-speedometer2"></i></div>
                    <div class="asc-info">
                        <h6>Medium-G Cruise</h6>
                        <p>Steady bypass speed</p>
                    </div>
                    <span class="asc-tag" style="background:var(--warning-light); color:var(--warning);">Popular</span>
                </div>

                <div class="app-service-card">
                    <div class="asc-icon" style="background:var(--danger-light); color:var(--danger);"><i class="bi bi-rocket-takeoff-fill"></i></div>
                    <div class="asc-info">
                        <h6>High-G Apex</h6>
                        <p>Maximum acceleration path</p>
                    </div>
                    <span class="asc-tag" style="background:var(--danger-light); color:var(--danger);">Fast</span>
                </div>

                <div class="app-greet-block mt-4 mb-2">
                    <div class="app-greet-main" style="font-size:1.1rem;">How It Works</div>
                </div>

                <div class="app-step-item">
                    <div class="app-step-num">1</div>
                    <div class="app-step-text">
                        <h6>Set Locations</h6>
                        <p>Select sky-ports in form.</p>
                    </div>
                </div>
                <div class="app-step-item">
                    <div class="app-step-num">2</div>
                    <div class="app-step-text">
                        <h6>Request Dispatch</h6>
                        <p>Database auto-queues assign.</p>
                    </div>
                </div>
                <div class="app-step-item">
                    <div class="app-step-num">3</div>
                    <div class="app-step-text">
                        <h6>Fly Free</h6>
                        <p>Bypass road jams instantly.</p>
                    </div>
                </div>
            </div>

            <!-- APP BOOK SCREEN -->
            <div class="app-screen" id="screen-book">
                <div class="app-greet-block">
                    <div class="app-greet-main">Book Sky Cabin</div>
                </div>

                <form id="mobileBookingForm" action="book.php" method="POST" novalidate>
                    <div class="app-form-group">
                        <label>Full Name</label>
                        <div class="input-group-custom">
                            <i class="input-icon-custom bi bi-person"></i>
                            <input type="text" class="form-control-custom" id="m-name" name="name" placeholder="Passenger Name" value="<?php echo htmlspecialchars($sessionUser['name'] ?? ''); ?>" required>
                            <div class="invalid-feedback-custom">Name is required.</div>
                        </div>
                    </div>

                    <div class="app-form-group">
                        <label>Phone Number</label>
                        <div class="input-group-custom">
                            <i class="input-icon-custom bi bi-telephone"></i>
                            <input type="tel" class="form-control-custom" id="m-phone" name="phone" placeholder="+91 98765 43210" value="<?php echo htmlspecialchars($sessionUser['phone'] ?? ''); ?>" required>
                            <div class="invalid-feedback-custom">Phone is required (min 7 digits).</div>
                        </div>
                    </div>

                    <div class="app-form-group">
                        <label>Pickup Location</label>
                        <div class="input-group-custom">
                            <i class="input-icon-custom bi bi-geo-alt"></i>
                            <select class="form-control-custom" id="m-pickup" name="pickup" required>
                                <option value="" disabled selected>Select pickup point</option>
                                <option value="Chennai Central">Chennai Central</option>
                                <option value="Anna Nagar Tower">Anna Nagar Tower</option>
                                <option value="T. Nagar Bus Stand">T. Nagar Bus Stand</option>
                                <option value="Velachery Junction">Velachery Junction</option>
                                <option value="Tambaram Station">Tambaram Station</option>
                                <option value="Adyar Signal">Adyar Signal</option>
                                <option value="Guindy MRTS">Guindy MRTS</option>
                                <option value="Porur Junction">Porur Junction</option>
                                <option value="Sholinganallur">Sholinganallur</option>
                                <option value="Mahabalipuram">Mahabalipuram</option>
                                <option value="Koyambedu Bus Terminus">Koyambedu Bus Terminus</option>
                                <option value="Marina Beach">Marina Beach</option>
                                <option value="Chromepet">Chromepet</option>
                                <option value="Perungudi Toll">Perungudi Toll</option>
                                <option value="ECR - Akkarai">ECR - Akkarai</option>
                            </select>
                            <div class="invalid-feedback-custom">Pickup point is required.</div>
                        </div>
                    </div>

                    <div class="app-form-group">
                        <label>Drop-off Location</label>
                        <div class="input-group-custom">
                            <i class="input-icon-custom bi bi-geo-alt-fill text-primary"></i>
                            <select class="form-control-custom" id="m-drop" name="drop" required>
                                <option value="" disabled selected>Select drop-off point</option>
                                <option value="Chennai Central">Chennai Central</option>
                                <option value="Anna Nagar Tower">Anna Nagar Tower</option>
                                <option value="T. Nagar Bus Stand">T. Nagar Bus Stand</option>
                                <option value="Velachery Junction">Velachery Junction</option>
                                <option value="Tambaram Station">Tambaram Station</option>
                                <option value="Adyar Signal">Adyar Signal</option>
                                <option value="Guindy MRTS">Guindy MRTS</option>
                                <option value="Porur Junction">Porur Junction</option>
                                <option value="Sholinganallur">Sholinganallur</option>
                                <option value="Mahabalipuram">Mahabalipuram</option>
                                <option value="Koyambedu Bus Terminus">Koyambedu Bus Terminus</option>
                                <option value="Marina Beach">Marina Beach</option>
                                <option value="Chromepet">Chromepet</option>
                                <option value="Perungudi Toll">Perungudi Toll</option>
                                <option value="ECR - Akkarai">ECR - Akkarai</option>
                            </select>
                            <div class="invalid-feedback-custom">Drop point is required.</div>
                        </div>
                    </div>

                    <!-- Default anti_grav_level -->
                    <input type="hidden" name="anti_grav_level" value="Medium">

                    <button type="submit" class="btn-theme w-100 py-3 mt-2"><i class="bi bi-airplane-fill me-2"></i> Dispatch Taxi</button>
                </form>
            </div>

            <!-- APP ACTIVITY SCREEN -->
            <div class="app-screen" id="screen-activity">
                <div class="app-greet-block">
                    <div class="app-greet-main">Ride Activity</div>
                </div>

                <?php if (empty($userBookings)): ?>
                    <div class="empty-state">
                        <i class="bi bi-clock-history"></i>
                        <h6>No Bookings Found</h6>
                        <p>Enter your details and place your first hover ride order to see history here.</p>
                    </div>
                <?php else: ?>
                    <div class="history-list">
                        <?php foreach ($userBookings as $booking): 
                            $ref = 'AGT-' . str_pad($booking['id'], 5, '0', STR_PAD_LEFT);
                            $dateStr = date('d M Y, h:i A', strtotime($booking['booking_date']));
                            $statusColor = $booking['status'] === 'Pending' ? 'var(--warning)' : 'var(--success)';
                            if ($booking['status'] === 'Completed') $statusColor = 'var(--text-muted)';
                        ?>
                            <div class="history-item">
                                <div class="hi-header">
                                    <span><?php echo $dateStr; ?></span>
                                    <span class="hi-status" style="color: <?php echo $statusColor; ?>;"><?php echo htmlspecialchars($booking['status']); ?></span>
                                </div>
                                <div class="hi-route">
                                    <span><?php echo htmlspecialchars($booking['pickup_location']); ?></span>
                                    <i class="bi bi-arrow-right"></i>
                                    <span><?php echo htmlspecialchars($booking['drop_location']); ?></span>
                                </div>
                                <div class="hi-meta d-flex justify-content-between">
                                    <span>Ref: <?php echo $ref; ?></span>
                                    <span>Level: <?php echo htmlspecialchars($booking['anti_grav_level']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- APP PROFILE SCREEN -->
            <div class="app-screen" id="screen-profile">
                <div class="app-greet-block">
                    <div class="app-greet-main">My Profile</div>
                </div>

                <div class="app-trip-card">
                    <div class="text-center py-3">
                        <div class="mx-auto mb-3" style="width: 64px; height: 64px; border-radius: 50%; background: var(--primary-light); color: var(--primary); font-size: 1.8rem; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <h5 class="mb-1"><?php echo isset($sessionUser['name']) ? htmlspecialchars($sessionUser['name']) : 'Guest Flyer'; ?></h5>
                        <p class="text-muted small"><?php echo isset($sessionUser['email']) ? htmlspecialchars($sessionUser['email']) : 'No active booking session'; ?></p>
                    </div>
                    
                    <hr class="my-2" style="border-color: var(--border);">
                    
                    <?php if ($sessionUser): ?>
                        <div class="d-flex justify-content-between py-2 small border-bottom">
                            <span class="text-muted">Phone Number</span>
                            <span class="fw-bold"><?php echo htmlspecialchars($sessionUser['phone']); ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 small border-bottom">
                            <span class="text-muted">Member Since</span>
                            <span class="fw-bold"><?php echo date('d M Y', strtotime($sessionUser['created_at'])); ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-2 small">
                            <span class="text-muted"><i class="bi bi-airplane me-1"></i>Total Rides Booked</span>
                            <span class="fw-bold px-2 py-1 rounded-pill" style="background: var(--primary-light); color: var(--primary); font-size: 0.82rem; min-width: 28px; text-align: center;">
                                <?php echo count($userBookings); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($sessionUser): 
                    $totalBookings   = count($userBookings);
                    $completedRides  = count(array_filter($userBookings, fn($b) => $b['status'] === 'Completed'));
                    $confirmedRides  = count(array_filter($userBookings, fn($b) => $b['status'] === 'Confirmed'));
                    $pendingRides    = count(array_filter($userBookings, fn($b) => $b['status'] === 'Pending'));
                ?>
                <!-- Booking Stats Cards -->
                <div style="margin-top: 16px;">
                    <div style="font-size: 0.78rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 10px;">
                        <i class="bi bi-bar-chart-fill me-1"></i> Booking Stats
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px;">

                        <!-- Total Bookings -->
                        <div class="profile-stat-card" style="background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%); border-radius: 14px; padding: 14px 10px; text-align: center; box-shadow: 0 4px 14px rgba(99,102,241,0.3); position: relative; overflow: hidden;">
                            <div style="position: absolute; top: -10px; right: -10px; width: 40px; height: 40px; background: rgba(255,255,255,0.12); border-radius: 50%;"></div>
                            <div style="font-size: 1.9rem; font-weight: 800; color: #fff; line-height: 1; font-family: 'Outfit', sans-serif;">
                                <?php echo $totalBookings; ?>
                            </div>
                            <div style="font-size: 0.65rem; font-weight: 600; color: rgba(255,255,255,0.85); margin-top: 4px; text-transform: uppercase; letter-spacing: 0.04em;">Total</div>
                            <i class="bi bi-airplane-fill" style="font-size: 0.75rem; color: rgba(255,255,255,0.6); margin-top: 3px; display: block;"></i>
                        </div>

                        <!-- Completed Rides -->
                        <div class="profile-stat-card" style="background: linear-gradient(135deg, #10b981 0%, #34d399 100%); border-radius: 14px; padding: 14px 10px; text-align: center; box-shadow: 0 4px 14px rgba(16,185,129,0.3); position: relative; overflow: hidden;">
                            <div style="position: absolute; top: -10px; right: -10px; width: 40px; height: 40px; background: rgba(255,255,255,0.12); border-radius: 50%;"></div>
                            <div style="font-size: 1.9rem; font-weight: 800; color: #fff; line-height: 1; font-family: 'Outfit', sans-serif;">
                                <?php echo $completedRides; ?>
                            </div>
                            <div style="font-size: 0.65rem; font-weight: 600; color: rgba(255,255,255,0.85); margin-top: 4px; text-transform: uppercase; letter-spacing: 0.04em;">Done</div>
                            <i class="bi bi-check-circle-fill" style="font-size: 0.75rem; color: rgba(255,255,255,0.6); margin-top: 3px; display: block;"></i>
                        </div>

                        <!-- Pending Rides -->
                        <div class="profile-stat-card" style="background: linear-gradient(135deg, #f59e0b 0%, #fcd34d 100%); border-radius: 14px; padding: 14px 10px; text-align: center; box-shadow: 0 4px 14px rgba(245,158,11,0.3); position: relative; overflow: hidden;">
                            <div style="position: absolute; top: -10px; right: -10px; width: 40px; height: 40px; background: rgba(255,255,255,0.12); border-radius: 50%;"></div>
                            <div style="font-size: 1.9rem; font-weight: 800; color: #fff; line-height: 1; font-family: 'Outfit', sans-serif;">
                                <?php echo $pendingRides + $confirmedRides; ?>
                            </div>
                            <div style="font-size: 0.65rem; font-weight: 600; color: rgba(255,255,255,0.85); margin-top: 4px; text-transform: uppercase; letter-spacing: 0.04em;">Active</div>
                            <i class="bi bi-clock-fill" style="font-size: 0.75rem; color: rgba(255,255,255,0.6); margin-top: 3px; display: block;"></i>
                        </div>

                    </div>
                </div>
                <?php endif; ?>

                <!-- Profile Actions -->
                <div class="list-group mb-3 shadow-sm" style="border-radius: var(--radius); overflow: hidden; border: 1px solid var(--border);">
                    <button onclick="setViewModeStatic('desktop')" class="list-group-item list-group-item-action border-0 d-flex justify-content-between align-items-center py-3" style="font-size: 0.85rem; font-weight: 600; background: #fff;">
                        <span><i class="bi bi-laptop me-2 text-primary"></i> Switch to Desktop Web Mode</span>
                        <i class="bi bi-chevron-right text-muted"></i>
                    </button>
                    
                    <?php if ($sessionUser): ?>
                        <a href="index.php?logout=1" class="list-group-item list-group-item-action border-0 text-danger d-flex justify-content-between align-items-center py-3" style="font-size: 0.85rem; font-weight: 600; background: #fff; text-decoration: none;">
                            <span><i class="bi bi-box-arrow-left me-2"></i> Reset Session / Logout</span>
                            <i class="bi bi-chevron-right text-danger"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <!-- Bottom Tabs Navigation Bar -->
        <div class="app-bottombar">
            <button class="app-tab-btn active" id="tab-home" onclick="switchAppTab('home')">
                <i class="bi bi-house-fill"></i>
                <span>Home</span>
            </button>
            <button class="app-tab-btn" id="tab-services" onclick="switchAppTab('services')">
                <i class="bi bi-grid-fill"></i>
                <span>Services</span>
            </button>
            
            <button class="app-tab-btn-center" onclick="switchAppTab('book')" title="Quick Book">
                <i class="bi bi-plus-lg"></i>
            </button>
            
            <button class="app-tab-btn" id="tab-activity" onclick="switchAppTab('activity')">
                <i class="bi bi-clock-history"></i>
                <span>Activity</span>
            </button>
            <button class="app-tab-btn" id="tab-profile" onclick="switchAppTab('profile')">
                <i class="bi bi-person-fill"></i>
                <span>Profile</span>
            </button>
        </div>

    </div>

    <!-- ===== OTP VERIFICATION MODAL ===== -->
    <div class="otp-overlay" id="otpModal">
        <div class="otp-card">
            <div class="otp-icon">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h4 class="otp-title">Security Verification</h4>
            <p class="otp-desc">We sent a <?php echo (defined('SMS_PROVIDER') && SMS_PROVIDER === 'firebase') ? '6' : '4'; ?>-digit verification code to your phone.</p>
            
            <div class="otp-input-container">
                <?php 
                $digitCount = (defined('SMS_PROVIDER') && SMS_PROVIDER === 'firebase') ? 6 : 4;
                for ($i = 0; $i < $digitCount; $i++): 
                ?>
                    <input type="text" class="otp-input-box" maxlength="1" pattern="[0-9]*" inputmode="numeric">
                <?php endfor; ?>
            </div>

            <div class="otp-error" id="otpError">Invalid OTP. Please try again.</div>
            <div class="otp-success" id="otpSuccess"><i class="bi bi-check-circle-fill me-1"></i> OTP Verified! Booking your ride...</div>

            <!-- Invisible reCAPTCHA container for Firebase Phone Auth -->
            <div id="recaptcha-container"></div>

            <div class="otp-actions">
                <button type="button" class="btn-verify" id="otpVerifyBtn">Verify & Confirm</button>
                <button type="button" class="btn-cancel" id="otpCancelBtn">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <?php if (defined('SMS_PROVIDER') && SMS_PROVIDER === 'firebase'): ?>
        <!-- Firebase Web SDK Compat v10 -->
        <script src="https://www.gstatic.com/firebasejs/10.8.0/firebase-app-compat.js"></script>
        <script src="https://www.gstatic.com/firebasejs/10.8.0/firebase-auth-compat.js"></script>
        <script>
            const firebaseConfig = {
                apiKey: "<?php echo defined('FIREBASE_API_KEY') ? FIREBASE_API_KEY : ''; ?>",
                authDomain: "<?php echo defined('FIREBASE_AUTH_DOMAIN') ? FIREBASE_AUTH_DOMAIN : ''; ?>",
                projectId: "<?php echo defined('FIREBASE_PROJECT_ID') ? FIREBASE_PROJECT_ID : ''; ?>",
                storageBucket: "<?php echo defined('FIREBASE_STORAGE_BUCKET') ? FIREBASE_STORAGE_BUCKET : ''; ?>",
                messagingSenderId: "<?php echo defined('FIREBASE_MESSAGING_SENDER_ID') ? FIREBASE_MESSAGING_SENDER_ID : ''; ?>",
                appId: "<?php echo defined('FIREBASE_APP_ID') ? FIREBASE_APP_ID : ''; ?>"
            };
            firebase.initializeApp(firebaseConfig);
        </script>
    <?php endif; ?>

    <script>
        // ===== DESKTOP <-> MOBILE VIEW SWITCHER LOGIC =====
        function toggleSimulatedView(mode) {
            const swBtnApp = document.getElementById('sw-btn-app');
            const swBtnWeb = document.getElementById('sw-btn-web');
            const floatingBtn = document.getElementById('floating-desktop-btn');
            
            if (mode === 'app') {
                document.body.classList.add('mode-app-view');
                if (floatingBtn) floatingBtn.style.display = 'block';
                if (swBtnApp) swBtnApp.classList.add('active');
                if (swBtnWeb) swBtnWeb.classList.remove('active');
                localStorage.setItem('antiGravViewMode', 'app');
            } else {
                document.body.classList.remove('mode-app-view');
                if (floatingBtn) floatingBtn.style.display = 'none';
                if (swBtnApp) swBtnApp.classList.remove('active');
                if (swBtnWeb) swBtnWeb.classList.add('active');
                localStorage.setItem('antiGravViewMode', 'desktop');
            }
        }

        function setViewModeStatic(mode) {
            toggleSimulatedView(mode);
        }

        // On Load, check localStorage
        window.addEventListener('DOMContentLoaded', () => {
            // Auto switch to app view if screen is mobile size, otherwise force desktop
            if (window.innerWidth <= 992) {
                toggleSimulatedView('app');
            } else {
                toggleSimulatedView('desktop');
            }

            // Auto-strip spaces from phone input fields as user types
            const dPhoneInput = document.getElementById('d-phone');
            const mPhoneInput = document.getElementById('m-phone');
            
            if (dPhoneInput) {
                dPhoneInput.addEventListener('input', () => {
                    dPhoneInput.value = dPhoneInput.value.replace(/\s+/g, '');
                });
            }
            if (mPhoneInput) {
                mPhoneInput.addEventListener('input', () => {
                    mPhoneInput.value = mPhoneInput.value.replace(/\s+/g, '');
                });
            }

            // ===== HASH ANCHOR SCROLL (handles URL like index.php#book-sect) =====
            function scrollToHash(hash) {
                if (!hash) return;
                const target = document.querySelector(hash);
                if (target) {
                    // Small delay ensures layout is fully painted
                    setTimeout(() => {
                        const navbarHeight = 80;
                        const targetTop = target.getBoundingClientRect().top + window.scrollY - navbarHeight;
                        window.scrollTo({ top: targetTop, behavior: 'smooth' });
                    }, 150);
                }
            }

            // Scroll on initial load if URL has a hash
            if (window.location.hash) {
                scrollToHash(window.location.hash);
            }

            // Intercept all anchor clicks with hash links for smooth offset scroll
            document.querySelectorAll('a[href^="#"]').forEach(link => {
                link.addEventListener('click', function(e) {
                    const hash = this.getAttribute('href');
                    if (hash && hash !== '#') {
                        const target = document.querySelector(hash);
                        if (target) {
                            e.preventDefault();
                            const navbarHeight = 80;
                            const targetTop = target.getBoundingClientRect().top + window.scrollY - navbarHeight;
                            window.scrollTo({ top: targetTop, behavior: 'smooth' });
                            // Update URL hash without triggering jump
                            history.pushState(null, '', hash);
                        }
                    }
                });
            });
        });

        // ===== MOBILE APP INTERNAL TAB SWITCHER =====
        function switchAppTab(tabId) {
            // Remove active classes
            document.querySelectorAll('.app-screen').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.app-tab-btn').forEach(el => el.classList.remove('active'));

            // Set active target screen
            const targetScreen = document.getElementById('screen-' + tabId);
            if (targetScreen) targetScreen.classList.add('active');

            // Set active target button
            const targetTab = document.getElementById('tab-' + tabId);
            if (targetTab) targetTab.classList.add('active');

            // Scroll app contents to top
            const viewport = document.querySelector('.app-screens-viewport');
            if (viewport) viewport.scrollTop = 0;
        }

        // ===== CLIENT FORM VALIDATION (BOTH FORMS) =====
        function validateForm(formId, fields) {
            document.getElementById(formId).addEventListener('submit', function(e) {
                e.preventDefault(); // Always prevent form submission first to verify OTP
                let valid = true;
                
                fields.forEach(field => {
                    const el = document.getElementById(field);
                    if (!el.value || !el.value.trim()) {
                        el.classList.add('is-invalid');
                        valid = false;
                    } else {
                        el.classList.remove('is-invalid');
                    }
                });



                // Check Phone formatting
                const phoneField = fields.find(f => f.includes('phone'));
                if (phoneField) {
                    const el = document.getElementById(phoneField);
                    if (el.value && el.value.trim().length < 7) {
                        el.classList.add('is-invalid');
                        valid = false;
                    }
                }

                // Pickup and Dropoff should be different
                const pickupField = fields.find(f => f.includes('pickup'));
                const dropField = fields.find(f => f.includes('drop'));
                if (pickupField && dropField) {
                    const pickup = document.getElementById(pickupField);
                    const drop = document.getElementById(dropField);
                    if (pickup.value && drop.value && pickup.value === drop.value) {
                        drop.classList.add('is-invalid');
                        valid = false;
                    }
                }

                if (valid) {
                    // Bypass OTP and submit directly
                    document.getElementById(formId).submit();
                }
            });

            // Clear errors on change/input
            fields.forEach(field => {
                const el = document.getElementById(field);
                el.addEventListener('change', () => el.classList.remove('is-invalid'));
                el.addEventListener('input', () => el.classList.remove('is-invalid'));
            });
        }

        // ===== REAL OTP FLOW JS =====
        let activeFormId = null;
        const otpInputs = document.querySelectorAll('.otp-input-box');
        const otpModal = document.getElementById('otpModal');
        const otpError = document.getElementById('otpError');
        const otpSuccess = document.getElementById('otpSuccess');
        const otpVerifyBtn = document.getElementById('otpVerifyBtn');
        const otpCancelBtn = document.getElementById('otpCancelBtn');
        const demoOtpSpan = document.getElementById('demo-otp-val');

        function startOtpFlow(formId) {
            activeFormId = formId;
            // Hardcode phoneVal to test account for testing bypass
            const phoneVal = '+916382283246';

            // Reset modal state
            otpInputs.forEach(input => {
                input.value = '';
                input.disabled = true; // disable during network request
            });
            otpError.style.display = 'none';
            otpSuccess.style.display = 'none';
            otpVerifyBtn.disabled = true;

            const otpDesc = document.querySelector('.otp-desc');

            otpDesc.innerHTML = `<span class="spinner-border spinner-border-sm me-2 text-primary" role="status"></span>Sending verification code to your phone...`;

            // Open popup/modal
            otpModal.classList.add('active');

            // Format phone number to E.164 (Using hardcoded test bypass value)
            let cleanPhone = '+916382283246';

            // Check if Firebase is active and initialized
            if (typeof firebase !== 'undefined' && firebase.auth) {
                firebase.auth().settings.appVerificationDisabledForTesting = true;
        
                if (!window.recaptchaVerifier) {
                    window.recaptchaVerifier = new firebase.auth.RecaptchaVerifier('recaptcha-container', {
                        'size': 'invisible',
                        'callback': (response) => {
                            // reCAPTCHA solved
                        }
                    });
                }

                firebase.auth().signInWithPhoneNumber(cleanPhone, window.recaptchaVerifier)
                .then((confirmationResult) => {
                    window.confirmationResult = confirmationResult;
                    otpInputs.forEach(input => input.disabled = false);
                    otpVerifyBtn.disabled = false;
                    otpDesc.textContent = "We sent a 6-digit verification code to " + phoneVal;
                    setTimeout(() => otpInputs[0].focus(), 100);
                })
                .catch((error) => {
                    otpModal.classList.remove('active');
                    alert("Firebase Phone Auth Error: " + error.message + "\n\nNote: If you are accessing this website via a tunnel, make sure the tunnel domain is added to Authorized Domains in your Firebase Console.");
                });
            } else {
                otpModal.classList.remove('active');
                alert("Error: Firebase Client SDK is not initialized. Please configure your Firebase credentials in setup.php to enable Phone Authentication.");
            }
        }

        // Handle OTP digit box interactions
        otpInputs.forEach((input, index) => {
            // Allow only numbers and handle auto-tab to next input
            input.addEventListener('input', (e) => {
                input.value = input.value.replace(/[^0-9]/g, '');
                if (input.value.length === 1 && index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }
            });

            // Handle backspace navigation
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && input.value.length === 0 && index > 0) {
                    otpInputs[index - 1].focus();
                }
            });
        });

        // Verify function
        function verifyOtpAndSubmit() {
            let enteredOtp = '';
            otpInputs.forEach(input => {
                enteredOtp += input.value;
            });

            const expectedLen = (typeof firebase !== 'undefined' && firebase.auth) ? 6 : 4;

            if (enteredOtp.length !== expectedLen) {
                otpError.textContent = "Please enter all " + expectedLen + " digits.";
                otpError.style.display = 'block';
                return;
            }

            const phoneVal = '+916382283246';

            otpError.style.display = 'none';
            otpVerifyBtn.disabled = true;
            otpInputs.forEach(input => input.disabled = true);

            if (window.confirmationResult) {
                // Verify code via Firebase Client SDK
                window.confirmationResult.confirm(enteredOtp)
                .then((result) => {
                    // Fetch JWT token to pass to PHP verification session endpoint
                    result.user.getIdToken().then((idToken) => {
                        const formData = new FormData();
                        formData.append('firebase_token', idToken);
                        formData.append('phone', phoneVal);

                        fetch('verify_otp.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                otpSuccess.style.display = 'block';
                                setTimeout(() => {
                                    const phoneFieldId = (activeFormId === 'desktopBookingForm') ? 'd-phone' : 'm-phone';
                                    const phoneInputEl = document.getElementById(phoneFieldId);
                                    if (phoneInputEl) {
                                        phoneInputEl.value = "+916382283246";
                                    }
                                    document.getElementById(activeFormId).submit();
                                }, 1500);
                            } else {
                                otpError.textContent = data.message || "Failed to establish booking session.";
                                otpError.style.display = 'block';
                                otpInputs.forEach(input => {
                                    input.value = '';
                                    input.disabled = false;
                                });
                                otpVerifyBtn.disabled = false;
                                otpInputs[0].focus();
                            }
                        })
                        .catch(err => {
                            otpError.textContent = "Network error syncing Firebase session.";
                            otpError.style.display = 'block';
                            otpInputs.forEach(input => input.disabled = false);
                            otpVerifyBtn.disabled = false;
                        });
                    });
                })
                .catch((error) => {
                    otpError.textContent = error.message || "Invalid OTP code. Please try again.";
                    otpError.style.display = 'block';
                    otpInputs.forEach(input => {
                        input.value = '';
                        input.disabled = false;
                    });
                    otpVerifyBtn.disabled = false;
                    otpInputs[0].focus();
                });
            } else {
                otpError.textContent = "No active Firebase verification session found. Please request a new code.";
                otpError.style.display = 'block';
                otpInputs.forEach(input => input.disabled = false);
                otpVerifyBtn.disabled = false;
            }
        }

        // Verify CTA Click
        otpVerifyBtn.addEventListener('click', verifyOtpAndSubmit);

        // Allow pressing Enter in input boxes to verify
        otpInputs.forEach(input => {
            input.addEventListener('keyup', (e) => {
                if (e.key === 'Enter') {
                    verifyOtpAndSubmit();
                }
            });
        });

        // Cancel Close Modal
        otpCancelBtn.addEventListener('click', () => {
            otpModal.classList.remove('active');
        });

        // Close when clicking modal backdrop
        otpModal.addEventListener('click', (e) => {
            if (e.target === otpModal) {
                otpModal.classList.remove('active');
            }
        });

        // Initialize validators
        validateForm('desktopBookingForm', ['d-name', 'd-phone', 'd-pickup', 'd-drop']);
        validateForm('mobileBookingForm', ['m-name', 'm-phone', 'm-pickup', 'm-drop']);
    </script>
</body>
</html>
