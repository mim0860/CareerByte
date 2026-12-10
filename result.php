<?php
session_start();
include "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION["user_id"];
$userName = htmlspecialchars($_SESSION["user_name"] ?? "Student", ENT_QUOTES, "UTF-8");
$attempt_id = isset($_GET["attempt_id"]) ? (int)$_GET["attempt_id"] : 0;

$single_attempt = null;
$all_attempts = [];

if ($attempt_id > 0) {
    // নির্দিষ্ট একটি পরীক্ষার রেজাল্ট দেখাবে
    $stmt = mysqli_prepare(
        $conn,
        "SELECT a.*, s.skill_name
         FROM assessment_attempts a
         JOIN skills s ON a.skill_id = s.id
         WHERE a.id = ? AND a.user_id = ?"
    );
    mysqli_stmt_bind_param($stmt, "ii", $attempt_id, $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $single_attempt = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

// ইউজারের সব পরীক্ষার হিস্ট্রি নিয়ে আসা হচ্ছে
$history_stmt = mysqli_prepare(
    $conn,
    "SELECT a.*, s.skill_name
     FROM assessment_attempts a
     JOIN skills s ON a.skill_id = s.id
     WHERE a.user_id = ?
     ORDER BY a.id DESC"
);
mysqli_stmt_bind_param($history_stmt, "i", $user_id);
mysqli_stmt_execute($history_stmt);
$history_res = mysqli_stmt_get_result($history_stmt);
while ($row = mysqli_fetch_assoc($history_res)) {
    $all_attempts[] = $row;
}
mysqli_stmt_close($history_stmt);

function getLevelInfo($score) {
    if ($score >= 70) {
        return [
            "level" => "Strong",
            "badge_class" => "badge-strong",
            "message" => "Great job! You have a solid understanding of this skill."
        ];
    } elseif ($score >= 40) {
        return [
            "level" => "Moderate",
            "badge_class" => "badge-moderate",
            "message" => "Good effort! You can reach the next level with a bit more practice."
        ];
    } else {
        return [
            "level" => "Needs Improvement",
            "badge_class" => "badge-low",
            "message" => "Keep learning! Explore the skill resources and try again."
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>CareerByte | Assessment Results</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'><rect width='64' height='64' rx='16' fill='%231C1638'/><circle cx='28' cy='22' r='6' fill='%238B5CF6'/><path d='M16 32L28 48L40 32L28 38Z' fill='%237C3AED'/><path d='M44 12L46.5 18.5L53 21L46.5 23.5L44 30L41.5 23.5L35 21L41.5 18.5Z' fill='%23FBBF24'/></svg>">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | My Results</title>
    <link rel="stylesheet" href="assets/css/dashboard.css?v=5">
    <style>
        /* Result Page Specific Styles matching Soft Lavender Theme */
        .single-result-card {
            background: #FFFFFF;
            border: 1px solid #E6E1F5;
            border-radius: 20px;
            padding: 36px;
            text-align: center;
            margin-bottom: 35px;
            box-shadow: 0 8px 24px rgba(109, 40, 217, 0.08);
        }

        .result-skill-tag {
            display: inline-block;
            background: #EDE9FE;
            color: #6D28D9;
            font-weight: 700;
            font-size: 13px;
            padding: 6px 16px;
            border-radius: 20px;
            margin-bottom: 14px;
        }

        .single-result-card h2 {
            font-size: 26px;
            color: #1E193B;
            margin-bottom: 10px;
        }

        .big-score {
            font-size: 56px;
            font-weight: 800;
            color: #6828E0;
            margin: 18px 0 10px;
            line-height: 1;
        }

        .answer-stat {
            font-size: 15px;
            font-weight: 600;
            color: #6E688A;
            margin-bottom: 18px;
        }

        .level-badge {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .badge-strong {
            background: #DCFCE7;
            color: #15803D;
        }

        .badge-moderate {
            background: #FEF3C7;
            color: #B45309;
        }

        .badge-low {
            background: #FEE2E2;
            color: #B91C1C;
        }

        .result-msg {
            max-width: 500px;
            margin: 0 auto 24px;
            font-size: 14.5px;
            color: #6E688A;
            line-height: 1.6;
        }

        .action-row {
            display: flex;
            justify-content: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .outline-btn {
            display: inline-block;
            border: 1.5px solid #6D28D9;
            color: #6D28D9;
            padding: 12px 22px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 700;
            transition: 0.25s ease;
        }

        .outline-btn:hover {
            background: #EDE9FE;
        }

        /* History Table Card */
        .history-card {
            background: #FFFFFF;
            border: 1px solid #E6E1F5;
            border-radius: 18px;
            padding: 26px;
            box-shadow: 0 4px 14px rgba(30, 25, 59, 0.04);
            overflow-x: auto;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .history-table th {
            padding: 14px 16px;
            font-size: 12.5px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #6E688A;
            border-bottom: 1.5px solid #EDE9FE;
        }

        .history-table td {
            padding: 16px;
            font-size: 14.5px;
            color: #1E193B;
            border-bottom: 1px solid #F4F2FA;
        }

        .history-table tr:last-child td {
            border-bottom: none;
        }

        .history-table tr:hover td {
            background: #FAF9FE;
        }

        .score-pill {
            font-weight: 700;
            color: #6828E0;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6E688A;
        }

        .empty-state h3 {
            color: #1E193B;
            margin-bottom: 8px;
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
            <a href="assessment.php" class="menu-item">
                <span>▤</span> Assessment
            </a>
            <a href="result.php" class="menu-item active">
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
            <span class="page-tag">Assessment Results & History</span>
            <div class="profile">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($userName, 0, 1)); ?>
                </div>
                <span><?php echo $userName; ?></span>
            </div>
        </div>

        <?php if ($single_attempt): 
            $score = (float)$single_attempt["score"];
            $info = getLevelInfo($score);
        ?>
            <!-- নির্দিষ্ট পরীক্ষার বিস্তারিত রেজাল্ট কার্ড -->
            <div class="single-result-card">
                <span class="result-skill-tag">
                    <?php echo htmlspecialchars($single_attempt["skill_name"]); ?>
                </span>
                <h2>Assessment Completed!</h2>

                <div class="big-score"><?php echo $score; ?>%</div>

                <p class="answer-stat">
                    Correct Answers: <?php echo (int)$single_attempt["correct_answers"]; ?> / <?php echo (int)$single_attempt["total_questions"]; ?>
                </p>

                <div class="level-badge <?php echo $info['badge_class']; ?>">
                    <?php echo $info["level"]; ?>
                </div>

                <p class="result-msg"><?php echo $info["message"]; ?></p>

                <div class="action-row">
                    <a href="assessment.php" class="secondary-btn">Try Another Skill →</a>
                    <a href="dashboard.php" class="outline-btn">Back to Dashboard</a>
                </div>
            </div>
        <?php endif; ?>

        <!-- সব পরীক্ষার হিস্ট্রি তালিকা -->
        <section class="section">
            <div class="section-heading">
                <h2>Your Assessment History</h2>
                <p>All your past skill test scores in one place.</p>
            </div>

            <div class="history-card">
                <?php if (count($all_attempts) > 0): ?>
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Skill Name</th>
                                <th>Correct</th>
                                <th>Score</th>
                                <th>Performance</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_attempts as $index => $row): 
                                $rowScore = (float)$row["score"];
                                $rowInfo = getLevelInfo($rowScore);
                            ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row["skill_name"]); ?></strong></td>
                                    <td><?php echo (int)$row["correct_answers"] . " / " . (int)$row["total_questions"]; ?></td>
                                    <td><span class="score-pill"><?php echo $rowScore; ?>%</span></td>
                                    <td>
                                        <span class="level-badge <?php echo $rowInfo['badge_class']; ?>" style="margin:0; padding: 5px 14px; font-size: 12.5px;">
                                            <?php echo $rowInfo["level"]; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="result.php?attempt_id=<?php echo (int)$row['id']; ?>" class="card-link">View Details →</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>No Assessments Taken Yet</h3>
                        <p style="margin-bottom: 18px;">Take your first skill assessment to see your score and progress here.</p>
                        <a href="assessment.php" class="secondary-btn">Start First Assessment →</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <footer>
            © 2026 CareerByte. All rights reserved.
        </footer>

    </main>

</div>

</body>
</html>