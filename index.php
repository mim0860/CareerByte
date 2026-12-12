<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isLoggedIn = isset($_SESSION["user_id"]);
$isAdmin = isset($_SESSION["admin_logged_in"]) && $_SESSION["admin_logged_in"] === true;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    
<title>CareerByte | Student Dashboard</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Ccircle cx='16' cy='14' r='4.5' fill='%238B5CF6'/%3E%3Cpath d='M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z' fill='%236D28D9'/%3E%3Cpath d='M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z' fill='%23FBBF24'/%3E%3C/svg%3E">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | Discover, Practice & Succeed</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #F4F2FA;
            color: #1E193B;
            line-height: 1.6;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* NAVBAR */
        .navbar {
            background: #1C1638;
            color: #FFFFFF;
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 4px 20px rgba(28, 22, 56, 0.15);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo h2 {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -0.3px;
        }

        .brand-career { color: #FFFFFF; }
        .brand-byte { color: #8B5CF6; }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-login {
            color: #E9D8FD;
            font-size: 14px;
            font-weight: 600;
            padding: 9px 18px;
            border-radius: 9px;
            transition: 0.2s ease;
        }

        .nav-login:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #FFFFFF;
        }

        .nav-cta {
            background: #6D28D9;
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 700;
            padding: 10px 20px;
            border-radius: 10px;
            transition: 0.25s ease;
        }

        .nav-cta:hover {
            background: #7C3AED;
            transform: translateY(-1px);
        }

        /* HERO SECTION */
        .hero {
            background: linear-gradient(135deg, #1C1638 0%, #3B1E78 55%, #6828E0 100%);
            color: #FFFFFF;
            padding: 85px 8% 95px;
            text-align: center;
        }

        .hero-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #FDE68A;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1.5px;
            padding: 7px 16px;
            border-radius: 30px;
            margin-bottom: 22px;
        }

        .hero h1 {
            font-size: 46px;
            font-weight: 800;
            max-width: 780px;
            margin: 0 auto 18px;
            line-height: 1.2;
        }

        .hero p {
            font-size: 17px;
            color: #E9D8FD;
            max-width: 620px;
            margin: 0 auto 34px;
        }

        .hero-buttons {
            display: flex;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .btn-gold {
            background: #F6BC18;
            color: #2B1C00;
            padding: 14px 28px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            transition: 0.25s ease;
            box-shadow: 0 8px 20px rgba(246, 188, 24, 0.28);
        }

        .btn-gold:hover {
            background: #FBBF24;
            transform: translateY(-2px);
        }

        .btn-glass {
            background: rgba(255, 255, 255, 0.12);
            border: 1.5px solid rgba(255, 255, 255, 0.3);
            color: #FFFFFF;
            padding: 14px 28px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            transition: 0.25s ease;
        }

        .btn-glass:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* FEATURES */
        .features {
            padding: 70px 8%;
            max-width: 1250px;
            margin: 0 auto;
        }

        .section-title {
            text-align: center;
            margin-bottom: 45px;
        }

        .section-title h2 {
            font-size: 30px;
            color: #1E193B;
            margin-bottom: 10px;
        }

        .section-title p {
            color: #6E688A;
            font-size: 15px;
        }

        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        .card {
            background: #FFFFFF;
            border: 1px solid #E6E1F5;
            border-radius: 18px;
            padding: 30px;
            box-shadow: 0 6px 18px rgba(30, 25, 59, 0.04);
            transition: 0.25s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            border-color: #C4B5FD;
        }

        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 18px;
        }

        .ic-purple { background: #EDE9FE; color: #6D28D9; }
        .ic-gold { background: #FEF3C7; color: #D97706; }
        .ic-indigo { background: #E0E7FF; color: #4338CA; }

        .card h3 {
            font-size: 19px;
            margin-bottom: 10px;
            color: #1E193B;
        }

        .card p {
            font-size: 14px;
            color: #6E688A;
        }

        /* TRACKS BANNER */
        .tracks-strip {
            background: #FFFFFF;
            border-top: 1px solid #E6E1F5;
            border-bottom: 1px solid #E6E1F5;
            padding: 45px 8%;
            text-align: center;
        }

        .tracks-strip h3 {
            font-size: 18px;
            color: #6E688A;
            margin-bottom: 22px;
        }

        .pills {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .pill {
            background: #F4F2FA;
            border: 1px solid #DDD6FE;
            color: #5B21B6;
            font-weight: 700;
            font-size: 13.5px;
            padding: 9px 18px;
            border-radius: 30px;
        }

        footer {
            text-align: center;
            padding: 28px 20px;
            color: #8E88B0;
            font-size: 13px;
        }

        @media (max-width: 850px) {
            .navbar { padding: 14px 18px; }
            .grid-3 { grid-template-columns: 1fr; }
            .hero h1 { font-size: 34px; }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <a href="index.php" class="logo">
            <svg width="34" height="34" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="16" cy="14" r="4.5" fill="#8B5CF6"/>
                <path d="M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z" fill="#7C3AED"/>
                <path d="M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z" fill="#FBBF24"/>
            </svg>
            <h2><span class="brand-career">Career</span><span class="brand-byte">Byte</span></h2>
        </a>

        <div class="nav-actions">
            <?php if ($isAdmin): ?>
                <a href="admin_dashboard.php" class="nav-cta">Admin Console →</a>
            <?php elseif ($isLoggedIn): ?>
                <a href="dashboard.php" class="nav-cta">Dashboard →</a>
            <?php else: ?>
                <a href="login.php" class="nav-login">Log In</a>
                <a href="register.php" class="nav-cta">Get Started</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <header class="hero">
        <span class="hero-badge">✦ DISCOVER • PRACTICE • SUCCEED</span>
        <h1>Build Your Tech Career with Skill Assessments & Roadmaps</h1>
        <p>
            Test your programming fundamentals, identify your strongest computer science skills, 
            and track your career readiness in one personal learning space.
        </p>

        <div class="hero-buttons">
            <?php if ($isLoggedIn): ?>
                <a href="dashboard.php" class="btn-gold">Open Student Dashboard →</a>
                <a href="assessment.php" class="btn-glass">Take an Assessment</a>
            <?php else: ?>
                <a href="register.php" class="btn-gold">Create Free Account →</a>
                <a href="login.php" class="btn-glass">Login to Continue</a>
            <?php endif; ?>
        </div>
    </header>

    <!-- TRACKS STRIP -->
    <section class="tracks-strip">
        <h3>8 Core Computer Science & Programming Tracks</h3>
        <div class="pills">
            <span class="pill">C Programming</span>
            <span class="pill">C++ Programming</span>
            <span class="pill">Java</span>
            <span class="pill">Python</span>
            <span class="pill">Data Structures</span>
            <span class="pill">Algorithms</span>
            <span class="pill">SQL & Databases</span>
            <span class="pill">HTML & CSS</span>
        </div>
    </section>

    <!-- FEATURES -->
    <section class="features">
        <div class="section-title">
            <h2>How CareerByte Helps You Grow</h2>
            <p>Everything you need to benchmark your skills and plan your next learning milestone.</p>
        </div>

        <div class="grid-3">
            <div class="card">
                <div class="card-icon ic-purple">◈</div>
                <h3>Structured Skill Roadmaps</h3>
                <p>Explore step-by-step study syllabi across 8 core technologies before testing yourself.</p>
            </div>

            <div class="card">
                <div class="card-icon ic-gold">▤</div>
                <h3>Instant Skill Assessments</h3>
                <p>Take focused MCQ tests and receive immediate performance feedback and proficiency levels.</p>
            </div>

            <div class="card">
                <div class="card-icon ic-indigo">▥</div>
                <h3>Visual Progress Tracking</h3>
                <p>Monitor your career readiness score and course-by-course progress rings on your dashboard.</p>
            </div>
        </div>
    </section>

    <footer>
        © 2026 CareerByte. All rights reserved.
    </footer>

</body>
</html>