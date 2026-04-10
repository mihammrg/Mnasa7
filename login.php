<?php
declare(strict_types=1);
session_start();

if (isset($_SESSION["admin_logged_in"]) && $_SESSION["admin_logged_in"] === true) {
    header("Location: admin.php");
    exit;
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    // Change these credentials in production.
    if ($username === "admin" && $password === "admin123") {
        $_SESSION["admin_logged_in"] = true;
        $_SESSION["admin_username"] = $username;
        header("Location: admin.php");
        exit;
    }
    $error = "بيانات الدخول غير صحيحة";
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل دخول الإدارة</title>
    <style>
        body { font-family: Tahoma, Arial, sans-serif; background: #f1f5f9; margin: 0; display: grid; place-items: center; min-height: 100vh; }
        .card { width: min(420px, 92%); background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 8px 24px rgba(15,23,42,.12); }
        h1 { margin-top: 0; font-size: 1.4rem; color: #0f172a; }
        label { display: block; margin-bottom: 10px; color: #334155; font-weight: 600; }
        input { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-top: 6px; }
        button { width: 100%; margin-top: 12px; padding: 11px; border: none; border-radius: 8px; background: #10b981; color: #fff; font-weight: 700; cursor: pointer; }
        .error { background: #fee2e2; color: #991b1b; padding: 10px; border-radius: 8px; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>دخول لوحة التحكم</h1>
        <?php if ($error !== ""): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <label>اسم المستخدم
                <input type="text" name="username" required>
            </label>
            <label>كلمة المرور
                <input type="password" name="password" required>
            </label>
            <button type="submit">دخول</button>
        </form>
    </div>
</body>
</html>
