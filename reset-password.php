<?php
include "config/db.php";

$token = $_GET["token"] ?? ($_POST["token"] ?? "");
$tokenHash = hash("sha256", $token);

$error = "";
$success = "";
$validRecord = null;

if ($token !== "") {
    $now = date("Y-m-d H:i:s");
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, email FROM password_resets 
         WHERE token_hash = ? AND expires_at > ? AND used_at IS NULL 
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "ss", $tokenHash, $now);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $validRecord = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $validRecord) {
    $newPass     = $_POST["password"] ?? "";
    $confirmPass = $_POST["confirm_password"] ?? "";

    if (strlen($newPass) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($newPass !== $confirmPass) {
        $error = "Passwords do not match.";
    } else {
        $hashedPassword = password_hash($newPass, PASSWORD_DEFAULT);
        $userEmail = $validRecord["email"];
        $resetId   = (int)$validRecord["id"];
        $usedTime  = date("Y-m-d H:i:s");

        // Update user password
        $updUser = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE email = ?");
        mysqli_stmt_bind_param($updUser, "ss", $hashedPassword, $userEmail);
        mysqli_stmt_execute($updUser);
        mysqli_stmt_close($updUser);

        // Mark token as used
        $updToken = mysqli_prepare($conn, "UPDATE password_resets SET used_at = ? WHERE id = ?");
        mysqli_stmt_bind_param($updToken, "si", $usedTime, $resetId);
        mysqli_stmt_execute($updToken);
        mysqli_stmt_close($updToken);

        $success = "Your password has been updated successfully!";
        $validRecord = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerByte | Reset Password</title>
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
        h1 { font-size: 24px; margin-bottom: 8px; color: #1E193B; }
        p.sub { font-size: 13.5px; color: #6E688A; margin-bottom: 22px; }
        .alert {
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .alert.success { background: #DCFCE7; color: #15803D; }
        .alert.error { background: #FEE2E2; color: #B91C1C; }
        label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 7px; }
        input {
            width: 100%;
            height: 46px;
            border: 1.5px solid #E6E1F5;
            border-radius: 11px;
            padding: 0 14px;
            font-size: 14px;
            background: #FAF9FE;
            margin-bottom: 16px;
            outline: none;
        }
        input:focus { border-color: #8B5CF6; background: #FFFFFF; }
        .btn {
            display: block;
            width: 100%;
            height: 47px;
            line-height: 47px;
            text-align: center;
            text-decoration: none;
            border: none;
            border-radius: 11px;
            background: #7C3AED;
            color: #FFFFFF;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn:hover { background: #6D28D9; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Set New Password</h1>

        <?php if ($success !== ""): ?>
            <div class="alert success"><?php echo htmlspecialchars($success); ?></div>
            <a href="login.php" class="btn">Go to Login →</a>

        <?php elseif (!$validRecord): ?>
            <div class="alert error">This password reset link is invalid or has expired.</div>
            <a href="forgot-password.php" class="btn">Request New Link</a>

        <?php else: ?>
            <p class="sub">Enter a strong new password for your account.</p>

            <?php if ($error !== ""): ?>
                <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                <label>New Password</label>
                <input type="password" name="password" placeholder="Minimum 6 characters" minlength="6" required>

                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" placeholder="Re-enter password" minlength="6" required>

                <button type="submit" class="btn">Update Password</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>