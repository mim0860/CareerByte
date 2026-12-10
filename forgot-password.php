<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$status = $_GET["status"] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | Forgot Password</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #F4F2FA;
            color: #1E193B;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            background: #FFFFFF;
            width: 100%;
            max-width: 440px;
            border-radius: 22px;
            padding: 38px 34px;
            border: 1px solid #E6E1F5;
            box-shadow: 0 16px 42px rgba(109, 40, 217, 0.08);
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
        }
        .brand h2 { font-size: 23px; font-weight: 800; color: #1E193B; }
        .brand span { color: #7C3AED; }
        h1 { font-size: 24px; margin-bottom: 6px; color: #1E193B; }
        p.sub { font-size: 13.5px; color: #6E688A; margin-bottom: 22px; line-height: 1.5; }
        .alert {
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 16px;
            line-height: 1.5;
        }
        .alert.success { background: #DCFCE7; color: #15803D; }
        .alert.error { background: #FEE2E2; color: #B91C1C; }
        label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 7px;
            color: #1E193B;
        }
        input {
            width: 100%;
            height: 46px;
            border: 1.5px solid #E6E1F5;
            border-radius: 11px;
            padding: 0 14px;
            font-size: 14px;
            background: #FAF9FE;
            margin-bottom: 18px;
            outline: none;
        }
        input:focus {
            border-color: #8B5CF6;
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.12);
        }
        button {
            width: 100%;
            height: 47px;
            border: none;
            border-radius: 11px;
            background: #7C3AED;
            color: #FFFFFF;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.25s ease;
        }
        button:hover { background: #6D28D9; }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            font-weight: 600;
            color: #6E688A;
            text-decoration: none;
        }
        .back-link:hover { color: #7C3AED; }
    </style>
</head>
<body>
    <div class="card">
        <div class="brand">
            <svg width="28" height="28" viewBox="0 0 40 40" fill="none">
                <circle cx="16" cy="14" r="4.5" fill="#8B5CF6"/>
                <path d="M7 16C9.5 22 14 23.5 16 23.5C18 23.5 22.5 22 25 16C23.5 23.5 19.5 27.5 16 34C15.5 28.5 12 25 7 16Z" fill="#6D28D9"/>
                <path d="M29 4L30.6 8.4L35 10L30.6 11.6L29 16L27.4 11.6L23 10L27.4 8.4L29 4Z" fill="#FBBF24"/>
            </svg>
            <h2>Career<span>Byte</span></h2>
        </div>

        <h1>Forgot Password?</h1>
        <p class="sub">Enter your registered email address and we will send you a password reset link.</p>

        <?php if ($status === "sent"): ?>
            <div class="alert success">
                If an account exists with that email, a password reset link has been sent to your inbox!
            </div>
        <?php elseif ($status === "invalid"): ?>
            <div class="alert error">Please enter a valid email address.</div>
        <?php elseif ($status === "mail_error"): ?>
            <div class="alert error">Could not send email. Please check your SMTP App Password settings.</div>
        <?php endif; ?>

        <form action="send-reset-link.php" method="POST">
            <label for="email">Registered Email</label>
            <input type="email" id="email" name="email" placeholder="you@example.com" required>
            <button type="submit">Send Reset Link →</button>
        </form>

        <a href="login.php" class="back-link">← Back to Login</a>
    </div>
</body>
</html>