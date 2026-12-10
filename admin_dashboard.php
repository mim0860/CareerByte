<?php
session_start();
include "config/db.php";

if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Admin Logout
if (isset($_GET["logout"])) {
    unset($_SESSION["admin_logged_in"]);
    unset($_SESSION["admin_name"]);
    header("Location: admin_login.php");
    exit();
}

$tab = $_GET["tab"] ?? "overview";
$flashMsg = "";
$flashType = "success";

// 1. নতুন প্রশ্ন যোগ করা (Add Question)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_question"])) {
    $skill_id = (int)($_POST["skill_id"] ?? 0);
    $q_text   = trim($_POST["question_text"] ?? "");
    $opt_a    = trim($_POST["option_a"] ?? "");
    $opt_b    = trim($_POST["option_b"] ?? "");
    $opt_c    = trim($_POST["option_c"] ?? "");
    $opt_d    = trim($_POST["option_d"] ?? "");
    $correct  = trim($_POST["correct_option"] ?? "");

    if ($skill_id > 0 && $q_text !== "" && $opt_a !== "" && $opt_b !== "" && $opt_c !== "" && $opt_d !== "" && in_array($correct, ["A", "B", "C", "D"])) {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO questions (skill_id, question_type, question_text, option_a, option_b, option_c, option_d, correct_option)
             VALUES (?, 'assessment', ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "issssss", $skill_id, $q_text, $opt_a, $opt_b, $opt_c, $opt_d, $correct);
        if (mysqli_stmt_execute($stmt)) {
            $flashMsg = "New MCQ question added successfully!";
            $tab = "questions";
        } else {
            $flashMsg = "Failed to add question.";
            $flashType = "error";
        }
        mysqli_stmt_close($stmt);
    } else {
        $flashMsg = "Please fill in all fields properly.";
        $flashType = "error";
    }
}

// 2. প্রশ্ন ডিলিট করা (Delete Question)
if (isset($_GET["delete_q"])) {
    $del_id = (int)$_GET["delete_q"];
    if ($del_id > 0) {
        mysqli_query($conn, "DELETE FROM questions WHERE id = $del_id");
        $flashMsg = "Question deleted successfully.";
        $tab = "questions";
    }
}

// 3. Stats সংগ্রহ
$totalUsers    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users"))["c"] ?? 0;
$totalSkills   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM skills"))["c"] ?? 0;
$totalQuestions= mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM questions"))["c"] ?? 0;
$totalAttempts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM assessment_attempts"))["c"] ?? 0;

$skillsList = mysqli_query($conn, "SELECT * FROM skills ORDER BY id ASC");
$allQuestions = mysqli_query(
    $conn,
    "SELECT q.*, s.skill_name 
     FROM questions q 
     JOIN skills s ON q.skill_id = s.id 
     ORDER BY q.id DESC"
);
$allStudents = mysqli_query(
    $conn,
    "SELECT u.id, u.name, u.email, 
            COUNT(a.id) AS tests_taken, 
            COALESCE(ROUND(AVG(a.score)), 0) AS avg_score
     FROM users u
     LEFT JOIN assessment_attempts a ON u.id = a.user_id
     GROUP BY u.id, u.name, u.email
     ORDER BY u.id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>CareerByte | Admin Panel</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'><rect width='64' height='64' rx='16' fill='%231C1638'/><circle cx='28' cy='22' r='6' fill='%238B5CF6'/><path d='M16 32L28 48L40 32L28 38Z' fill='%237C3AED'/><path d='M44 12L46.5 18.5L53 21L46.5 23.5L44 30L41.5 23.5L35 21L41.5 18.5Z' fill='%23FBBF24'/></svg>">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | Admin Dashboard</title>
    <link rel="stylesheet" href="assets/css/dashboard.css?v=8">
    <style>
        .admin-badge {
            background: #F6BC18;
            color: #2B1C00;
            font-size: 11px;
            font-weight: 800;
            padding: 3px 9px;
            border-radius: 6px;
            margin-left: 6px;
        }
        .stats-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }
        .stat-box {
            background: #FFFFFF;
            border: 1px solid #E6E1F5;
            border-radius: 16px;
            padding: 22px 24px;
            box-shadow: 0 4px 14px rgba(30, 25, 59, 0.04);
        }
        .stat-box span {
            font-size: 13px;
            font-weight: 600;
            color: #6E688A;
        }
        .stat-box h2 {
            font-size: 32px;
            color: #1E193B;
            margin-top: 6px;
        }
        .panel-card {
            background: #FFFFFF;
            border: 1px solid #E6E1F5;
            border-radius: 18px;
            padding: 26px;
            margin-bottom: 26px;
            box-shadow: 0 4px 14px rgba(30, 25, 59, 0.04);
            overflow-x: auto;
        }
        .panel-card h3 {
            font-size: 18px;
            color: #1E193B;
            margin-bottom: 18px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .full-col { grid-column: 1 / -1; }
        .form-control {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #DDD6FE;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
        }
        .form-control:focus { border-color: #6D28D9; }
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .admin-table th {
            padding: 12px 14px;
            font-size: 12px;
            text-transform: uppercase;
            color: #6E688A;
            border-bottom: 1.5px solid #EDE9FE;
        }
        .admin-table td {
            padding: 14px;
            font-size: 14px;
            border-bottom: 1px solid #F4F2FA;
            color: #1E193B;
        }
        .del-btn {
            background: #FEE2E2;
            color: #B91C1C;
            padding: 6px 12px;
            border-radius: 7px;
            font-size: 12.5px;
            font-weight: 700;
        }
        .del-btn:hover { background: #FECACA; }
        .alert-msg {
            padding: 13px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 14px;
        }
        .alert-success { background: #DCFCE7; color: #15803D; }
        .alert-error { background: #FEE2E2; color: #B91C1C; }
        @media (max-width: 900px) {
            .stats-4, .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="dashboard-container">

    <!-- ADMIN SIDEBAR -->
    <aside class="sidebar">
        <div class="logo">
            <div class="logo-icon">
                <svg width="34" height="34" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="16" cy="14" r="4.5" fill="#8B5CF6"/>
                    <path d="M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z" fill="#7C3AED"/>
                    <path d="M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z" fill="#FBBF24"/>
                </svg>
            </div>
            <h2>
                <span class="brand-career">Career</span><span class="brand-byte">Byte</span>
                <span class="admin-badge">ADMIN</span>
            </h2>
        </div>

        <p class="menu-title">ADMIN CONTROLS</p>

        <nav class="sidebar-menu">
            <a href="admin_dashboard.php?tab=overview" class="menu-item <?php echo $tab === 'overview' ? 'active' : ''; ?>">
                <span>⊞</span> Overview
            </a>
            <a href="admin_dashboard.php?tab=questions" class="menu-item <?php echo $tab === 'questions' ? 'active' : ''; ?>">
                <span>▤</span> Manage Questions
            </a>
            <a href="admin_dashboard.php?tab=students" class="menu-item <?php echo $tab === 'students' ? 'active' : ''; ?>">
                <span>◈</span> Students & Scores
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="index.php" class="menu-item">
                <span>⌂</span> View Site
            </a>
            <a href="admin_dashboard.php?logout=1" class="menu-item logout">
                <span>↪</span> Logout
            </a>
        </div>
    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <div class="mini-header">
            <span class="page-tag">Admin Management Console</span>
            <div class="profile">
                <div class="profile-avatar">A</div>
                <span>Super Admin</span>
            </div>
        </div>

        <?php if ($flashMsg !== ""): ?>
            <div class="alert-msg <?php echo $flashType === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?php echo htmlspecialchars($flashMsg); ?>
            </div>
        <?php endif; ?>

        <!-- STATS CARDS -->
        <div class="stats-4">
            <div class="stat-box">
                <span>Registered Students</span>
                <h2><?php echo $totalUsers; ?></h2>
            </div>
            <div class="stat-box">
                <span>Skill Tracks</span>
                <h2><?php echo $totalSkills; ?></h2>
            </div>
            <div class="stat-box">
                <span>Total MCQ Questions</span>
                <h2><?php echo $totalQuestions; ?></h2>
            </div>
            <div class="stat-box">
                <span>Tests Submitted</span>
                <h2><?php echo $totalAttempts; ?></h2>
            </div>
        </div>

        <?php if ($tab === "overview" || $tab === "questions"): ?>
            <!-- ADD NEW QUESTION FORM -->
            <div class="panel-card">
                <h3>+ Add New Assessment Question</h3>
                <form method="POST" action="admin_dashboard.php?tab=questions">
                    <div class="form-grid">
                        <div>
                            <select name="skill_id" class="form-control" required>
                                <option value="">-- Select Skill Track --</option>
                                <?php 
                                mysqli_data_seek($skillsList, 0);
                                while ($s = mysqli_fetch_assoc($skillsList)): 
                                ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['skill_name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div>
                            <select name="correct_option" class="form-control" required>
                                <option value="">-- Correct Answer --</option>
                                <option value="A">Option A</option>
                                <option value="B">Option B</option>
                                <option value="C">Option C</option>
                                <option value="D">Option D</option>
                            </select>
                        </div>

                        <div class="full-col">
                            <input type="text" name="question_text" class="form-control" placeholder="Write the question here..." required>
                        </div>

                        <input type="text" name="option_a" class="form-control" placeholder="Option A" required>
                        <input type="text" name="option_b" class="form-control" placeholder="Option B" required>
                        <input type="text" name="option_c" class="form-control" placeholder="Option C" required>
                        <input type="text" name="option_d" class="form-control" placeholder="Option D" required>

                        <div class="full-col">
                            <button type="submit" name="add_question" class="secondary-btn" style="border:none; cursor:pointer;">
                                Save Question to Database →
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- QUESTIONS LIST TABLE -->
            <div class="panel-card">
                <h3>All Assessment Questions</h3>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Skill</th>
                            <th>Question</th>
                            <th>Answer</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($q = mysqli_fetch_assoc($allQuestions)): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($q["skill_name"]); ?></strong></td>
                                <td><?php echo htmlspecialchars($q["question_text"]); ?></td>
                                <td><strong style="color:#6D28D9;"><?php echo htmlspecialchars($q["correct_option"]); ?></strong></td>
                                <td>
                                    <a href="admin_dashboard.php?delete_q=<?php echo (int)$q['id']; ?>" class="del-btn" onclick="return confirm('Delete this question?');">
                                        Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($tab === "overview" || $tab === "students"): ?>
            <!-- STUDENTS LIST TABLE -->
            <div class="panel-card">
                <h3>Registered Students & Performance</h3>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Tests Taken</th>
                            <th>Average Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($st = mysqli_fetch_assoc($allStudents)): ?>
                            <tr>
                                <td>#<?php echo (int)$st["id"]; ?></td>
                                <td><strong><?php echo htmlspecialchars($st["name"]); ?></strong></td>
                                <td><?php echo htmlspecialchars($st["email"]); ?></td>
                                <td><?php echo (int)$st["tests_taken"]; ?></td>
                                <td><strong style="color:#6D28D9;"><?php echo (int)$st["avg_score"]; ?>%</strong></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <footer>
            © 2026 CareerByte Admin Console. All rights reserved.
        </footer>

    </main>

</div>

</body>
</html>