<?php
session_start();
include "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION["user_id"];
$userName = htmlspecialchars($_SESSION["user_name"] ?? "Student", ENT_QUOTES, "UTF-8");
$skill_id = isset($_GET["skill_id"]) ? (int)$_GET["skill_id"] : 0;

// প্রতিটি স্কিলের প্রশ্ন সংখ্যা ও ইউজারের সর্বোচ্চ স্কোর নিয়ে আসা হচ্ছে
$skills = mysqli_query(
    $conn,
    "SELECT s.id, s.skill_name,
            (SELECT COUNT(*) FROM questions q WHERE q.skill_id = s.id AND q.question_type = 'assessment') AS q_count,
            (SELECT MAX(a.score) FROM assessment_attempts a WHERE a.skill_id = s.id AND a.user_id = $user_id) AS best_score
     FROM skills s
     ORDER BY s.id ASC"
);

$questions = null;
$skill_name = "";

if ($skill_id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM skills WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $skill_id);
    mysqli_stmt_execute($stmt);
    $skill_query = mysqli_stmt_get_result($stmt);

    if ($skill_query && mysqli_num_rows($skill_query) > 0) {
        $skill = mysqli_fetch_assoc($skill_query);
        $skill_name = $skill["skill_name"];

        $q_stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM questions
             WHERE skill_id = ?
             AND question_type = 'assessment'
             ORDER BY id ASC"
        );
        mysqli_stmt_bind_param($q_stmt, "i", $skill_id);
        mysqli_stmt_execute($q_stmt);
        $questions = mysqli_stmt_get_result($q_stmt);
    }
    mysqli_stmt_close($stmt);
}

$badges = [
    1 => ["C", "#DBEAFE", "#1D4ED8"],
    2 => ["C++", "#E0E7FF", "#4338CA"],
    3 => ["Java", "#FEF3C7", "#B45309"],
    4 => ["Py", "#DCFCE7", "#15803D"],
    5 => ["DS", "#F3E8FF", "#7E22CE"],
    6 => ["Algo", "#FCE7F3", "#BE185D"],
    7 => ["SQL", "#CCFBF1", "#0F766E"],
    8 => ["Web", "#FFEDD5", "#C2410C"]
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>CareerByte | Skill Assessment</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'><rect width='64' height='64' rx='16' fill='%231C1638'/><circle cx='28' cy='22' r='6' fill='%238B5CF6'/><path d='M16 32L28 48L40 32L28 38Z' fill='%237C3AED'/><path d='M44 12L46.5 18.5L53 21L46.5 23.5L44 30L41.5 23.5L35 21L41.5 18.5Z' fill='%23FBBF24'/></svg>">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | Skill Assessment</title>
    <link rel="stylesheet" href="assets/css/dashboard.css?v=7">
    <style>
        /* Exam List Row Style (Explore Skills থেকে একদম আলাদা লুক) */
        .exam-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .exam-row {
            background: #FFFFFF;
            border: 1px solid #E6E1F5;
            border-radius: 16px;
            padding: 20px 26px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            transition: 0.25s ease;
            box-shadow: 0 3px 12px rgba(30, 25, 59, 0.03);
        }

        .exam-row:hover {
            border-color: #C4B5FD;
            box-shadow: 0 8px 22px rgba(109, 40, 217, 0.08);
        }

        .exam-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .exam-badge {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 800;
            flex-shrink: 0;
        }

        .exam-info h3 {
            font-size: 17px;
            color: #1E193B;
            margin-bottom: 5px;
        }

        .exam-meta {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 13px;
            color: #6E688A;
        }

        .exam-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .status-tag {
            font-size: 12.5px;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 20px;
        }

        .status-done {
            background: #DCFCE7;
            color: #15803D;
        }

        .status-pending {
            background: #F4F2FA;
            color: #6E688A;
        }

        .start-exam-btn {
            background: #6D28D9;
            color: #FFFFFF;
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 700;
            transition: 0.2s ease;
        }

        .start-exam-btn:hover {
            background: #5B21B6;
        }

        /* Quiz View */
        .quiz-header-bar {
            background: #FFFFFF;
            border: 1px solid #E6E1F5;
            border-radius: 16px;
            padding: 22px 26px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .quiz-header-bar h2 {
            font-size: 22px;
            color: #1E193B;
            margin-bottom: 4px;
        }

        .quiz-header-bar p {
            font-size: 13.5px;
            color: #6E688A;
        }

        .back-link {
            color: #6D28D9;
            font-size: 13.5px;
            font-weight: 700;
            background: #EDE9FE;
            padding: 9px 16px;
            border-radius: 9px;
        }

        .question-card {
            background: #FFFFFF;
            border: 1px solid #E6E1F5;
            border-radius: 16px;
            padding: 26px;
            margin-bottom: 20px;
            box-shadow: 0 4px 14px rgba(30, 25, 59, 0.03);
        }

        .question-card h3 {
            font-size: 17px;
            color: #1E193B;
            margin-bottom: 18px;
            line-height: 1.5;
        }

        .option-label {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 16px;
            margin-bottom: 10px;
            border: 1.5px solid #EDE9FE;
            border-radius: 11px;
            cursor: pointer;
            font-size: 14.5px;
            color: #1E193B;
            transition: 0.2s ease;
        }

        .option-label:hover {
            background: #FAF9FE;
            border-color: #C4B5FD;
        }

        .option-label input[type="radio"] {
            accent-color: #6D28D9;
            width: 17px;
            height: 17px;
            cursor: pointer;
        }

        .submit-quiz-btn {
            background: #6D28D9;
            color: #FFFFFF;
            padding: 14px 28px;
            border: none;
            border-radius: 11px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.25s ease;
            box-shadow: 0 6px 18px rgba(109, 40, 217, 0.25);
        }

        .submit-quiz-btn:hover {
            background: #5B21B6;
            transform: translateY(-2px);
        }
    </style>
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
            <a href="dashboard.php" class="menu-item">
                <span>⊞</span> Dashboard
            </a>
            <a href="skills.php" class="menu-item">
                <span>◈</span> Explore Skills
            </a>
            <a href="assessment.php" class="menu-item active">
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
            <span class="page-tag">Skill Assessment Center</span>
            <div class="profile">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($userName, 0, 1)); ?>
                </div>
                <span><?php echo $userName; ?></span>
            </div>
        </div>

        <?php if ($skill_id == 0 || !$questions): ?>

            <section class="section">
                <div class="section-heading">
                    <h2>Available Skill Assessments</h2>
                    <p>Select an exam below to test your knowledge and update your dashboard progress.</p>
                </div>

                <?php if ($skills && mysqli_num_rows($skills) > 0): ?>
                    <div class="exam-list">
                        <?php while ($row = mysqli_fetch_assoc($skills)): 
                            $id = (int)$row["id"];
                            $badge = $badges[$id] ?? ["CS", "#EDE9FE", "#6D28D9"];
                            $qCount = (int)$row["q_count"];
                            $bestScore = $row["best_score"];
                        ?>
                            <div class="exam-row">
                                <div class="exam-left">
                                    <div class="exam-badge" style="background: <?php echo $badge[1]; ?>; color: <?php echo $badge[2]; ?>;">
                                        <?php echo $badge[0]; ?>
                                    </div>
                                    <div class="exam-info">
                                        <h3><?php echo htmlspecialchars($row["skill_name"]); ?> Assessment</h3>
                                        <div class="exam-meta">
                                            <span>📝 <?php echo $qCount; ?> MCQs</span>
                                            <span>•</span>
                                            <span>⏱️ ~<?php echo max(3, $qCount); ?> Mins</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="exam-right">
                                    <?php if ($bestScore !== null): ?>
                                        <span class="status-tag status-done">Best Score: <?php echo round((float)$bestScore); ?>%</span>
                                    <?php else: ?>
                                        <span class="status-tag status-pending">Not Attempted</span>
                                    <?php endif; ?>

                                    <a href="assessment.php?skill_id=<?php echo $id; ?>" class="start-exam-btn">
                                        <?php echo ($bestScore !== null) ? "Retake Test →" : "Start Test →"; ?>
                                    </a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="rings-card">
                        <p>No assessments found.</p>
                    </div>
                <?php endif; ?>
            </section>

        <?php else: ?>

            <div class="quiz-header-bar">
                <div>
                    <h2><?php echo htmlspecialchars($skill_name); ?> Assessment</h2>
                    <p>Answer all questions below and submit to calculate your score.</p>
                </div>
                <a href="assessment.php" class="back-link">← Back to Exam List</a>
            </div>

            <?php if (mysqli_num_rows($questions) > 0): ?>
                <form action="submit_assessment.php" method="POST">
                    <input type="hidden" name="skill_id" value="<?php echo $skill_id; ?>">

                    <?php
                    $number = 1;
                    while ($q = mysqli_fetch_assoc($questions)):
                        $options = [
                            "A" => $q["option_a"],
                            "B" => $q["option_b"],
                            "C" => $q["option_c"],
                            "D" => $q["option_d"]
                        ];
                    ?>
                        <div class="question-card">
                            <h3>
                                Question <?php echo $number; ?>: <?php echo htmlspecialchars($q["question_text"]); ?>
                            </h3>

                            <?php foreach ($options as $key => $value): ?>
                                <label class="option-label">
                                    <input
                                        type="radio"
                                        name="answers[<?php echo (int)$q["id"]; ?>]"
                                        value="<?php echo $key; ?>"
                                        required
                                    >
                                    <span><strong><?php echo $key; ?>.</strong> <?php echo htmlspecialchars($value); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php
                        $number++;
                    endwhile;
                    ?>

                    <button type="submit" class="submit-quiz-btn">
                        Submit Assessment →
                    </button>
                </form>
            <?php else: ?>
                <div class="rings-card" style="text-align: center;">
                    <p style="margin-bottom: 16px;">No assessment questions available for this skill yet.</p>
                    <a href="assessment.php" class="secondary-btn">Back to Exam List</a>
                </div>
            <?php endif; ?>

        <?php endif; ?>

        <footer style="margin-top: 30px;">
            © 2026 CareerByte. All rights reserved.
        </footer>

    </main>

</div>

</body>
</html>