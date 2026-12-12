<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists("config/db.php")) {
    include "config/db.php";
} else {
    include "db.php";
}

$ADMIN_SECRET_CODE = "NM-ADMIN-2026";

$message = "";
$messageType = "error";
$activeTab = $_POST["form_mode"] ?? ($_GET["mode"] ?? "login");
$selectedRole = $_POST["role"] ?? "student";
$selectedRegRole = $_POST["reg_role"] ?? "student";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $mode = $_POST["form_mode"] ?? "login";

    if ($mode === "register") {
        // REGISTRATION LOGIC WITH ADMIN SECRET CODE
        $name       = trim($_POST["name"] ?? "");
        $email      = strtolower(trim($_POST["email"] ?? ""));
        $password   = $_POST["password"] ?? "";
        $role       = (($_POST["reg_role"] ?? "student") === "admin") ? "admin" : "student";
        $secretCode = trim($_POST["admin_secret"] ?? "");

        if ($name == "" || $email == "" || $password == "") {
            $message = "Please fill in all fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";
        } elseif (strlen($password) < 6) {
            $message = "Password must be at least 6 characters.";
        } elseif ($role === "admin" && $secretCode !== $ADMIN_SECRET_CODE) {
            $message = "Invalid Admin Secret Code! Access denied.";
        } else {
            $checkSql = "SELECT id FROM users WHERE LOWER(email) = ?";
            $checkStmt = mysqli_prepare($conn, $checkSql);
            mysqli_stmt_bind_param($checkStmt, "s", $email);
            mysqli_stmt_execute($checkStmt);
            mysqli_stmt_store_result($checkStmt);

            if (mysqli_stmt_num_rows($checkStmt) > 0) {
                $message = "This email is already registered.";
                mysqli_stmt_close($checkStmt);
            } else {
                mysqli_stmt_close($checkStmt);
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $hashedPassword, $role);

                if (mysqli_stmt_execute($stmt)) {
                    $message = "Account created successfully as " . ucfirst($role) . "! Please log in.";
                    $messageType = "success";
                    $activeTab = "login";
                    $selectedRole = $role;
                } else {
                    $message = "Registration failed: " . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
            }
        }
    } else {
        // LOGIN LOGIC
        $role     = $_POST["role"] ?? "student";
        $email    = strtolower(trim($_POST["email"] ?? ""));
        $password = $_POST["password"] ?? "";

        $sql = "SELECT * FROM users WHERE LOWER(email) = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $user["password"])) {
                $dbRole = !empty($user["role"]) ? $user["role"] : "student";

                if ($dbRole !== $role) {
                    $message = "This email is registered as " . ucfirst($dbRole) . ". Select '" . ucfirst($dbRole) . "' above.";
                } else {
                    session_regenerate_id(true);
                    $_SESSION["user_id"]    = $user["id"];
                    $_SESSION["user_name"]  = $user["name"];
                    $_SESSION["user_email"] = $user["email"];
                    $_SESSION["role"]       = $dbRole;

                    if ($dbRole === "admin") {
                        $_SESSION["admin_logged_in"] = true;
                        $_SESSION["admin_name"]      = $user["name"];
                        header("Location: admin_dashboard.php");
                    } else {
                        header("Location: dashboard.php");
                    }
                    exit();
                }
            } else {
                $message = "Incorrect password. Please try again.";
            }
        } else {
            $message = "No account found with this email. Please register first.";
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>CareerByte | Student Dashboard</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Ccircle cx='16' cy='14' r='4.5' fill='%238B5CF6'/%3E%3Cpath d='M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z' fill='%236D28D9'/%3E%3Cpath d='M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z' fill='%23FBBF24'/%3E%3C/svg%3E">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | Smart Career & Skill Platform</title>
    <link rel="icon" type="image/png" href="assets/favicon.png">
    <link rel="stylesheet" href="assets/css/register.css?v=7">
</head>
<body>

<div class="auth-card">
    <div class="auth-left-steps">
        <div class="steps-container">
            <p class="right-heading">How CareerByte works</p>
            <div class="steps-list" id="stepsList">
                <div class="step-item active" onclick="highlightStep(0)">
                    <div class="step-num">1</div>
                    <div class="step-text">
                        <h3>Take an assessment</h3>
                        <p>Short tests on C++, Java, PHP and more</p>
                    </div>
                </div>
                <div class="step-item" onclick="highlightStep(1)">
                    <div class="step-num">2</div>
                    <div class="step-text">
                        <h3>See your strengths</h3>
                        <p>Scores turn into easy graphs</p>
                    </div>
                </div>
                <div class="step-item" onclick="highlightStep(2)">
                    <div class="step-num">3</div>
                    <div class="step-text">
                        <h3>Improve step by step</h3>
                        <p>Know exactly which skill needs work</p>
                    </div>
                </div>
                <div class="step-item" onclick="highlightStep(3)">
                    <div class="step-num">4</div>
                    <div class="step-text">
                        <h3>Explore career paths</h3>
                        <p>Find roles that match your skills</p>
                    </div>
                </div>
            </div>
            <div class="step-dots" id="stepDots">
                <span class="dot active"></span>
                <span class="dot"></span>
                <span class="dot"></span>
                <span class="dot"></span>
            </div>
        </div>
    </div>

    <div class="auth-right-form">
        <div class="form-inner">
            <div class="brand-row">
                <svg width="32" height="32" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="16" cy="14" r="4.5" fill="#8B5CF6"/>
                    <path d="M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z" fill="#6D28D9"/>
                    <path d="M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z" fill="#FBBF24"/>
                </svg>
                <h1>Career<span class="brand-byte">Byte</span></h1>
            </div>

            <h2 class="auth-title" id="mainHeading">
                <?php echo $activeTab === 'register' ? 'Create an account' : 'Good to see you'; ?>
            </h2>
            <p class="auth-subtitle" id="subHeading">
                <?php echo $activeTab === 'register' ? 'Start your skill assessment journey' : 'Login to your account'; ?>
            </p>

            <div class="mode-tabs">
                <button type="button" id="tabLogin" class="mode-tab <?php echo $activeTab === 'login' ? 'active' : ''; ?>" onclick="switchMode('login')">Login</button>
                <button type="button" id="tabRegister" class="mode-tab <?php echo $activeTab === 'register' ? 'active' : ''; ?>" onclick="switchMode('register')">Register</button>
            </div>

            <?php if ($message != ""): ?>
                <div class="message <?php echo $messageType; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- LOGIN FORM -->
            <form method="POST" action="" id="loginFormPanel" class="form-panel" style="display: <?php echo $activeTab === 'login' ? 'block' : 'none'; ?>;">
                <input type="hidden" name="form_mode" value="login">
                <input type="hidden" name="role" id="roleInput" value="<?php echo htmlspecialchars($selectedRole); ?>">

                <div class="role-row">
                    <span class="role-label">Login as:</span>
                    <div class="role-pills">
                        <button type="button" id="pillStudent" class="role-pill <?php echo $selectedRole === 'student' ? 'active' : ''; ?>" onclick="setRole('student')">Student</button>
                        <button type="button" id="pillAdmin" class="role-pill <?php echo $selectedRole === 'admin' ? 'active' : ''; ?>" onclick="setRole('admin')">Admin</button>
                    </div>
                </div>

                <input type="email" name="email" class="input-box" placeholder="Your Email" required>

                <div class="password-wrap">
                    <input type="password" id="loginPass" name="password" class="input-box" placeholder="Password" required>
                    <button type="button" class="toggle-btn" onclick="togglePass('loginPass', this)">Show</button>
                </div>

                <div class="forgot-row" id="forgotRow">
                    <a href="forgot-password.php">Forgot password?</a>
                </div>

                <button type="submit" class="submit-btn" id="loginSubmitBtn">
                    <?php echo $selectedRole === 'admin' ? 'Login as Admin' : 'Login'; ?>
                </button>
            </form>

            <!-- REGISTER FORM -->
            <form method="POST" action="" id="registerFormPanel" class="form-panel" style="display: <?php echo $activeTab === 'register' ? 'block' : 'none'; ?>;">
                <input type="hidden" name="form_mode" value="register">
                <input type="hidden" name="reg_role" id="regRoleInput" value="<?php echo htmlspecialchars($selectedRegRole); ?>">

                <div class="role-row">
                    <span class="role-label">Register as:</span>
                    <div class="role-pills">
                        <button type="button" id="regPillStudent" class="role-pill <?php echo $selectedRegRole === 'student' ? 'active' : ''; ?>" onclick="setRegRole('student')">Student</button>
                        <button type="button" id="regPillAdmin" class="role-pill <?php echo $selectedRegRole === 'admin' ? 'active' : ''; ?>" onclick="setRegRole('admin')">Admin</button>
                    </div>
                </div>

                <input type="text" name="name" class="input-box" placeholder="Full Name" required>
                <input type="email" name="email" class="input-box" placeholder="Your Email" required>

                <!-- Admin Secret Code Input Box (শুধু Admin সিলেক্ট করলে দেখাবে) -->
                <div id="adminSecretWrap" style="display: <?php echo $selectedRegRole === 'admin' ? 'block' : 'none'; ?>;">
                    <input type="password" id="adminSecretInput" name="admin_secret" class="input-box" placeholder="Enter Admin Secret Code" <?php echo $selectedRegRole === 'admin' ? 'required' : ''; ?>>
                </div>

                <div class="password-wrap" style="margin-bottom: 18px;">
                    <input type="password" id="regPass" name="password" class="input-box" placeholder="Create Password (min 6 chars)" minlength="6" required>
                    <button type="button" class="toggle-btn" onclick="togglePass('regPass', this)">Show</button>
                </div>

                <button type="submit" class="submit-btn" id="regSubmitBtn">
                    <?php echo $selectedRegRole === 'admin' ? 'Create Admin Account' : 'Create Student Account'; ?>
                </button>
            </form>

            <a href="index.php" class="back-home">← Back to Home</a>
        </div>
    </div>
</div>

<script>
function switchMode(mode) {
    document.getElementById("tabLogin").classList.toggle("active", mode === "login");
    document.getElementById("tabRegister").classList.toggle("active", mode === "register");
    document.getElementById("loginFormPanel").style.display = mode === "login" ? "block" : "none";
    document.getElementById("registerFormPanel").style.display = mode === "register" ? "block" : "none";
    document.getElementById("mainHeading").textContent = mode === "register" ? "Create an account" : "Good to see you";
    document.getElementById("subHeading").textContent = mode === "register" ? "Start your skill assessment journey" : "Login to your account";
}
function setRole(role) {
    document.getElementById("roleInput").value = role;
    document.getElementById("pillStudent").classList.toggle("active", role === "student");
    document.getElementById("pillAdmin").classList.toggle("active", role === "admin");
    document.getElementById("loginSubmitBtn").textContent = role === "admin" ? "Login as Admin" : "Login";
}
function setRegRole(role) {
    document.getElementById("regRoleInput").value = role;
    document.getElementById("regPillStudent").classList.toggle("active", role === "student");
    document.getElementById("regPillAdmin").classList.toggle("active", role === "admin");
    document.getElementById("regSubmitBtn").textContent = role === "admin" ? "Create Admin Account" : "Create Student Account";

    const secretWrap = document.getElementById("adminSecretWrap");
    const secretInput = document.getElementById("adminSecretInput");
    if (role === "admin") {
        secretWrap.style.display = "block";
        secretInput.required = true;
    } else {
        secretWrap.style.display = "none";
        secretInput.required = false;
        secretInput.value = "";
    }
}
function togglePass(inputId, btn) {
    const input = document.getElementById(inputId);
    input.type = input.type === "password" ? "text" : "password";
    btn.textContent = input.type === "password" ? "Show" : "Hide";
}
const steps = document.querySelectorAll(".step-item");
const dots = document.querySelectorAll(".dot");
let currentStep = 0;
function highlightStep(index) {
    currentStep = index;
    steps.forEach((step, i) => step.classList.toggle("active", i === index));
    dots.forEach((dot, i) => dot.classList.toggle("active", i === index));
}
setInterval(() => {
    currentStep = (currentStep + 1) % steps.length;
    highlightStep(currentStep);
}, 2600);
</script>
</body>
</html>