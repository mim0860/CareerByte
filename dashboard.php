<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists("config/db.php")) {
    include "config/db.php";
} else {
    include "db.php";
}

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION["user_id"];
$userName = htmlspecialchars(
    $_SESSION["user_name"] ?? "Student",
    ENT_QUOTES,
    "UTF-8"
);

// ডেটাবেস থেকে সব স্কিল এবং ইউজারের সর্বোচ্চ স্কোর নিয়ে আসা হচ্ছে
$sql = "SELECT s.id, s.skill_name, COALESCE(MAX(a.score), 0) AS best_score
        FROM skills s
        LEFT JOIN assessment_attempts a 
            ON s.id = a.skill_id AND a.user_id = ?
        GROUP BY s.id, s.skill_name
        ORDER BY s.id ASC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$ringColors = [
    "#6D28D9", "#7C3AED", "#8B5CF6", "#A78BFA",
    "#F59E0B", "#10B981", "#3B82F6", "#EC4899"
];

$courses = [];
$totalScore = 0;
$topSkill = "None yet";
$highestScore = 0;
$index = 0;

while ($row = mysqli_fetch_assoc($res)) {
    $score = round((float)$row["best_score"]);
    $courses[] = [
        "name"    => $row["skill_name"],
        "percent" => $score,
        "color"   => $ringColors[$index % count($ringColors)]
    ];
    $totalScore += $score;
    if ($score > $highestScore) {
        $highestScore = $score;
        $topSkill = $row["skill_name"];
    }
    $index++;
}
mysqli_stmt_close($stmt);

// মোট পরীক্ষার সংখ্যা ও গড় স্কোর (Career Readiness) হিসাব
$courseCount = count($courses);
$readiness = $courseCount > 0 ? round($totalScore / $courseCount) : 0;

$attemptQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM assessment_attempts WHERE user_id = $user_id");
$attemptRow = mysqli_fetch_assoc($attemptQuery);
$totalTests = (int)($attemptRow["total"] ?? 0);

// SVG বৃত্তের পরিধি (r = 40 হলে 2 * pi * 40 = 251.32)
$circumference = 251.32;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | Student Dashboard</title>
    <!-- Admin Dashboard-এর হুবহু একই ব্র্যান্ড আইকন -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Ccircle cx='16' cy='14' r='4.5' fill='%238B5CF6'/%3E%3Cpath d='M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z' fill='%236D28D9'/%3E%3Cpath d='M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z' fill='%23FBBF24'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=8">
</head>
<body>

<div class="dashboard-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="logo">
            <div class="logo-icon">
                <svg width="36" height="36" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="16" cy="14" r="4.5" fill="#8B5CF6"/>
                    <path d="M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z" fill="url(#logoGrad)"/>
                    <path d="M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z" fill="#FBBF24"/>
                    <defs>
                        <linearGradient id="logoGrad" x1="7" y1="16" x2="25" y2="34" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#8B5CF6"/>
                            <stop offset="1" stop-color="#6D28D9"/>
                        </linearGradient>
                    </defs>
                </svg>
            </div>
            <h2>
                <span class="brand-career">Career</span><span class="brand-byte">Byte</span>
            </h2>
        </div>

        <p class="menu-title">MAIN MENU</p>

        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item active">
                <span>⊞</span> Dashboard
            </a>
            <a href="skills.php" class="menu-item">
                <span>◈</span> Explore Skills
            </a>
            <a href="assessment.php" class="menu-item">
                <span>▤</span> Assessment
            </a>
            <a href="result.php" class="menu-item">
                <span>▥</span> My Results
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="index.php" class="menu-item">
                <span>⌂</span> Home
            </a>
            <a href="logout.php" class="menu-item logout">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <div class="mini-header">
            <span class="page-tag">Student Overview</span>
            <div class="profile">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($userName, 0, 1)); ?>
                </div>
                <span><?php echo $userName; ?></span>
            </div>
        </div>


        <!-- BENTO HERO GRID -->
        <section class="bento-grid">

            <div class="bento-hero">
                <p class="bento-welcome">Welcome back, <?php echo $userName; ?></p>
                <h1>Your next big step is one test away</h1>
                <a href="assessment.php" class="bento-btn">Take assessment</a>
            </div>

            <div class="bento-right">

                <div class="bento-gold">
                    <span class="bento-gold-label">Career readiness</span>
                    <div class="bento-gold-value"><?php echo $readiness; ?>%</div>
                </div>

                <div class="bento-sub-grid">
                    <div class="bento-mini">
                        <span class="bento-mini-label">Tests Taken</span>
                        <div class="bento-mini-value"><?php echo $totalTests; ?></div>
                    </div>

                    <div class="bento-mini">
                        <span class="bento-mini-label">Top skill</span>
                        <div class="bento-mini-value" style="font-size: 20px;"><?php echo htmlspecialchars($topSkill); ?></div>
                    </div>
                </div>

            </div>

        </section>


        <!-- ALL 8 COURSE PROGRESS RINGS -->
        <section class="section">
            <div class="section-heading">
                <h2>Course Skill Progress (All <?php echo $courseCount; ?> Tracks)</h2>
                <p>Your best assessment score across every technology track.</p>
            </div>

            <div class="rings-card">
                <div class="rings-grid-8">
                    <?php foreach ($courses as $course): 
                        $offset = $circumference - ($course["percent"] / 100) * $circumference;
                    ?>
                        <div class="ring-item">
                            <div class="ring-wrapper">
                                <svg class="progress-ring" width="104" height="104" viewBox="0 0 104 104">
                                    <circle class="ring-track" cx="52" cy="52" r="40" />
                                    <circle 
                                        class="ring-fill" 
                                        cx="52" 
                                        cy="52" 
                                        r="40" 
                                        style="stroke: <?php echo $course['color']; ?>; stroke-dasharray: <?php echo $circumference; ?>; stroke-dashoffset: <?php echo $offset; ?>;"
                                    />
                                </svg>
                                <span class="ring-percent"><?php echo $course["percent"]; ?>%</span>
                            </div>
                            <p class="ring-label"><?php echo htmlspecialchars($course["name"]); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>


        <!-- QUICK ACCESS -->
        <section class="section">

            <div class="section-heading">
                <h2>Explore Your Learning Space</h2>
                <p>Choose where you want to start.</p>
            </div>

            <div class="feature-grid">

                <a href="skills.php" class="feature-card">
                    <div class="feature-icon purple">◈</div>
                    <h3>Explore Skills</h3>
                    <p>View learning roadmaps, core topics, and study guides for each language.</p>
                    <span class="card-link">Explore Roadmap →</span>
                </a>

                <a href="assessment.php" class="feature-card">
                    <div class="feature-icon gold">▤</div>
                    <h3>Skill Assessment</h3>
                    <p>Take timed MCQ tests to benchmark your coding knowledge.</p>
                    <span class="card-link">Start Assessment →</span>
                </a>

                <a href="result.php" class="feature-card">
                    <div class="feature-icon indigo">▥</div>
                    <h3>My Results</h3>
                    <p>Review your assessment history and track your progress over time.</p>
                    <span class="card-link">View Results →</span>
                </a>

            </div>

        </section>


        <footer>
            © 2026 CareerByte. All rights reserved.
        </footer>

    </main>

</div>
<?php include "ai_widget.php"; ?>
</body>
</html>