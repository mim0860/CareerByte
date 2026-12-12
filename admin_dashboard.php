<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists("config/db.php")) {
    require_once "config/db.php";
} else {
    require_once "db.php";
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}

$msg = "";
$err = "";
$page = $_GET['page'] ?? 'overview';

// ১. নতুন MCQ প্রশ্ন যোগ করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    $page           = 'add_question';
    $skill_id       = (int)$_POST['skill_id'];
    $question_text  = trim($_POST['question_text'] ?? '');
    $option_a       = trim($_POST['option_a'] ?? '');
    $option_b       = trim($_POST['option_b'] ?? '');
    $option_c       = trim($_POST['option_c'] ?? '');
    $option_d       = trim($_POST['option_d'] ?? '');
    $correct_option = trim($_POST['correct_option'] ?? '');
    $topic          = trim($_POST['topic'] ?? '');
    $explanation    = trim($_POST['explanation'] ?? '');
    $difficulty     = trim($_POST['difficulty'] ?? 'Beginner');

    $sql = "INSERT INTO questions (skill_id, question_text, option_a, option_b, option_c, option_d, correct_option, topic, explanation, difficulty) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "isssssssss", $skill_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_option, $topic, $explanation, $difficulty);
        if (mysqli_stmt_execute($stmt)) {
            $msg = "New MCQ question added successfully!";
        } else {
            $err = "Error adding question: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}

// ২. নতুন রোডম্যাপ টপিক ও কোড উদাহরণ যোগ করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_roadmap'])) {
    $page         = 'add_roadmap';
    $skill_id     = (int)$_POST['r_skill_id'];
    $title        = trim($_POST['title'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $code_example = trim($_POST['code_example'] ?? '');
    $resource_url = trim($_POST['resource_url'] ?? '');

    $sql = "INSERT INTO roadmap_items (skill_id, title, description, code_example, resource_url) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "issss", $skill_id, $title, $description, $code_example, $resource_url);
        if (mysqli_stmt_execute($stmt)) {
            $msg = "New roadmap topic & code example added successfully!";
        } else {
            $err = "Error adding roadmap: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}

// ৩. নতুন Coding Contest Problem যোগ করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_coding_problem'])) {
    $page              = 'add_coding';
    $skill_id          = (int)$_POST['c_skill_id'];
    $title             = trim($_POST['c_title'] ?? '');
    $difficulty        = trim($_POST['c_difficulty'] ?? 'Easy');
    $problem_statement = trim($_POST['problem_statement'] ?? '');
    $sample_input      = trim($_POST['sample_input'] ?? '');
    $expected_output   = trim($_POST['expected_output'] ?? '');
    $starter_code      = trim($_POST['starter_code'] ?? '');

    $sql = "INSERT INTO coding_problems (skill_id, title, difficulty, problem_statement, sample_input, expected_output, starter_code) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "issssss", $skill_id, $title, $difficulty, $problem_statement, $sample_input, $expected_output, $starter_code);
        if (mysqli_stmt_execute($stmt)) {
            $msg = "New Coding Contest Problem added successfully!";
        } else {
            $err = "Error adding coding problem: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}

function getCount($conn, $query) {
    $res = @mysqli_query($conn, $query);
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        return $row['cnt'] ?? 0;
    }
    return 0;
}

$total_students  = getCount($conn, "SELECT COUNT(*) AS cnt FROM users WHERE role='student'");
$total_questions = getCount($conn, "SELECT COUNT(*) AS cnt FROM questions");
$total_attempts  = getCount($conn, "SELECT COUNT(*) AS cnt FROM assessment_attempts");
$total_roadmaps  = getCount($conn, "SELECT COUNT(*) AS cnt FROM roadmap_items");
$total_coding    = getCount($conn, "SELECT COUNT(*) AS cnt FROM coding_problems");

$skills_list = [];
$skill_names = [];
$skills_res = mysqli_query($conn, "SELECT * FROM skills ORDER BY id ASC");
if ($skills_res) {
    while ($s = mysqli_fetch_assoc($skills_res)) {
        $skills_list[] = $s;
        $skill_names[$s['id']] = $s['name'] ?? $s['title'] ?? $s['skill_name'] ?? ('Skill #' . $s['id']);
    }
}

$users_list = [];
$user_map = [];
$users_res = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC");
if ($users_res) {
    while ($u = mysqli_fetch_assoc($users_res)) {
        $users_list[] = $u;
        $user_map[$u['id']] = [
            'name'  => $u['name'] ?? ('User #' . $u['id']),
            'email' => $u['email'] ?? 'N/A'
        ];
    }
}

$attempts_res = mysqli_query($conn, "SELECT * FROM assessment_attempts ORDER BY id DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | Admin Dashboard</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Ccircle cx='16' cy='14' r='4.5' fill='%238B5CF6'/%3E%3Cpath d='M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z' fill='%236D28D9'/%3E%3Cpath d='M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z' fill='%23FBBF24'/%3E%3C/svg%3E">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f1f5f9; color: #1e293b; margin: 0; padding: 24px; }
        .container { max-width: 1100px; margin: 0 auto; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 12px; background: #fff; padding: 16px 22px; border-radius: 14px; border: 1px solid #e2e8f0; }
        .brand-wrap { display: flex; align-items: center; gap: 10px; }
        .topbar h2 { margin: 0; font-size: 20px; }
        .topbar span { color: #6d28d9; }
        .nav-actions { display: flex; gap: 10px; align-items: center; }
        .home-btn { background: #ede9fe; color: #6d28d9; text-decoration: none; padding: 8px 15px; border-radius: 8px; font-weight: 600; font-size: 14px; }
        .logout-btn { background: #ef4444; color: #fff; text-decoration: none; padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 14px; }
        .page-nav { display: flex; gap: 10px; margin-bottom: 22px; flex-wrap: wrap; }
        .page-link { background: #fff; color: #475569; text-decoration: none; padding: 10px 18px; border-radius: 10px; font-weight: 600; font-size: 14px; border: 1px solid #e2e8f0; transition: 0.2s; }
        .page-link:hover { border-color: #6d28d9; color: #6d28d9; }
        .page-link.active { background: #6d28d9; color: #fff; border-color: #6d28d9; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: #fff; padding: 20px; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 4px 10px rgba(15,23,42,0.04); }
        .stat-card h4 { margin: 0 0 8px; color: #64748b; font-size: 13.5px; }
        .stat-card p { margin: 0; font-size: 28px; font-weight: 700; color: #6d28d9; }
        .box { background: #fff; padding: 24px; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 4px 10px rgba(15,23,42,0.03); }
        .form-box { max-width: 680px; margin: 0 auto; }
        .box h3 { margin-top: 0; color: #1e293b; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; }
        label { font-size: 13px; font-weight: 600; color: #475569; }
        input, select, textarea { width: 100%; padding: 10px 12px; margin: 5px 0 14px; border: 1px solid #cbd5e1; border-radius: 8px; box-sizing: border-box; font-family: inherit; }
        textarea.code-input { font-family: 'Consolas', 'Courier New', monospace; background: #f8fafc; font-size: 13px; }
        .opt-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        button { background: #6d28d9; color: #fff; border: none; padding: 12px 18px; border-radius: 8px; font-weight: 600; cursor: pointer; width: 100%; font-size: 14.5px; }
        button:hover { background: #5b21b6; }
        .btn-green { background: #059669; }
        .btn-green:hover { background: #047857; }
        .btn-dark { background: #1e293b; }
        .btn-dark:hover { background: #0f172a; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; color: #475569; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-admin { background: #ede9fe; color: #6d28d9; }
        .badge-student { background: #e0f2fe; color: #0369a1; }
        .alert { background: #dcfce7; color: #166534; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-weight: 600; }
        .alert-err { background: #fee2e2; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-weight: 600; }
    </style>
</head>
<body>
<div class="container">
    <div class="topbar">
        <div class="brand-wrap">
            <svg width="30" height="30" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="16" cy="14" r="4.5" fill="#8B5CF6"/>
                <path d="M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z" fill="#6D28D9"/>
                <path d="M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z" fill="#FBBF24"/>
            </svg>
            <h2>Career<span>Byte</span> Admin — <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></h2>
        </div>
        <div class="nav-actions">
            <a href="index.php" class="home-btn">Home</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="page-nav">
        <a href="?page=overview" class="page-link <?php echo $page === 'overview' ? 'active' : ''; ?>">Overview & Results</a>
        <a href="?page=add_question" class="page-link <?php echo $page === 'add_question' ? 'active' : ''; ?>">+ Add MCQ Question</a>
        <a href="?page=add_roadmap" class="page-link <?php echo $page === 'add_roadmap' ? 'active' : ''; ?>">+ Add Roadmap / Theory</a>
        <a href="?page=add_coding" class="page-link <?php echo $page === 'add_coding' ? 'active' : ''; ?>">+ Add Coding Problem</a>
        <a href="?page=users" class="page-link <?php echo $page === 'users' ? 'active' : ''; ?>">All Users (<?php echo $total_students; ?> Students)</a>
    </div>

    <?php if ($msg): ?><div class="alert"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert-err"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

    <?php if ($page === 'overview'): ?>
        <div class="stats-grid">
            <div class="stat-card"><h4>Registered Students</h4><p><?php echo $total_students; ?></p></div>
            <div class="stat-card"><h4>MCQ Question Bank</h4><p><?php echo $total_questions; ?></p></div>
            <div class="stat-card"><h4>Coding Problems</h4><p><?php echo $total_coding; ?></p></div>
            <div class="stat-card"><h4>Roadmap Topics</h4><p><?php echo $total_roadmaps; ?></p></div>
            <div class="stat-card"><h4>Tests Taken</h4><p><?php echo $total_attempts; ?></p></div>
        </div>

        <div class="box">
            <h3>Recent Student Assessment Attempts</h3>
            <table>
                <thead>
                    <tr>
                        <th>Attempt</th>
                        <th>Student Name</th>
                        <th>Email</th>
                        <th>Course / Skill</th>
                        <th>Score</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($attempts_res && mysqli_num_rows($attempts_res) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($attempts_res)): 
                        $uid = $row['user_id'] ?? 0;
                        $sid = $row['skill_id'] ?? 0;
                        $sName = $user_map[$uid]['name'] ?? ('User #' . $uid);
                        $sEmail = $user_map[$uid]['email'] ?? 'N/A';
                        $skName = $skill_names[$sid] ?? ('Skill #' . $sid);
                    ?>
                        <tr>
                            <td>#<?php echo $row['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($sName); ?></strong></td>
                            <td><?php echo htmlspecialchars($sEmail); ?></td>
                            <td><?php echo htmlspecialchars($skName); ?></td>
                            <td><strong><?php echo htmlspecialchars($row['score'] ?? $row['percentage'] ?? 'Completed'); ?>%</strong></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">No assessment attempts recorded yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($page === 'add_question'): ?>
        <div class="box form-box">
            <h3>+ Add New Assessment MCQ Question</h3>
            <form method="POST">
                <label>Course / Skill</label>
                <select name="skill_id" required>
                    <?php foreach ($skills_list as $sk): ?>
                        <option value="<?php echo $sk['id']; ?>"><?php echo htmlspecialchars($skill_names[$sk['id']]); ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Topic & Difficulty</label>
                <div class="opt-grid">
                    <input type="text" name="topic" placeholder="Topic (e.g. Variables, Data Types & Operators)" required>
                    <select name="difficulty">
                        <option value="Beginner">Beginner</option>
                        <option value="Intermediate">Intermediate</option>
                        <option value="Advanced">Advanced</option>
                    </select>
                </div>

                <label>Question Text</label>
                <input type="text" name="question_text" placeholder="Enter question..." required>

                <div class="opt-grid">
                    <input type="text" name="option_a" placeholder="Option A" required>
                    <input type="text" name="option_b" placeholder="Option B" required>
                    <input type="text" name="option_c" placeholder="Option C" required>
                    <input type="text" name="option_d" placeholder="Option D" required>
                </div>

                <label>Correct Option</label>
                <select name="correct_option" required>
                    <option value="A">Option A</option>
                    <option value="B">Option B</option>
                    <option value="C">Option C</option>
                    <option value="D">Option D</option>
                </select>

                <label>Answer Explanation</label>
                <input type="text" name="explanation" placeholder="Why is this answer correct?" required>

                <button type="submit" name="add_question">Save Question to Bank</button>
            </form>
        </div>

    <?php elseif ($page === 'add_roadmap'): ?>
        <div class="box form-box">
            <h3>+ Add Course Topic, Theory & Code Example</h3>
            <form method="POST">
                <label>Course / Skill</label>
                <select name="r_skill_id" required>
                    <?php foreach ($skills_list as $sk): ?>
                        <option value="<?php echo $sk['id']; ?>"><?php echo htmlspecialchars($skill_names[$sk['id']]); ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Topic Title</label>
                <input type="text" name="title" placeholder="e.g. Variables, Data Types & Operators" required>

                <label>Theory Explanation (What is it & How it works)</label>
                <textarea name="description" rows="5" placeholder="Write clear theory explanation for students..." required></textarea>

                <label>Code Example / Syntax (Optional)</label>
                <textarea name="code_example" class="code-input" rows="5" placeholder="Paste sample code here so students can see how it looks..."></textarea>

                <label>Reference / Study Link (Optional)</label>
                <input type="text" name="resource_url" placeholder="https://...">

                <button type="submit" name="add_roadmap" class="btn-green">Save Topic & Theory</button>
            </form>
        </div>

    <?php elseif ($page === 'add_coding'): ?>
        <div class="box form-box">
            <h3>+ Add Coding Contest Problem</h3>
            <form method="POST">
                <label>Course / Language</label>
                <select name="c_skill_id" required>
                    <?php foreach ($skills_list as $sk): ?>
                        <option value="<?php echo $sk['id']; ?>"><?php echo htmlspecialchars($skill_names[$sk['id']]); ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Problem Title & Difficulty</label>
                <div class="opt-grid">
                    <input type="text" name="c_title" placeholder="e.g. Find Factorial of N" required>
                    <select name="c_difficulty">
                        <option value="Easy">Easy</option>
                        <option value="Medium">Medium</option>
                        <option value="Hard">Hard</option>
                    </select>
                </div>

                <label>Problem Statement</label>
                <textarea name="problem_statement" rows="4" placeholder="Describe the problem, input format, and output format..." required></textarea>

                <div class="opt-grid">
                    <div>
                        <label>Sample Input</label>
                        <textarea name="sample_input" class="code-input" rows="3" placeholder="e.g. 5"></textarea>
                    </div>
                    <div>
                        <label>Expected Output (Exact Match)</label>
                        <textarea name="expected_output" class="code-input" rows="3" placeholder="e.g. 120" required></textarea>
                    </div>
                </div>

                <label>Starter Code Template (Optional)</label>
                <textarea name="starter_code" class="code-input" rows="5" placeholder="#include <stdio.h>&#10;int main() {&#10;    // write your code&#10;    return 0;&#10;}"></textarea>

                <button type="submit" name="add_coding_problem" class="btn-dark">Publish Coding Problem</button>
            </form>
        </div>

    <?php elseif ($page === 'users'): ?>
        <div class="box">
            <h3>Registered Students & Admins</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email Address</th>
                        <th>Role</th>
                        <th>Joined Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users_list as $u): ?>
                    <tr>
                        <td>#<?php echo $u['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($u['name'] ?? '-'); ?></strong></td>
                        <td><?php echo htmlspecialchars($u['email'] ?? '-'); ?></td>
                        <td>
                            <span class="badge <?php echo (($u['role'] ?? '') === 'admin') ? 'badge-admin' : 'badge-student'; ?>">
                                <?php echo ucfirst($u['role'] ?? 'student'); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($u['created_at'] ?? '-'); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>