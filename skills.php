<?php
session_start();
include "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$userName = htmlspecialchars($_SESSION["user_name"] ?? "Student", ENT_QUOTES, "UTF-8");
$sql = "SELECT * FROM skills ORDER BY id ASC";
$result = mysqli_query($conn, $sql);

// প্রতিটি স্কিলের জন্য কাস্টম প্রফেশনাল ব্যাজ, কালার ও শেখার রোডম্যাপ
$skillMeta = [
    1 => [
        "badge" => "C",
        "bg" => "#DBEAFE", "color" => "#1D4ED8",
        "level" => "Beginner Friendly",
        "desc" => "Master procedural programming, memory pointers, arrays, and core logic.",
        "topics" => ["Variables, Data Types & Operators", "Control Flow (If-Else, Loops)", "Functions & Recursion", "Pointers & Dynamic Memory", "Structures & File Handling"]
    ],
    2 => [
        "badge" => "C++",
        "bg" => "#E0E7FF", "color" => "#4338CA",
        "level" => "Core OOP & STL",
        "desc" => "Explore object-oriented programming, classes, inheritance, and STL containers.",
        "topics" => ["Classes, Objects & Constructors", "Inheritance & Polymorphism", "Templates & Exception Handling", "Standard Template Library (Vector, Map)", "Memory Management & References"]
    ],
    3 => [
        "badge" => "Java",
        "bg" => "#FEF3C7", "color" => "#B45309",
        "level" => "Enterprise & OOP",
        "desc" => "Build strong software engineering foundations with Java OOP and collections.",
        "topics" => ["JVM Architecture & Data Types", "Interfaces, Abstract Classes & Packages", "Exception Handling & Multithreading", "Java Collections Framework", "File I/O & JDBC Basics"]
    ],
    4 => [
        "badge" => "Py",
        "bg" => "#DCFCE7", "color" => "#15803D",
        "level" => "Modern & Versatile",
        "desc" => "Write clean, readable Python code using lists, dictionaries, and modules.",
        "topics" => ["Python Syntax, Lists & Tuples", "Dictionaries, Sets & Comprehensions", "Functions, Lambda & Decorators", "Object-Oriented Python", "Working with Modules & APIs"]
    ],
    5 => [
        "badge" => "DS",
        "bg" => "#F3E8FF", "color" => "#7E22CE",
        "level" => "Computer Science Core",
        "desc" => "Organize and store data efficiently using linear and non-linear structures.",
        "topics" => ["Arrays & Linked Lists", "Stacks & Queues", "Trees & Binary Search Trees", "Hash Tables & Heaps", "Graph Representations"]
    ],
    6 => [
        "badge" => "Algo",
        "bg" => "#FCE7F3", "color" => "#BE185D",
        "level" => "Problem Solving",
        "desc" => "Design fast algorithms and analyze time & space complexity.",
        "topics" => ["Big-O Time & Space Complexity", "Searching & Sorting Algorithms", "Recursion & Backtracking", "Greedy Algorithms", "Dynamic Programming Basics"]
    ],
    7 => [
        "badge" => "SQL",
        "bg" => "#CCFBF1", "color" => "#0F766E",
        "level" => "Backend & Data",
        "desc" => "Design relational schemas and write optimized SQL queries.",
        "topics" => ["SELECT, WHERE, GROUP BY & HAVING", "INNER, LEFT & RIGHT JOINS", "Primary Keys, Foreign Keys & Normalization", "Subqueries & Aggregate Functions", "Indexing & Transactions"]
    ],
    8 => [
        "badge" => "Web",
        "bg" => "#FFEDD5", "color" => "#C2410C",
        "level" => "Frontend & UI",
        "desc" => "Build responsive, accessible web interfaces with HTML5 and modern CSS3.",
        "topics" => ["Semantic HTML5 Elements & Forms", "CSS Box Model & Positioning", "Flexbox & CSS Grid Layouts", "Responsive Media Queries", "CSS Variables & Transitions"]
    ]
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>CareerByte | Explore Skills</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'><rect width='64' height='64' rx='16' fill='%231C1638'/><circle cx='28' cy='22' r='6' fill='%238B5CF6'/><path d='M16 32L28 48L40 32L28 38Z' fill='%237C3AED'/><path d='M44 12L46.5 18.5L53 21L46.5 23.5L44 30L41.5 23.5L35 21L41.5 18.5Z' fill='%23FBBF24'/></svg>">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | Explore Skills</title>
    <link rel="stylesheet" href="assets/css/dashboard.css?v=7">
    <style>
        .skills-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
            gap: 22px;
        }

        .skill-box {
            background: #FFFFFF;
            border: 1px solid #E6E1F5;
            border-radius: 18px;
            padding: 25px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: 0.25s ease;
            box-shadow: 0 4px 14px rgba(30, 25, 59, 0.04);
        }

        .skill-box:hover {
            transform: translateY(-5px);
            border-color: #C4B5FD;
            box-shadow: 0 12px 26px rgba(109, 40, 217, 0.1);
        }

        .skill-top-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .tech-badge {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        .level-pill {
            font-size: 11.5px;
            font-weight: 700;
            padding: 5px 11px;
            border-radius: 20px;
            background: #F4F2FA;
            color: #6E688A;
        }

        .skill-box h3 {
            font-size: 18px;
            color: #1E193B;
            margin-bottom: 10px;
        }

        .skill-box p {
            font-size: 13.5px;
            color: #6E688A;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .roadmap-btn {
            width: 100%;
            border: 1.5px solid #DDD6FE;
            background: #FAF9FE;
            color: #6D28D9;
            padding: 11px 16px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.25s ease;
        }

        .roadmap-btn:hover {
            background: #6D28D9;
            color: #FFFFFF;
            border-color: #6D28D9;
        }

        /* Roadmap Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(28, 22, 56, 0.55);
            backdrop-filter: blur(4px);
            z-index: 100;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-overlay.open {
            display: flex;
        }

        .modal-box {
            background: #FFFFFF;
            border-radius: 20px;
            max-width: 520px;
            width: 100%;
            padding: 32px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
            animation: popIn 0.2s ease;
        }

        @keyframes popIn {
            from { transform: scale(0.95); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .modal-header h2 {
            font-size: 22px;
            color: #1E193B;
        }

        .close-modal {
            background: #F4F2FA;
            border: none;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            font-size: 18px;
            cursor: pointer;
            color: #1E193B;
        }

        .topic-list {
            list-style: none;
            margin: 18px 0 26px;
        }

        .topic-list li {
            padding: 11px 14px;
            background: #F8F7FC;
            border: 1px solid #EDE9FE;
            border-radius: 10px;
            margin-bottom: 10px;
            font-size: 14px;
            color: #1E193B;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .topic-list li::before {
            content: "✓";
            color: #6D28D9;
            font-weight: bold;
        }

        .modal-actions {
            display: flex;
            gap: 12px;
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
            <a href="skills.php" class="menu-item active">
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
            <span class="page-tag">Learning Roadmaps & Syllabus</span>
            <div class="profile">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($userName, 0, 1)); ?>
                </div>
                <span><?php echo $userName; ?></span>
            </div>
        </div>

        <section class="section">
            <div class="section-heading">
                <h2>Explore Skills & Study Roadmaps</h2>
                <p>Select a skill to inspect its core topics and learning syllabus before taking the test.</p>
            </div>

            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                <div class="skills-grid">
                    <?php while ($row = mysqli_fetch_assoc($result)): 
                        $id = (int)$row["id"];
                        $meta = $skillMeta[$id] ?? [
                            "badge" => "CS",
                            "bg" => "#EDE9FE", "color" => "#6D28D9",
                            "level" => "Core Track",
                            "desc" => "Master core computer science concepts.",
                            "topics" => ["Fundamentals", "Intermediate Concepts", "Practice Problems"]
                        ];
                    ?>
                        <div class="skill-box">
                            <div>
                                <div class="skill-top-row">
                                    <div class="tech-badge" style="background: <?php echo $meta['bg']; ?>; color: <?php echo $meta['color']; ?>;">
                                        <?php echo $meta["badge"]; ?>
                                    </div>
                                    <span class="level-pill"><?php echo $meta["level"]; ?></span>
                                </div>
                                <h3><?php echo htmlspecialchars($row["skill_name"]); ?></h3>
                                <p><?php echo $meta["desc"]; ?></p>
                            </div>

                            <button 
                                type="button" 
                                class="roadmap-btn"
                                onclick='openRoadmap(<?php echo $id; ?>, <?php echo json_encode($row["skill_name"]); ?>, <?php echo json_encode($meta["topics"]); ?>)'
                            >
                                View Syllabus & Roadmap
                            </button>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="rings-card" style="text-align: center;">
                    <p>No skills found in the database yet.</p>
                </div>
            <?php endif; ?>
        </section>

        <footer>
            © 2026 CareerByte. All rights reserved.
        </footer>

    </main>

</div>

<!-- SYLLABUS MODAL -->
<div class="modal-overlay" id="roadmapModal">
    <div class="modal-box">
        <div class="modal-header">
            <h2 id="modalTitle">Skill Roadmap</h2>
            <button type="button" class="close-modal" onclick="closeRoadmap()">×</button>
        </div>
        <p style="font-size: 13.5px; color: #6E688A;">Key topics you should review for this track:</p>
        <ul class="topic-list" id="modalTopics"></ul>
        <div class="modal-actions">
            <a id="modalTestLink" href="assessment.php" class="secondary-btn" style="flex: 1; text-align: center;">
                Ready? Start Assessment →
            </a>
        </div>
    </div>
</div>

<script>
    function openRoadmap(id, title, topics) {
        document.getElementById('modalTitle').textContent = title + ' Roadmap';
        const list = document.getElementById('modalTopics');
        list.innerHTML = '';
        topics.forEach(topic => {
            const li = document.createElement('li');
            li.textContent = topic;
            list.appendChild(li);
        });
        document.getElementById('modalTestLink').href = 'assessment.php?skill_id=' + id;
        document.getElementById('roadmapModal').classList.add('open');
    }

    function closeRoadmap() {
        document.getElementById('roadmapModal').classList.remove('open');
    }
</script>

</body>
</html>