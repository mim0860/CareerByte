<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "config/db.php";

$message = "";
$messageType = "error";
$activeTab = $_POST["form_mode"] ?? ($_GET["mode"] ?? "login");
$selectedRole = $_POST["role"] ?? "student";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $mode = $_POST["form_mode"] ?? "login";

    if ($mode === "register") {
        // REGISTRATION LOGIC
        $name     = trim($_POST["name"] ?? "");
        $email    = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        if ($name == "" || $email == "" || $password == "") {
            $message = "Please fill in all fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";
        } elseif (strlen($password) < 6) {
            $message = "Password must be at least 6 characters.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            try {
                $sql = "INSERT INTO users (name, email, password) VALUES (?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "sss", $name, $email, $hashedPassword);
                mysqli_stmt_execute($stmt);

                $message = "Account created successfully! Please log in.";
                $messageType = "success";
                $activeTab = "login";
                mysqli_stmt_close($stmt);
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1062) {
                    $message = "This email is already registered.";
                } else {
                    $message = "Registration failed. Please try again.";
                }
            }
        }
    } else {
        // LOGIN LOGIC
        $role     = $_POST["role"] ?? "student";
        $email    = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        if ($role === "admin") {
            if ($email === "admin@careerbyte.com" && $password === "admin123") {
                session_regenerate_id(true);
                $_SESSION["admin_logged_in"] = true;
                $_SESSION["admin_name"] = "Super Admin";
                header("Location: admin_dashboard.php");
                exit();
            } else {
                $message = "Incorrect Admin email or password.";
            }
        } else {
            $sql = "SELECT * FROM users WHERE email = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($user = mysqli_fetch_assoc($result)) {
                if (password_verify($password, $user["password"])) {
                    session_regenerate_id(true);
                    $_SESSION["user_id"] = $user["id"];
                    $_SESSION["user_name"] = $user["name"];
                    $_SESSION["user_email"] = $user["email"];

                    header("Location: dashboard.php");
                    exit();
                } else {
                    $message = "Incorrect email or password.";
                }
            } else {
                $message = "Incorrect email or password.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>CareerByte | Smart Career & Skill Platform</title>
<link rel="icon" type="image/png" href="assets/favicon.png">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | Login & Register</title>
    <link rel="stylesheet" href="assets/css/register.css?v=4">
</head>

<body>

<div class="auth-card">

    <!-- LEFT ROYAL PURPLE ANIMATED STEPS PANEL -->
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


    <!-- RIGHT WHITE FORM PANEL -->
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

            <!-- Login / Register Switcher Tabs -->
            <div class="mode-tabs">
                <button type="button" id="tabLogin" class="mode-tab <?php echo $activeTab === 'login' ? 'active' : ''; ?>" onclick="switchMode('login')">
                    Login
                </button>
                <button type="button" id="tabRegister" class="mode-tab <?php echo $activeTab === 'register' ? 'active' : ''; ?>" onclick="switchMode('register')">
                    Register
                </button>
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

                <!-- Student vs Admin Selector -->
                <div class="role-row">
                    <span class="role-label">Continue as:</span>
                    <div class="role-pills">
                        <button type="button" id="pillStudent" class="role-pill <?php echo $selectedRole === 'student' ? 'active' : ''; ?>" onclick="setRole('student')">
                            Student
                        </button>
                        <button type="button" id="pillAdmin" class="role-pill <?php echo $selectedRole === 'admin' ? 'active' : ''; ?>" onclick="setRole('admin')">
                            Admin
                        </button>
                    </div>
                </div>

                <div class="admin-hint" id="adminHint" style="display: <?php echo $selectedRole === 'admin' ? 'block' : 'none'; ?>;">
                    Demo Admin: admin@careerbyte.com | Pass: admin123
                </div>

                <input type="email" name="email" class="input-box" placeholder="Email" required>

                <div class="password-wrap">
                    <input type="password" id="loginPass" name="password" class="input-box" placeholder="Password" required>
                    <button type="button" class="toggle-btn" onclick="togglePass('loginPass', this)">Show</button>
                </div>

                <div class="forgot-row" id="forgotRow" style="display: <?php echo $selectedRole === 'admin' ? 'none' : 'block'; ?>;">
                    <a href="forgot-password.php">Forgot password?</a>
                </div>

                <button type="submit" class="submit-btn" id="loginSubmitBtn">
                    <?php echo $selectedRole === 'admin' ? 'Login as Admin' : 'Login'; ?>
                </button>
            </form>

            <!-- REGISTER FORM -->
            <form method="POST" action="" id="registerFormPanel" class="form-panel" style="display: <?php echo $activeTab === 'register' ? 'block' : 'none'; ?>;">
                <input type="hidden" name="form_mode" value="register">

                <input type="text" name="name" class="input-box" placeholder="Full Name" required>
                <input type="email" name="email" class="input-box" placeholder="Email" required>

                <div class="password-wrap" style="margin-bottom: 18px;">
                    <input type="password" id="regPass" name="password" class="input-box" placeholder="Create Password (min 6 chars)" minlength="6" required>
                    <button type="button" class="toggle-btn" onclick="togglePass('regPass', this)">Show</button>
                </div>

                <button type="submit" class="submit-btn">Create Account</button>
            </form>

            <a href="index.php" class="back-home">← Back to Home</a>

        </div>
    </div>

</div>

<script>
// 1. Switch between Login and Register tabs smoothly
function switchMode(mode) {
    const tabLogin = document.getElementById("tabLogin");
    const tabRegister = document.getElementById("tabRegister");
    const loginPanel = document.getElementById("loginFormPanel");
    const registerPanel = document.getElementById("registerFormPanel");
    const mainHeading = document.getElementById("mainHeading");
    const subHeading = document.getElementById("subHeading");

    if (mode === "register") {
        tabRegister.classList.add("active");
        tabLogin.classList.remove("active");
        loginPanel.style.display = "none";
        registerPanel.style.display = "block";
        mainHeading.textContent = "Create an account";
        subHeading.textContent = "Start your skill assessment journey";
    } else {
        tabLogin.classList.add("active");
        tabRegister.classList.remove("active");
        registerPanel.style.display = "none";
        loginPanel.style.display = "block";
        mainHeading.textContent = "Good to see you";
        subHeading.textContent = "Login to your account";
    }
}

// 2. Switch between Student and Admin roles
function setRole(role) {
    document.getElementById("roleInput").value = role;
    const pillStudent = document.getElementById("pillStudent");
    const pillAdmin = document.getElementById("pillAdmin");
    const adminHint = document.getElementById("adminHint");
    const forgotRow = document.getElementById("forgotRow");
    const loginSubmitBtn = document.getElementById("loginSubmitBtn");

    if (role === "admin") {
        pillAdmin.classList.add("active");
        pillStudent.classList.remove("active");
        adminHint.style.display = "block";
        forgotRow.style.display = "none";
        loginSubmitBtn.textContent = "Login as Admin";
    } else {
        pillStudent.classList.add("active");
        pillAdmin.classList.remove("active");
        adminHint.style.display = "none";
        forgotRow.style.display = "block";
        loginSubmitBtn.textContent = "Login";
    }
}

// 3. Show / Hide Password
function togglePass(inputId, btn) {
    const input = document.getElementById(inputId);
    if (input.type === "password") {
        input.type = "text";
        btn.textContent = "Hide";
    } else {
        input.type = "password";
        btn.textContent = "Show";
    }
}

// 4. Auto-highlight 4-Step Journey Animation
const steps = document.querySelectorAll(".step-item");
const dots = document.querySelectorAll(".dot");
let currentStep = 0;

function highlightStep(index) {
    currentStep = index;
    steps.forEach((step, i) => {
        step.classList.toggle("active", i === index);
    });
    dots.forEach((dot, i) => {
        dot.classList.toggle("active", i === index);
    });
}

setInterval(() => {
    currentStep = (currentStep + 1) % steps.length;
    highlightStep(currentStep);
}, 2600);
</script>

</body>
</html>