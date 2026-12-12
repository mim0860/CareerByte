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

$userName = htmlspecialchars($_SESSION["user_name"] ?? "Student", ENT_QUOTES, "UTF-8");
$skill_id = isset($_GET["skill_id"]) ? (int)$_GET["skill_id"] : 1;
$topic    = trim($_GET["topic"] ?? "Variables, Data Types & Operators");

// স্কিলের নাম বের করা
$skill_name = "Programming";
$skStmt = mysqli_prepare($conn, "SELECT skill_name FROM skills WHERE id = ?");
if ($skStmt) {
    mysqli_stmt_bind_param($skStmt, "i", $skill_id);
    mysqli_stmt_execute($skStmt);
    $skRes = mysqli_stmt_get_result($skStmt);
    if ($skRow = mysqli_fetch_assoc($skRes)) {
        $skill_name = $skRow["skill_name"];
    }
    mysqli_stmt_close($skStmt);
}

// ১. আগে Admin Panel থেকে সেভ করা থিওরি আছে কি না চেক করা
$theoryText = "";
$codeExample = "";
$resourceUrl = "";

$rmStmt = @mysqli_prepare($conn, "SELECT * FROM roadmap_items WHERE skill_id = ? AND title = ? LIMIT 1");
if ($rmStmt) {
    mysqli_stmt_bind_param($rmStmt, "is", $skill_id, $topic);
    mysqli_stmt_execute($rmStmt);
    $rmRes = mysqli_stmt_get_result($rmStmt);
    if ($rmRow = mysqli_fetch_assoc($rmRes)) {
        $theoryText  = $rmRow["description"] ?? "";
        $codeExample = $rmRow["code_example"] ?? "";
        $resourceUrl = $rmRow["resource_url"] ?? "";
    }
    mysqli_stmt_close($rmStmt);
}

// ২. ডিফল্ট সমৃদ্ধ থিওরি ও কোড উদাহরণ (যদি অ্যাডমিন এখনো যোগ না করে থাকেন)
$builtInLessons = [
    "Variables, Data Types & Operators" => [
        "theory" => "A **Variable** is a named container in computer memory used to store data values during program execution. Think of it like a labeled box where you keep a number, character, or text.\n\n• **Data Types** define what kind of data a variable can hold (e.g., `int` for whole numbers, `float`/`double` for decimals, `char` for single characters).\n• **Operators** (`+`, `-`, `*`, `/`, `%`, `==`, `&&`) perform arithmetic or logical operations on variables.",
        "code" => "#include <stdio.h>\n\nint main() {\n    int age = 21;              // Integer variable\n    float cgpa = 3.85;         // Floating-point variable\n    char grade = 'A';          // Character variable\n\n    int nextYearAge = age + 1; // Arithmetic operator (+)\n    printf(\"Age: %d, Next Year: %d, Grade: %c\\n\", age, nextYearAge, grade);\n    return 0;\n}",
        "quiz" => [
            ["q" => "Which data type is used to store whole numbers without decimals in C?", "opts" => ["float", "int", "char", "double"], "ans" => 1, "exp" => "`int` stores integer (whole) values like 10, -5, or 21."],
            ["q" => "What will be the value of `x` after: `int x = 10 % 3;`?", "opts" => ["3", "1", "0", "3.33"], "ans" => 1, "exp" => "The modulus operator `%` returns the remainder of division: 10 divided by 3 leaves remainder 1."]
        ]
    ],
    "Control Flow (If-Else, Loops)" => [
        "theory" => "**Control Flow** statements decide the order in which instructions execute.\n\n• **If-Else Statements** allow your program to make decisions based on conditions (`true` or `false`).\n• **Loops (`for`, `while`, `do-while`)** repeat a block of code multiple times until a condition becomes false, saving you from writing repetitive code.",
        "code" => "#include <stdio.h>\n\nint main() {\n    for (int i = 1; i <= 5; i++) {\n        if (i % 2 == 0) {\n            printf(\"%d is Even\\n\", i);\n        } else {\n            printf(\"%d is Odd\\n\", i);\n        }\n    }\n    return 0;\n}",
        "quiz" => [
            ["q" => "How many times will `for(int i = 0; i < 4; i++)` execute?", "opts" => ["3 times", "4 times", "5 times", "Infinite times"], "ans" => 1, "exp" => "It runs for i = 0, 1, 2, and 3 — a total of 4 iterations."],
            ["q" => "Which loop is guaranteed to execute at least once even if the condition is false?", "opts" => ["for loop", "while loop", "do-while loop", "foreach loop"], "ans" => 2, "exp" => "`do-while` checks the condition at the end of the loop body, so it always runs at least once."]
        ]
    ],
    "Functions & Recursion" => [
        "theory" => "A **Function** is a reusable block of code designed to perform a specific task. Breaking a large program into smaller functions makes code modular, readable, and easy to debug.\n\n• **Recursion** occurs when a function calls itself directly or indirectly to solve smaller sub-problems (such as calculating factorial or Fibonacci numbers). Every recursive function must have a **Base Case** to stop infinite calls.",
        "code" => "#include <stdio.h>\n\nint factorial(int n) {\n    if (n <= 1) return 1;          // Base case\n    return n * factorial(n - 1);   // Recursive call\n}\n\nint main() {\n    printf(\"Factorial of 5 = %d\\n\", factorial(5));\n    return 0;\n}",
        "quiz" => [
            ["q" => "What prevents a recursive function from running infinitely?", "opts" => ["A return type", "A base case", "A global variable", "A for loop"], "ans" => 1, "exp" => "The base case defines the stopping condition so recursion terminates safely."],
            ["q" => "What is the output of `factorial(4)` in the example above?", "opts" => ["12", "16", "24", "10"], "ans" => 2, "exp" => "4 * 3 * 2 * 1 = 24."]
        ]
    ],
    "Pointers & Dynamic Memory" => [
        "theory" => "A **Pointer** is a special variable that stores the **memory address** of another variable instead of a direct value.\n\n• `&` (Address-of operator) gets the memory address of a variable.\n• `*` (Dereference operator) accesses the value stored at that memory address.\n• **Dynamic Memory** (`malloc`, `calloc`, `free`) lets you allocate memory at runtime on the Heap.",
        "code" => "#include <stdio.h>\n\nint main() {\n    int num = 50;\n    int *ptr = &num; // ptr holds the memory address of num\n\n    printf(\"Value of num: %d\\n\", num);\n    printf(\"Address of num: %p\\n\", ptr);\n    printf(\"Value via pointer: %d\\n\", *ptr);\n    return 0;\n}",
        "quiz" => [
            ["q" => "Which symbol is used to get the memory address of a variable in C?", "opts" => ["*", "&", "#", "@"], "ans" => 1, "exp" => "The ampersand `&` operator returns the memory address of a variable."],
            ["q" => "Which function releases dynamically allocated memory in C?", "opts" => ["delete()", "remove()", "free()", "clear()"], "ans" => 2, "exp" => "`free(ptr)` deallocates memory previously allocated by `malloc()` or `calloc()`."]
        ]
    ],
    "Structures & File Handling" => [
        "theory" => "A **Structure (`struct`)** is a user-defined data type that groups variables of different data types under one name (for example, storing a student's ID, name, and GPA together).\n\n• **File Handling** (`fopen`, `fprintf`, `fscanf`, `fclose`) enables a program to save data permanently to disk files instead of losing data when the program closes.",
        "code" => "#include <stdio.h>\n\nstruct Student {\n    int id;\n    float cgpa;\n};\n\nint main() {\n    struct Student s1 = {101, 3.90};\n    FILE *fp = fopen(\"record.txt\", \"w\");\n    if (fp != NULL) {\n        fprintf(fp, \"ID: %d, CGPA: %.2f\", s1.id, s1.cgpa);\n        fclose(fp);\n    }\n    return 0;\n}",
        "quiz" => [
            ["q" => "Which mode in `fopen()` opens a file for writing (and creates it if it does not exist)?", "opts" => ["\"r\"", "\"w\"", "\"x\"", "\"c\""], "ans" => 1, "exp" => "`\"w\"` opens a file for writing; if the file doesn't exist, it creates a new one."],
            ["q" => "Which operator accesses members of a normal structure variable?", "opts" => [". (dot)", "-> (arrow)", ":: (scope)", "& (ampersand)"], "ans" => 0, "exp" => "Use the dot operator (`s1.id`) for a structure variable and `->` for a structure pointer."]
        ]
    ]
];

if ($theoryText === "") {
    if (isset($builtInLessons[$topic])) {
        $theoryText  = $builtInLessons[$topic]["theory"];
        $codeExample = $builtInLessons[$topic]["code"];
    } else {
        $theoryText  = "**$topic** is an essential core concept in **$skill_name**. Mastering how it works under the hood will help you write cleaner, faster, and bug-free programs.\n\n• Understand the core syntax and rules first.\n• Trace the example code line-by-line.\n• Solve the practice exercise below to test your understanding.";
        $codeExample = "// Sample $skill_name Example for: $topic\n// Practice writing and tracing your logic step-by-step!";
    }
}

$practiceQuestions = $builtInLessons[$topic]["quiz"] ?? [
    ["q" => "Why is mastering '$topic' important in $skill_name?", "opts" => ["It builds core problem-solving logic", "It is never used in real projects", "It slows down code execution", "None of the above"], "ans" => 0, "exp" => "Understanding $topic is fundamental to writing efficient $skill_name programs."]
];

// এই নির্দিষ্ট টপিকের ওপর ডেটাবেসে আলাদা প্রশ্ন আছে কি না চেক করা
$dbTopicQCount = 0;
$tqStmt = @mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM questions WHERE skill_id = ? AND LOWER(topic) LIKE ?");
if ($tqStmt) {
    $likeTopic = "%" . strtolower(explode(",", $topic)[0]) . "%";
    mysqli_stmt_bind_param($tqStmt, "is", $skill_id, $likeTopic);
    mysqli_stmt_execute($tqStmt);
    $tqRes = mysqli_stmt_get_result($tqStmt);
    if ($tqRow = mysqli_fetch_assoc($tqRes)) {
        $dbTopicQCount = (int)$tqRow["cnt"];
    }
    mysqli_stmt_close($tqStmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | <?php echo htmlspecialchars($topic); ?></title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Ccircle cx='16' cy='14' r='4.5' fill='%238B5CF6'/%3E%3Cpath d='M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z' fill='%236D28D9'/%3E%3Cpath d='M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z' fill='%23FBBF24'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=8">
    <style>
        .learn-header { background: #fff; border: 1px solid #E6E1F5; border-radius: 18px; padding: 24px 28px; margin-bottom: 22px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; }
        .track-pill { background: #EDE9FE; color: #6D28D9; font-size: 12px; font-weight: 700; padding: 5px 12px; border-radius: 20px; display: inline-block; margin-bottom: 8px; }
        .learn-header h1 { font-size: 24px; color: #1E193B; margin: 0; }
        .back-btn { background: #F4F2FA; color: #475569; text-decoration: none; padding: 10px 16px; border-radius: 10px; font-weight: 700; font-size: 13.5px; }
        .back-btn:hover { background: #EDE9FE; color: #6D28D9; }

        .lesson-card { background: #fff; border: 1px solid #E6E1F5; border-radius: 18px; padding: 28px; margin-bottom: 22px; box-shadow: 0 4px 14px rgba(30,25,59,0.03); }
        .lesson-card h2 { font-size: 18px; color: #1E193B; margin-top: 0; margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
        .theory-body { font-size: 15px; line-height: 1.75; color: #334155; white-space: pre-line; }

        .code-box { background: #1E193B; color: #F8FAFC; border-radius: 14px; padding: 20px; margin-top: 20px; position: relative; font-family: 'Consolas', 'Courier New', monospace; font-size: 14px; line-height: 1.6; overflow-x: auto; }
        .code-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; color: #A78BFA; font-size: 12px; font-family: sans-serif; font-weight: 700; }
        .copy-btn { background: rgba(255,255,255,0.12); color: #fff; border: none; padding: 5px 12px; border-radius: 6px; cursor: pointer; font-size: 12px; }
        .copy-btn:hover { background: #6D28D9; }

        /* Exercise Section */
        .ex-item { border: 1.5px solid #EDE9FE; border-radius: 14px; padding: 18px; margin-bottom: 16px; background: #FAF9FE; }
        .ex-item h4 { margin: 0 0 12px; color: #1E193B; font-size: 15.5px; }
        .ex-opt { display: flex; align-items: center; gap: 10px; padding: 10px 14px; background: #fff; border: 1px solid #E2E8F0; border-radius: 9px; margin-bottom: 8px; cursor: pointer; font-size: 14px; }
        .ex-opt:hover { border-color: #8B5CF6; }
        .ex-feedback { margin-top: 10px; padding: 10px 14px; border-radius: 9px; font-size: 13.5px; font-weight: 600; display: none; }
        .fb-ok { background: #DCFCE7; color: #166534; }
        .fb-bad { background: #FEE2E2; color: #991B1B; }

        .action-bar { display: flex; gap: 14px; flex-wrap: wrap; margin-top: 20px; }
        .btn-primary { background: #6D28D9; color: #fff; border: none; padding: 13px 22px; border-radius: 11px; font-weight: 700; font-size: 14px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-outline { background: #EDE9FE; color: #6D28D9; padding: 13px 22px; border-radius: 11px; font-weight: 700; font-size: 14px; text-decoration: none; display: inline-block; }
    </style>
</head>
<body>

<div class="dashboard-container">
    <aside class="sidebar">
        <div class="logo">
            <div class="logo-icon">
                <svg width="36" height="36" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="16" cy="14" r="4.5" fill="#8B5CF6"/>
                    <path d="M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z" fill="#6D28D9"/>
                    <path d="M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z" fill="#FBBF24"/>
                </svg>
            </div>
            <h2><span class="brand-career">Career</span><span class="brand-byte">Byte</span></h2>
        </div>

        <p class="menu-title">MAIN MENU</p>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><span>⊞</span> Dashboard</a>
            <a href="skills.php" class="menu-item active"><span>◈</span> Explore Skills</a>
            <a href="assessment.php" class="menu-item"><span>▤</span> Assessment</a>
            <a href="result.php" class="menu-item"><span>▥</span> My Results</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="index.php" class="menu-item"><span>⌂</span> Home</a>
            <a href="logout.php" class="menu-item logout"><span>↪</span> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="learn-header">
            <div>
                <span class="track-pill"><?php echo htmlspecialchars($skill_name); ?> Track</span>
                <h1><?php echo htmlspecialchars($topic); ?></h1>
            </div>
            <a href="skills.php" class="back-btn">← Back to Course Outline</a>
        </div>

        <!-- ১. থিওরি এবং কোড উদাহরণ -->
        <div class="lesson-card">
            <h2>📘 Concept & Syntax Overview</h2>
            <div class="theory-body"><?php echo nl2br(htmlspecialchars($theoryText)); ?></div>

            <?php if (!empty($codeExample)): ?>
                <div class="code-box">
                    <div class="code-top">
                        <span>SYNTAX & CODE EXAMPLE</span>
                        <button type="button" class="copy-btn" onclick="copyCode()">Copy Code</button>
                    </div>
                    <pre id="codeBlock" style="margin:0; white-space: pre-wrap;"><?php echo htmlspecialchars($codeExample); ?></pre>
                </div>
            <?php endif; ?>

            <?php if (!empty($resourceUrl)): ?>
                <p style="margin-top: 16px; font-size: 14px;">
                    🔗 Extra Study Resource: <a href="<?php echo htmlspecialchars($resourceUrl); ?>" target="_blank" style="color:#6D28D9; font-weight:700;">Open Reference Guide ↗</a>
                </p>
            <?php endif; ?>
        </div>

        <!-- ২. তাৎক্ষণিক টপিক এক্সারসাইজ -->
        <div class="lesson-card">
            <h2>✍️ Quick Topic Exercise (Check Your Understanding)</h2>
            <p style="font-size: 13.5px; color: #6E688A; margin-bottom: 18px;">Solve these quick questions right after reading the theory above:</p>

            <?php foreach ($practiceQuestions as $idx => $pq): ?>
                <div class="ex-item" id="exBox_<?php echo $idx; ?>">
                    <h4>Q<?php echo $idx + 1; ?>. <?php echo htmlspecialchars($pq["q"]); ?></h4>
                    <?php foreach ($pq["opts"] as $oIdx => $optText): ?>
                        <label class="ex-opt">
                            <input type="radio" name="ex_<?php echo $idx; ?>" value="<?php echo $oIdx; ?>">
                            <span><?php echo htmlspecialchars($optText); ?></span>
                        </label>
                    <?php endforeach; ?>
                    <div class="ex-feedback" id="fb_<?php echo $idx; ?>" data-ans="<?php echo $pq["ans"]; ?>" data-exp="<?php echo htmlspecialchars($pq["exp"]); ?>"></div>
                </div>
            <?php endforeach; ?>

            <div class="action-bar">
                <button type="button" class="btn-primary" onclick="checkExercises()">Check Exercise Answers ✓</button>

                <?php if ($dbTopicQCount > 0): ?>
                    <a href="assessment.php?skill_id=<?php echo $skill_id; ?>&topic=<?php echo urlencode($topic); ?>" class="btn-outline">
                        Take Topic Quiz (<?php echo $dbTopicQCount; ?> Questions) →
                    </a>
                <?php endif; ?>

                <a href="assessment.php?skill_id=<?php echo $skill_id; ?>&mode=contest" class="btn-outline">
                    🏆 Start Full <?php echo htmlspecialchars($skill_name); ?> Contest →
                </a>
            </div>
        </div>

        <footer>© 2026 CareerByte. All rights reserved.</footer>
    </main>
</div>

<script>
function copyCode() {
    const code = document.getElementById("codeBlock").innerText;
    navigator.clipboard.writeText(code);
    alert("Code copied to clipboard!");
}

function checkExercises() {
    const boxes = document.querySelectorAll(".ex-item");
    boxes.forEach((box, idx) => {
        const selected = document.querySelector(`input[name="ex_${idx}"]:checked`);
        const fb = document.getElementById(`fb_${idx}`);
        const correctAns = parseInt(fb.getAttribute("data-ans"));
        const exp = fb.getAttribute("data-exp");

        fb.style.display = "block";
        if (!selected) {
            fb.className = "ex-feedback fb-bad";
            fb.textContent = "Please select an option first!";
        } else if (parseInt(selected.value) === correctAns) {
            fb.className = "ex-feedback fb-ok";
            fb.textContent = "✅ Correct! " + exp;
        } else {
            fb.className = "ex-feedback fb-bad";
            fb.textContent = "❌ Incorrect. " + exp;
        }
    });
}
</script>
<?php include "ai_widget.php"; ?>
</body>
</html>