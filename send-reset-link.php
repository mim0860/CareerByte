<?php
include "config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: forgot-password.php");
    exit();
}

$email = trim($_POST["email"] ?? "");

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: forgot-password.php?status=invalid");
    exit();
}

$stmt = mysqli_prepare($conn, "SELECT id, name FROM users WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$user) {
    header("Location: forgot-password.php?status=notfound");
    exit();
}

$rawToken  = bin2hex(random_bytes(32));
$tokenHash = hash("sha256", $rawToken);
$expiresAt = date("Y-m-d H:i:s", time() + 1800);

$delStmt = mysqli_prepare($conn, "DELETE FROM password_resets WHERE email = ?");
mysqli_stmt_bind_param($delStmt, "s", $email);
mysqli_stmt_execute($delStmt);
mysqli_stmt_close($delStmt);

$insStmt = mysqli_prepare(
    $conn,
    "INSERT INTO password_resets (email, token_hash, expires_at) VALUES (?, ?, ?)"
);
mysqli_stmt_bind_param($insStmt, "sss", $email, $tokenHash, $expiresAt);
mysqli_stmt_execute($insStmt);
mysqli_stmt_close($insStmt);

$resetUrl = "reset-password.php?token=" . urlencode($rawToken);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | Reset Link Generated</title>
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
            padding: 36px 32px;
            border: 1px solid #E6E1F5;
            box-shadow: 0 16px 42px rgba(109, 40, 217, 0.08);
            text-align: center;
        }
        h2 { font-size: 22px; margin-bottom: 10px; color: #1E193B; }
        p { font-size: 14px; color: #6E688A; margin-bottom: 22px; line-height: 1.5; }
        .btn {
            display: inline-block;
            width: 100%;
            padding: 13px 20px;
            border-radius: 11px;
            background: #7C3AED;
            color: #FFFFFF;
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            transition: 0.25s ease;
        }
        .btn:hover { background: #6D28D9; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Reset Link Ready!</h2>
        <p>Hi <strong><?php echo htmlspecialchars($user["name"]); ?></strong>, your password reset token has been generated. Click the button below to set a new password:</p>
        <a href="<?php echo htmlspecialchars($resetUrl); ?>" class="btn">Set New Password →</a>
    </div>
</body>
</html>