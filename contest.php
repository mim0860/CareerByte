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

$user_id  = (int)$_SESSION["user_id"];
$userName = htmlspecialchars($_SESSION["user_name"] ?? "Student", ENT_QUOTES, "UTF-8");
$skill_id = isset($_GET["skill_id"]) ? (int)$_GET["skill_id"] : 1;
$prob_id  = isset($_GET["problem_id"]) ? (int)$_GET["problem_id"] : 0;

// সাবমিশন সেভ করার AJAX রিকোয়েস্ট হ্যান্ডলিং
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_submission"])) {
    $p_id   = (int)$_POST["problem_id"];
    $s_id   = (int)$_POST["skill_id"];
    $code   = $_POST["code"] ?? "";
    $status = $_POST["status"] ?? "Wrong Answer";

    $stmt = mysqli_prepare($conn, "INSERT INTO coding_submissions (user_id, problem_id, skill_id, submitted_code, status) VALUES (?, ?, ?, ?, ?)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "iiiss", $user_id, $p_id, $s_id, $code, $status);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    echo "OK";
    exit();
}

// স্কিলের নাম বের করা
$skill_name = "C Programming";
$skRes = mysqli_query($conn, "SELECT skill_name FROM skills WHERE id = $skill_id");
if ($skRow = mysqli_fetch_assoc($skRes)) {
    $skill_name = $skRow["skill_name"];
}

// সব প্রবলেম লোড করা
$problems = [];
$pRes = mysqli_query($conn, "SELECT * FROM coding_problems WHERE skill_id = $skill_id ORDER BY id ASC");
if ($pRes) {
    while ($r = mysqli_fetch_assoc($pRes)) {
        $problems[] = $r;
    }
}

// যদি ডেটাবেসে এখনো কোনো প্রবলেম না থাকে, তবে ডিফল্ট প্রবলেম দেখাবে
if (empty($problems)) {
    $problems[] = [
        "id" => 0,
        "title" => "Sum of Two Numbers",
        "difficulty" => "Easy",
        "problem_statement" => "Write a program that reads two integers A and B from standard input and prints their sum (A + B).",
        "sample_input" => "15 25",
        "expected_output" => "40",
        "starter_code" => "#include <stdio.h>\n\nint main() {\n    int a, b;\n    scanf(\"%d %d\", &a, &b);\n    printf(\"%d\", a + b);\n    return 0;\n}"
    ];
}

$currentProb = $problems[0];
foreach ($problems as $p) {
    if ((int)$p["id"] === $prob_id) {
        $currentProb = $p;
        break;
    }
}

// স্টুডেন্ট কোন কোন প্রবলেম Solve করেছে তা বের করা
$solvedIds = [];
$sRes = mysqli_query($conn, "SELECT DISTINCT problem_id FROM coding_submissions WHERE user_id = $user_id AND status = 'Accepted'");
if ($sRes) {
    while ($sr = mysqli_fetch_assoc($sRes)) {
        $solvedIds[] = (int)$sr["problem_id"];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | Coding Contest Arena</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Ccircle cx='16' cy='14' r='4.5' fill='%238B5CF6'/%3E%3Cpath d='M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z' fill='%236D28D9'/%3E%3Cpath d='M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z' fill='%23FBBF24'/%3E%3C/svg%3E">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #0f172a; color: #f8fafc; margin: 0; }
        .topbar { background: #1e293b; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #334155; flex-wrap: wrap; gap: 10px; }
        .brand { display: flex; align-items: center; gap: 10px; font-size: 19px; font-weight: 800; color: #fff; text-decoration: none; }
        .brand span { color: #a78bfa; }
        .nav-right { display: flex; gap: 10px; align-items: center; }
        .nav-btn { background: #334155; color: #fff; text-decoration: none; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; }
        .nav-btn:hover { background: #6d28d9; }

        .arena { display: grid; grid-template-columns: 260px 1fr 1.2fr; min-height: calc(100vh - 62px); }
        @media (max-width: 980px) { .arena { grid-template-columns: 1fr; } }

        /* বাম পাশের প্রবলেম লিস্ট */
        .prob-sidebar { background: #1e293b; border-right: 1px solid #334155; padding: 16px; }
        .prob-sidebar h4 { margin: 0 0 12px; color: #94a3b8; font-size: 12px; text-transform: uppercase; letter-spacing: 0.8px; }
        .prob-item { display: flex; justify-content: space-between; align-items: center; padding: 11px 13px; border-radius: 9px; color: #e2e8f0; text-decoration: none; font-size: 13.5px; margin-bottom: 8px; background: #0f172a; border: 1px solid #334155; }
        .prob-item.active { border-color: #8b5cf6; background: #2e1065; color: #fff; font-weight: 600; }
        .solved-dot { color: #34d399; font-weight: 800; }

        /* মাঝের প্রবলেম বিবরণ */
        .prob-desc { padding: 24px; background: #0f172a; border-right: 1px solid #334155; overflow-y: auto; }
        .diff-badge { background: #312e81; color: #a5b4fc; padding: 4px 11px; border-radius: 20px; font-size: 12px; font-weight: 700; }
        .prob-desc h2 { margin: 12px 0; font-size: 22px; }
        .prob-text { line-height: 1.7; color: #cbd5e1; font-size: 14.5px; white-space: pre-line; }
        .io-box { background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 14px; margin-top: 16px; }
        .io-box h5 { margin: 0 0 6px; color: #a78bfa; font-size: 12.5px; }
        .io-box pre { margin: 0; font-family: 'Consolas', monospace; font-size: 13.5px; color: #f8fafc; }

        /* ডান পাশের কোড এডিটর */
        .editor-pane { display: flex; flex-direction: column; background: #1e293b; }
        .editor-toolbar { padding: 12px 18px; background: #0f172a; border-bottom: 1px solid #334155; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        select { background: #1e293b; color: #fff; border: 1px solid #475569; padding: 7px 12px; border-radius: 7px; font-size: 13.5px; }
        textarea#codeEditor { flex: 1; width: 100%; background: #0b1120; color: #e2e8f0; border: none; padding: 18px; font-family: 'Consolas', 'Courier New', monospace; font-size: 14.5px; line-height: 1.6; resize: none; outline: none; min-height: 320px; }
        
        .console-area { background: #0f172a; border-top: 1px solid #334155; padding: 16px 18px; }
        .btn-row { display: flex; gap: 10px; margin-bottom: 12px; }
        .btn-run { background: #334155; color: #fff; border: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; cursor: pointer; }
        .btn-run:hover { background: #475569; }
        .btn-submit { background: #10b981; color: #fff; border: none; padding: 10px 22px; border-radius: 8px; font-weight: 700; cursor: pointer; }
        .btn-submit:hover { background: #059669; }
        
        .stdin-box { width: 100%; background: #1e293b; color: #fff; border: 1px solid #334155; border-radius: 8px; padding: 10px; font-family: monospace; margin-bottom: 10px; }
        .output-box { background: #020617; border: 1px solid #334155; border-radius: 8px; padding: 12px; font-family: monospace; font-size: 13.5px; min-height: 75px; white-space: pre-wrap; }
        .verdict-ac { color: #34d399; font-weight: 800; }
        .verdict-wa { color: #f87171; font-weight: 800; }
    </style>
</head>
<body>

<div class="topbar">
    <a href="dashboard.php" class="brand">
        <svg width="28" height="28" viewBox="0 0 40 40" fill="none"><circle cx="16" cy="14" r="4.5" fill="#8B5CF6"/><path d="M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z" fill="#6D28D9"/><path d="M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z" fill="#FBBF24"/></svg>
        Career<span>Byte</span> Contest — <?php echo htmlspecialchars($skill_name); ?>
    </a>
    <div class="nav-right">
        <a href="skills.php" class="nav-btn">← Course Outline</a>
        <a href="dashboard.php" class="nav-btn">Dashboard</a>
    </div>
</div>

<div class="arena">
    <!-- বাম পাশ: প্রবলেম লিস্ট -->
    <div class="prob-sidebar">
        <h4>Contest Problems (<?php echo count($problems); ?>)</h4>
        <?php foreach ($problems as $idx => $p): 
            $isActive = ((int)$p["id"] === (int)$currentProb["id"]);
            $isSolved = in_array((int)$p["id"], $solvedIds);
        ?>
            <a href="contest.php?skill_id=<?php echo $skill_id; ?>&problem_id=<?php echo $p['id']; ?>" class="prob-item <?php echo $isActive ? 'active' : ''; ?>">
                <span><?php echo ($idx + 1) . ". " . htmlspecialchars($p["title"]); ?></span>
                <?php if ($isSolved): ?><span class="solved-dot">✓</span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- মাঝখান: প্রবলেম স্টেটমেন্ট -->
    <div class="prob-desc">
        <span class="diff-badge"><?php echo htmlspecialchars($currentProb["difficulty"]); ?></span>
        <h2><?php echo htmlspecialchars($currentProb["title"]); ?></h2>
        <div class="prob-text"><?php echo htmlspecialchars($currentProb["problem_statement"]); ?></div>

        <div class="io-box">
            <h5>SAMPLE INPUT</h5>
            <pre><?php echo htmlspecialchars($currentProb["sample_input"] ?? "None"); ?></pre>
        </div>

        <div class="io-box">
            <h5>EXPECTED OUTPUT</h5>
            <pre id="expectedOut"><?php echo htmlspecialchars($currentProb["expected_output"]); ?></pre>
        </div>
    </div>

    <!-- ডান পাশ: লাইভ কোড এডিটর ও কম্পাইলার -->
    <div class="editor-pane">
        <div class="editor-toolbar">
            <span style="font-size:13px; color:#94a3b8; font-weight:600;">Online Code Compiler</span>
            <select id="langSelect">
                <option value="c" data-ver="10.2.0">C (GCC 10.2)</option>
                <option value="cpp" data-ver="10.2.0">C++ (GCC 10.2)</option>
                <option value="java" data-ver="15.0.2">Java (OpenJDK 15)</option>
                <option value="python" data-ver="3.10.0">Python 3.10</option>
            </select>
        </div>

        <textarea id="codeEditor" spellcheck="false"><?php echo htmlspecialchars($currentProb["starter_code"] ?? ""); ?></textarea>

        <div class="console-area">
            <div class="btn-row">
                <button type="button" class="btn-run" onclick="executeCode(false)">▶ Run Sample Test</button>
                <button type="button" class="btn-submit" onclick="executeCode(true)">🚀 Submit Solution</button>
            </div>
            <label style="font-size:12px; color:#94a3b8;">Custom Input (stdin):</label>
            <textarea id="customInput" class="stdin-box" rows="2"><?php echo htmlspecialchars($currentProb["sample_input"] ?? ""); ?></textarea>
            <div class="output-box" id="consoleOutput">Output will appear here...</div>
        </div>
    </div>
</div>

<script>
async function executeCode(isSubmit) {
    const code = document.getElementById("codeEditor").value;
    const langEl = document.getElementById("langSelect");
    const language = langEl.value;
    const version = langEl.options[langEl.selectedIndex].getAttribute("data-ver");
    const stdin = isSubmit ? <?php echo json_encode($currentProb["sample_input"] ?? ""); ?> : document.getElementById("customInput").value;
    const expected = <?php echo json_encode(trim($currentProb["expected_output"] ?? "")); ?>;
    const outBox = document.getElementById("consoleOutput");

    outBox.innerHTML = "⏳ Compiling & running your code...";

    try {
        const res = await fetch("https://emkc.org/api/v2/piston/execute", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                language: language,
                version: version,
                files: [{ content: code }],
                stdin: stdin
            })
        });
        const data = await res.json();
        const run = data.run || {};
        const actualOut = (run.output || "").trim();

        if (run.code !== 0 && run.stderr) {
            outBox.innerHTML = `<span class="verdict-wa">❌ Compilation / Runtime Error:</span>\n${run.stderr}`;
            return;
        }

        if (!isSubmit) {
            outBox.innerHTML = `<strong>Program Output:</strong>\n${actualOut || "(No Output)"}`;
        } else {
            const passed = (actualOut === expected);
            const statusText = passed ? "Accepted" : "Wrong Answer";

            // ডেটাবেসে সাবমিশন সেভ করা
            const formData = new FormData();
            formData.append("save_submission", "1");
            formData.append("problem_id", "<?php echo (int)$currentProb['id']; ?>");
            formData.append("skill_id", "<?php echo $skill_id; ?>");
            formData.append("code", code);
            formData.append("status", statusText);
            fetch("contest.php", { method: "POST", body: formData });

            if (passed) {
                outBox.innerHTML = `<span class="verdict-ac">✅ Accepted! All test cases passed.</span>\nYour Output: ${actualOut}`;
            } else {
                outBox.innerHTML = `<span class="verdict-wa">❌ Wrong Answer</span>\nExpected Output:\n${expected}\n\nYour Output:\n${actualOut}`;
            }
        }
    } catch (err) {
        outBox.innerHTML = "⚠️ Network error while connecting to compiler.";
    }
}
</script>
</body>
</html>