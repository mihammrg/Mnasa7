<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . "/config/db.php";

// التحقق من صلاحيات المدير
if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
    header("Location: login.php");
    exit;
}

// إعدادات الموقع
$siteName = "مبادرة الحملات التطوعية";

// دوال مساعدة
function safeCount(PDO $pdo, string $table): int
{
    try {
        return (int) $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
    } catch (Throwable $exception) {
        return 0;
    }
}

function uploadProjectImage(array $file, string $prefix): ?string
{
    if (($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ["image/jpeg", "image/png", "image/webp", "image/gif"];
    $mime = mime_content_type($file["tmp_name"]);
    if (!in_array($mime, $allowed, true)) {
        return null;
    }
    $uploadDir = __DIR__ . "/uploads/projects/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $filename = $prefix . "_" . uniqid("", true) . "." . ($ext ?: "jpg");
    $targetPath = $uploadDir . $filename;
    if (!move_uploaded_file($file["tmp_name"], $targetPath)) {
        return null;
    }
    return "uploads/projects/" . $filename;
}

// إنشاء جدول المشاريع إذا لم يكن موجوداً
$pdo->exec("CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(255) NOT NULL,
    before_image VARCHAR(255) NOT NULL,
    after_image VARCHAR(255) NOT NULL,
    project_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// إضافة عمود project_date إذا لم يكن موجوداً
try {
    $pdo->exec("ALTER TABLE projects ADD COLUMN project_date DATE NULL");
} catch (Throwable $e) {
    // العمود موجود مسبقًا
}

// متغيرات الصفحة
$section = $_GET["section"] ?? "donations";
$region = trim($_GET["region"] ?? "");
$adminError = "";
$adminSuccess = "";

// تصنيفات الحالات
$donationStatusLabels = [
    "pending_receipt" => "جاري الاستلام",
    "received" => "تم الاستلام",
];

$effortStatusLabels = [
    "pending_approval" => "غير معتمد",
    "approved" => "معتمد",
];

$reportStatusLabels = [
    "pending" => "قيد المراجعة",
    "rejected" => "مرفوض",
    "accepted" => "تم القبول",
    "in_progress" => "جاري التنفيذ",
    "completed" => "تم التنفيذ",
];

// دالة مساعدة لإعادة التوجيه
function redirectToSection($section, $region) {
    header("Location: admin.php?section=" . urlencode($section) . 
           ($region !== "" ? "&region=" . urlencode($region) : ""));
    exit;
}

// معالجة الطلبات
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $mode = $_POST["mode"] ?? "";

    // تحديث حالة التبرع
    if ($mode === "donation_status") {
        $id = (int) ($_POST["id"] ?? 0);
        $newStatus = $_POST["new_status"] ?? "";
        if ($id > 0 && in_array($newStatus, ["pending_receipt", "received"], true)) {
            $stmt = $pdo->prepare("UPDATE donations SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $id]);
            redirectToSection($section, $region);
        }
    }
    
    // حذف تبرع
    if ($mode === "donation_delete") {
        $id = (int) ($_POST["id"] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM donations WHERE id = ?");
            $stmt->execute([$id]);
            redirectToSection($section, $region);
        }
    }

    // تحديث حالة مجهود
    if ($mode === "effort_status") {
        $id = (int) ($_POST["id"] ?? 0);
        $newStatus = $_POST["new_status"] ?? "";
        if ($id > 0 && in_array($newStatus, ["pending_approval", "approved"], true)) {
            $stmt = $pdo->prepare("UPDATE efforts SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $id]);
            redirectToSection($section, $region);
        }
    }
    
    // حذف مجهود
    if ($mode === "effort_delete") {
        $id = (int) ($_POST["id"] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM efforts WHERE id = ?");
            $stmt->execute([$id]);
            redirectToSection($section, $region);
        }
    }

    // تحديث حالة بلاغ
    if ($mode === "report_status") {
        $id = (int) ($_POST["id"] ?? 0);
        $newStatus = $_POST["new_status"] ?? "";
        $allowed = ["pending", "rejected", "accepted", "in_progress", "completed"];
        if ($id > 0 && in_array($newStatus, $allowed, true)) {
            $stmt = $pdo->prepare("UPDATE reports SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $id]);
            redirectToSection($section, $region);
        }
    }
    
    // حذف بلاغ
    if ($mode === "report_delete") {
        $id = (int) ($_POST["id"] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM reports WHERE id = ?");
            $stmt->execute([$id]);
            redirectToSection($section, $region);
        }
    }

    // إضافة مشروع
    if ($mode === "add_project") {
        $title = trim($_POST["title"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $location = trim($_POST["location"] ?? "");
        $projectDate = trim($_POST["project_date"] ?? "");
        $before = $_FILES["before_image"] ?? [];
        $after = $_FILES["after_image"] ?? [];
        
        if ($title === "" || $description === "" || $location === "" || $projectDate === "") {
            $adminError = "يرجى تعبئة كل بيانات المشروع بما فيها تاريخ التنفيذ.";
            $section = "projects";
        } else {
            $beforePath = uploadProjectImage($before, "before");
            $afterPath = uploadProjectImage($after, "after");
            if ($beforePath === null || $afterPath === null) {
                $adminError = "يرجى رفع صور صحيحة (jpg, png, webp, gif).";
                $section = "projects";
            } else {
                $stmt = $pdo->prepare("INSERT INTO projects (title, description, location, before_image, after_image, project_date) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $description, $location, $beforePath, $afterPath, $projectDate]);
                header("Location: admin.php?section=projects&project_saved=1");
                exit;
            }
        }
    }

    // حذف مشروع
    if ($mode === "delete_project") {
        $projectId = (int) ($_POST["project_id"] ?? 0);
        if ($projectId > 0) {
            $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
            $stmt->execute([$projectId]);
            header("Location: admin.php?section=projects&project_deleted=1");
            exit;
        }
    }
}

// عرض رسائل النجاح
if (isset($_GET["project_saved"])) {
    $adminSuccess = "تمت إضافة المشروع بنجاح.";
}
if (isset($_GET["project_deleted"])) {
    $adminSuccess = "تم حذف المشروع بنجاح.";
}

// جلب البيانات
$donations = $efforts = $reports = $projects = [];

try {
    // جلب التبرعات
    $sqlD = "SELECT * FROM donations";
    $params = [];
    if ($region !== "") {
        $sqlD .= " WHERE location LIKE :region";
        $params["region"] = "%" . $region . "%";
    }
    $sqlD .= " ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sqlD);
    $stmt->execute($params);
    $donations = $stmt->fetchAll();

    // جلب المجهودات
    $sqlE = "SELECT * FROM efforts";
    $paramsE = [];
    if ($region !== "") {
        $sqlE .= " WHERE location LIKE :region";
        $paramsE["region"] = "%" . $region . "%";
    }
    $sqlE .= " ORDER BY created_at DESC";
    $stmtE = $pdo->prepare($sqlE);
    $stmtE->execute($paramsE);
    $efforts = $stmtE->fetchAll();

    // جلب البلاغات
    $sqlR = "SELECT * FROM reports";
    $paramsR = [];
    if ($region !== "") {
        $sqlR .= " WHERE location LIKE :region";
        $paramsR["region"] = "%" . $region . "%";
    }
    $sqlR .= " ORDER BY created_at DESC";
    $stmtR = $pdo->prepare($sqlR);
    $stmtR->execute($paramsR);
    $reports = $stmtR->fetchAll();

    // جلب المشاريع
    $projects = $pdo->query("SELECT * FROM projects ORDER BY created_at DESC")->fetchAll();
    
} catch (PDOException $exception) {
    $adminError = "حدث خطأ في قاعدة البيانات: " . $exception->getMessage();
}

// إحصائيات سريعة
$totalDonations = safeCount($pdo, "donations");
$totalEfforts = safeCount($pdo, "efforts");
$totalReports = safeCount($pdo, "reports");
$totalProjects = safeCount($pdo, "projects");

$receivedMoney = 0.0;
$unreceivedMoney = 0.0;
try {
    $receivedMoney = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM donations WHERE status = 'received'")->fetchColumn();
    $unreceivedMoney = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM donations WHERE status = 'pending_receipt'")->fetchColumn();
} catch (Throwable $e) {
    $receivedMoney = 0.0;
    $unreceivedMoney = 0.0;
}

// التحقق من القسم المطلوب
$allowedSections = ["donations", "efforts", "reports", "projects"];
if (!in_array($section, $allowedSections, true)) {
    $section = "donations";
}

$navQs = $region !== "" ? "&region=" . urlencode($region) : "";
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - <?= htmlspecialchars($siteName) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Tajawal', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        .admin-sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: #e2e8f0;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.2);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .sidebar-brand {
            padding: 30px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
        }

        .sidebar-brand .logo-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .sidebar-brand .logo-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid #22c55e;
            color: #22c55e;
            font-size: 28px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
        }

        .sidebar-brand .home-brand-name {
            font-size: 1.2rem;
            font-weight: 800;
            color: #f8fafc;
            letter-spacing: 0.02em;
        }

        .sidebar-brand .name {
            font-size: 0.88rem;
            font-weight: 600;
            color: #94a3b8;
            line-height: 1.4;
        }

        .sidebar-nav {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-nav li {
            margin: 5px 15px;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 18px;
            color: #cbd5e1;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .sidebar-nav a:hover {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
            transform: translateX(-5px);
        }

        .sidebar-nav a.active {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            box-shadow: 0 4px 15px rgba(34, 197, 94, 0.3);
        }

        .sidebar-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-footer a {
            display: block;
            padding: 10px;
            color: #94a3b8;
            text-decoration: none;
            text-align: center;
            border-radius: 8px;
            transition: all 0.3s ease;
            margin-bottom: 8px;
        }

        .sidebar-footer a:hover {
            background: rgba(255, 255, 255, 0.05);
            color: white;
        }

        .sidebar-footer .logout {
            color: #ef4444;
        }

        .sidebar-footer .logout:hover {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .admin-main {
            flex: 1;
            margin-right: 280px;
            padding: 30px;
            min-height: 100vh;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .stat-card {
            background: white;
            border-radius: 14px;
            padding: 14px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.09);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            text-align: center;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #22c55e, #16a34a);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
        }

        .stat-card .stat-value {
            font-size: 1.6rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 6px;
        }

        .stat-card .stat-label {
            color: #64748b;
            font-size: 0.82rem;
            font-weight: 500;
        }

        .panel {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .panel-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .panel-header h2 {
            color: #1e293b;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .filter-form {
            background: #f8fafc;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .filter-form .form-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-form label {
            display: block;
            margin-bottom: 8px;
            color: #475569;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .filter-form input {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .filter-form input:focus {
            outline: none;
            border-color: #22c55e;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
        }

        .filter-form button {
            padding: 10px 25px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(34, 197, 94, 0.3);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
        }

        th {
            padding: 15px;
            text-align: right;
            font-weight: 700;
            color: #475569;
            border-bottom: 2px solid #e2e8f0;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        tr:hover {
            background: #f8fafc;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-align: center;
        }

        .badge-success {
            background: #dcfce7;
            color: #166534;
        }

        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-info {
            background: #dbeafe;
            color: #1e40af;
        }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 0 3px;
        }

        .btn-sm {
            padding: 4px 10px;
            font-size: 0.7rem;
        }

        .btn-success {
            background: #22c55e;
            color: white;
        }

        .btn-success:hover {
            background: #16a34a;
            transform: translateY(-1px);
        }

        .btn-warning {
            background: #f59e0b;
            color: white;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .btn-secondary {
            background: #64748b;
            color: white;
        }

        .btn-group {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .project-form {
            display: grid;
            gap: 20px;
            margin-bottom: 30px;
        }

        .form-row {
            display: grid;
            gap: 10px;
        }

        .form-row label {
            font-weight: 600;
            color: #475569;
        }

        .form-row input,
        .form-row textarea {
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .form-row input:focus,
        .form-row textarea:focus {
            outline: none;
            border-color: #22c55e;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
        }

        .projects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .project-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }

        .project-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }

        .project-images {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2px;
            background: #f1f5f9;
        }

        .project-images img {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }

        .project-info {
            padding: 20px;
            text-align: center;
        }

        .project-info form {
            display: flex;
            justify-content: center;
        }

        .project-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
        }

        .project-date {
            font-size: 0.8rem;
            color: #22c55e;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .project-location {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 12px;
        }

        .project-description {
            font-size: 0.85rem;
            color: #475569;
            line-height: 1.5;
            margin-bottom: 15px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            border-right: 4px solid #22c55e;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-right: 4px solid #ef4444;
        }

        .report-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 10px;
            cursor: pointer;
        }

        .map-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #3b82f6;
            text-decoration: none;
            font-size: 0.8rem;
        }

        @media (max-width: 768px) {
            .admin-sidebar {
                transform: translateX(100%);
                position: fixed;
                z-index: 2000;
            }

            .admin-main {
                margin-right: 0;
                padding: 15px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .projects-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="sidebar-brand">
            <div class="logo-wrap home-brand">
                <div class="logo-icon">
                    <i class="fas fa-hands-helping" aria-hidden="true"></i>
                </div>
                <span class="home-brand-name">منصة مبادرة</span>
            </div>
            <div class="name"><?= htmlspecialchars($siteName) ?></div>
        </div>
        <ul class="sidebar-nav">
            <li><a class="<?= $section === "donations" ? "active" : "" ?>" href="admin.php?section=donations<?= $navQs ?>">💰 إدارة التبرعات</a></li>
            <li><a class="<?= $section === "efforts" ? "active" : "" ?>" href="admin.php?section=efforts<?= $navQs ?>">🤝 إدارة المتطوعين</a></li>
            <li><a class="<?= $section === "reports" ? "active" : "" ?>" href="admin.php?section=reports<?= $navQs ?>">📋 إدارة البلاغات</a></li>
            <li><a class="<?= $section === "projects" ? "active" : "" ?>" href="admin.php?section=projects<?= $navQs ?>">🏗️ المشاريع المنفذة</a></li>
        </ul>
        <div class="sidebar-footer">
            <a href="index.php" target="_blank">🏠 العودة للموقع</a>
            <a class="logout" href="logout.php">🚪 تسجيل خروج</a>
        </div>
    </aside>

    <main class="admin-main">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= number_format(round($receivedMoney), 0) ?> د.ل</div>
                <div class="stat-label">💰 إجمالي التبرعات المستلمة</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= number_format(round($unreceivedMoney), 0) ?> د.ل</div>
                <div class="stat-label">⏳ تبرعات قيد الاستلام</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $totalReports ?></div>
                <div class="stat-label">📋 إجمالي البلاغات</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $totalProjects ?></div>
                <div class="stat-label">🏗️ المشاريع المنفذة</div>
            </div>
        </div>

        <?php if ($adminError !== ""): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($adminError) ?></div>
        <?php endif; ?>
        
        <?php if ($adminSuccess !== ""): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($adminSuccess) ?></div>
        <?php endif; ?>

        <?php if ($section === "donations"): ?>
            <div class="panel">
                <div class="panel-header">
                    <h2>💰 إدارة التبرعات المالية</h2>
                </div>
                
                <form method="get" class="filter-form">
                    <input type="hidden" name="section" value="donations">
                    <div class="form-group">
                        <label>🔍 بحث حسب المنطقة</label>
                        <input type="text" name="region" value="<?= htmlspecialchars($region) ?>" placeholder="أدخل اسم المنطقة...">
                    </div>
                    <div class="form-group">
                        <button type="submit">🔍 بحث</button>
                    </div>
                </form>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>الاسم</th>
                                <th>رقم الجوال</th>
                                <th>المبلغ</th>
                                <th>المنطقة</th>
                                <th>الملاحظات</th>
                                <th>الحالة</th>
                                <th>تاريخ التبرع</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($donations) === 0): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 40px;">📭 لا توجد تبرعات حالياً</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($donations as $row): ?>
                                    <?php $status = $row["status"] ?? "pending_receipt"; ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($row["name"]) ?></strong></td>
                                        <td dir="ltr"><?= htmlspecialchars($row["phone"]) ?></td>
                                        <td><strong><?= number_format(round((float) ($row["amount"] ?? 0)), 0) ?> د.ل</strong></td>
                                        <td><?= htmlspecialchars($row["location"]) ?></td>
                                        <td><?= htmlspecialchars(substr($row["note"] ?? "", 0, 50)) ?></td>
                                        <td>
                                            <span class="badge <?= $status === "received" ? "badge-success" : "badge-warning" ?>">
                                                <?= htmlspecialchars($donationStatusLabels[$status]) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($row["created_at"]) ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <?php if ($status === "pending_receipt"): ?>
                                                    <form method="post" style="display: inline;">
                                                        <input type="hidden" name="mode" value="donation_status">
                                                        <input type="hidden" name="id" value="<?= $row["id"] ?>">
                                                        <input type="hidden" name="new_status" value="received">
                                                        <button type="submit" class="btn btn-success btn-sm">✅ تم الاستلام</button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="post" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا التبرع؟')">
                                                    <input type="hidden" name="mode" value="donation_delete">
                                                    <input type="hidden" name="id" value="<?= $row["id"] ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">🗑️ حذف</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($section === "efforts"): ?>
            <div class="panel">
                <div class="panel-header">
                    <h2>🤝 إدارة المتطوعين</h2>
                </div>
                
                <form method="get" class="filter-form">
                    <input type="hidden" name="section" value="efforts">
                    <div class="form-group">
                        <label>🔍 بحث حسب المنطقة</label>
                        <input type="text" name="region" value="<?= htmlspecialchars($region) ?>" placeholder="أدخل اسم المنطقة...">
                    </div>
                    <div class="form-group">
                        <button type="submit">🔍 بحث</button>
                    </div>
                </form>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>الاسم</th>
                                <th>رقم الجوال</th>
                                <th>المنطقة</th>
                                <th>المهارات/الملاحظات</th>
                                <th>الحالة</th>
                                <th>تاريخ التسجيل</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($efforts) === 0): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 40px;">📭 لا توجد طلبات تطوع حالياً</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($efforts as $row): ?>
                                    <?php $status = $row["status"] ?? "pending_approval"; ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($row["name"]) ?></strong></td>
                                        <td dir="ltr"><?= htmlspecialchars($row["phone"]) ?></td>
                                        <td><?= htmlspecialchars($row["location"]) ?></td>
                                        <td><?= htmlspecialchars(substr($row["note"] ?? "", 0, 50)) ?></td>
                                        <td>
                                            <span class="badge <?= $status === "approved" ? "badge-success" : "badge-warning" ?>">
                                                <?= htmlspecialchars($effortStatusLabels[$status]) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($row["created_at"]) ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <?php if ($status !== "approved"): ?>
                                                    <form method="post" style="display: inline;">
                                                        <input type="hidden" name="mode" value="effort_status">
                                                        <input type="hidden" name="id" value="<?= $row["id"] ?>">
                                                        <input type="hidden" name="new_status" value="approved">
                                                        <button type="submit" class="btn btn-success btn-sm">✅ اعتماد</button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="post" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا المتطوع؟')">
                                                    <input type="hidden" name="mode" value="effort_delete">
                                                    <input type="hidden" name="id" value="<?= $row["id"] ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">🗑️ حذف</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($section === "reports"): ?>
            <div class="panel">
                <div class="panel-header">
                    <h2>📋 إدارة البلاغات التطوعية</h2>
                </div>
                
                <div class="alert alert-info" style="margin-bottom: 20px;">
                    💡 البيانات تصل من صفحة «إبلاغ عن حملة» في الموقع الرئيسي. يمكنك قبول أو رفض البلاغ، وبعد القبول يمكن تغيير الحالة إلى "جاري التنفيذ" ثم "تم التنفيذ".
                </div>

                <form method="get" class="filter-form">
                    <input type="hidden" name="section" value="reports">
                    <div class="form-group">
                        <label>🔍 بحث حسب المنطقة</label>
                        <input type="text" name="region" value="<?= htmlspecialchars($region) ?>" placeholder="أدخل اسم المنطقة...">
                    </div>
                    <div class="form-group">
                        <button type="submit">🔍 بحث</button>
                    </div>
                </form>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>الاسم</th>
                                <th>رقم الجوال</th>
                                <th>المنطقة</th>
                                <th>رابط الموقع</th>
                                <th>الصورة</th>
                                <th>الوصف</th>
                                <th>الحالة</th>
                                <th>تاريخ الإبلاغ</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($reports) === 0): ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 40px;">📭 لا توجد بلاغات حالياً</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reports as $row): ?>
                                    <?php 
                                    $status = $row["status"] ?? "pending";
                                    $badgeClass = "badge-warning";
                                    if ($status === "rejected") $badgeClass = "badge-danger";
                                    elseif ($status === "accepted") $badgeClass = "badge-info";
                                    elseif ($status === "in_progress") $badgeClass = "badge-warning";
                                    elseif ($status === "completed") $badgeClass = "badge-success";
                                    ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($row["name"]) ?></strong></td>
                                        <td dir="ltr"><?= htmlspecialchars($row["phone"]) ?></td>
                                        <td><?= htmlspecialchars($row["location"]) ?></td>
                                        <td>
                                            <?php if (!empty($row["map_link"])): ?>
                                                <a href="<?= htmlspecialchars($row["map_link"]) ?>" target="_blank" class="map-link">🗺️ فتح الخريطة</a>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($row["image_path"])): ?>
                                                <a href="<?= htmlspecialchars($row["image_path"]) ?>" target="_blank">
                                                    <img class="report-image" src="<?= htmlspecialchars($row["image_path"]) ?>" alt="صورة البلاغ">
                                                </a>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                        <td style="max-width: 200px;"><?= nl2br(htmlspecialchars(substr($row["note"] ?? "", 0, 80))) ?></td>
                                        <td>
                                            <span class="badge <?= $badgeClass ?>">
                                                <?= htmlspecialchars($reportStatusLabels[$status]) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($row["created_at"]) ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <?php if ($status === "pending"): ?>
                                                    <form method="post" style="display: inline;">
                                                        <input type="hidden" name="mode" value="report_status">
                                                        <input type="hidden" name="id" value="<?= $row["id"] ?>">
                                                        <input type="hidden" name="new_status" value="accepted">
                                                        <button type="submit" class="btn btn-success btn-sm">✅ قبول</button>
                                                    </form>
                                                    <form method="post" style="display: inline;">
                                                        <input type="hidden" name="mode" value="report_status">
                                                        <input type="hidden" name="id" value="<?= $row["id"] ?>">
                                                        <input type="hidden" name="new_status" value="rejected">
                                                        <button type="submit" class="btn btn-danger btn-sm">❌ رفض</button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <?php if ($status === "accepted"): ?>
                                                    <form method="post" style="display: inline;">
                                                        <input type="hidden" name="mode" value="report_status">
                                                        <input type="hidden" name="id" value="<?= $row["id"] ?>">
                                                        <input type="hidden" name="new_status" value="in_progress">
                                                        <button type="submit" class="btn btn-warning btn-sm">⚙️ جاري التنفيذ</button>
                                                    </form>
                                                    <form method="post" style="display: inline;">
                                                        <input type="hidden" name="mode" value="report_status">
                                                        <input type="hidden" name="id" value="<?= $row["id"] ?>">
                                                        <input type="hidden" name="new_status" value="completed">
                                                        <button type="submit" class="btn btn-success btn-sm">✅ تم التنفيذ</button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <?php if ($status === "in_progress"): ?>
                                                    <form method="post" style="display: inline;">
                                                        <input type="hidden" name="mode" value="report_status">
                                                        <input type="hidden" name="id" value="<?= $row["id"] ?>">
                                                        <input type="hidden" name="new_status" value="completed">
                                                        <button type="submit" class="btn btn-success btn-sm">✅ تم التنفيذ</button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <form method="post" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا البلاغ؟')">
                                                    <input type="hidden" name="mode" value="report_delete">
                                                    <input type="hidden" name="id" value="<?= $row["id"] ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">🗑️ حذف</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php else: /* قسم المشاريع */ ?>
            <div class="panel">
                <div class="panel-header">
                    <h2>🏗️ إدارة المشاريع المنفذة</h2>
                </div>

                <!-- نموذج إضافة مشروع جديد -->
                <div style="background: #f8fafc; padding: 25px; border-radius: 15px; margin-bottom: 30px;">
                    <h3 style="margin-bottom: 20px; color: #1e293b;">➕ إضافة مشروع جديد</h3>
                    <form class="project-form" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="mode" value="add_project">
                        
                        <div class="form-row">
                            <label>🏷️ عنوان المشروع</label>
                            <input type="text" name="title" placeholder="مثال: حملة نظافة شاطئ البحر" required>
                        </div>
                        
                        <div class="form-row">
                            <label>📍 الموقع</label>
                            <input type="text" name="location" placeholder="مثال: جدة - الكورنيش" required>
                        </div>
                        
                        <div class="form-row">
                            <label>📅 تاريخ التنفيذ</label>
                            <input type="date" name="project_date" required>
                        </div>
                        
                        <div class="form-row">
                            <label>📝 وصف المشروع</label>
                            <textarea name="description" rows="4" placeholder="صف المشروع بالتفصيل..." required></textarea>
                        </div>
                        
                        <div class="form-row">
                            <label>📸 صورة قبل التنفيذ</label>
                            <input type="file" name="before_image" accept="image/*" required>
                        </div>
                        
                        <div class="form-row">
                            <label>📸 صورة بعد التنفيذ</label>
                            <input type="file" name="after_image" accept="image/*" required>
                        </div>
                        
                        <div>
                            <button type="submit" style="background: linear-gradient(135deg, #22c55e, #16a34a); color: white; padding: 12px 30px; border: none; border-radius: 10px; font-weight: 700; cursor: pointer; font-size: 1rem;">
                                ✅ حفظ المشروع
                            </button>
                        </div>
                    </form>
                </div>

                <!-- عرض المشاريع الموجودة -->
                <h3 style="margin-bottom: 20px; color: #1e293b;">📋 المشاريع المنفذة</h3>
                
                <?php if (count($projects) === 0): ?>
                    <div class="alert alert-info" style="text-align: center;">
                        📭 لا توجد مشاريع مسجلة بعد. أضف مشروعك الأول من النموذج أعلاه.
                    </div>
                <?php else: ?>
                    <div class="projects-grid">
                        <?php foreach ($projects as $project): ?>
                            <div class="project-card">
                                <div class="project-images">
                                    <img src="<?= htmlspecialchars($project["before_image"]) ?>" alt="قبل التنفيذ">
                                    <img src="<?= htmlspecialchars($project["after_image"]) ?>" alt="بعد التنفيذ">
                                </div>
                                <div class="project-info">
                                    <div class="project-title"><?= htmlspecialchars($project["title"]) ?></div>
                                    <?php if (!empty($project["project_date"])): ?>
                                        <div class="project-date">📅 <?= htmlspecialchars($project["project_date"]) ?></div>
                                    <?php endif; ?>
                                    <div class="project-location">📍 <?= htmlspecialchars($project["location"]) ?></div>
                                    <div class="project-description"><?= nl2br(htmlspecialchars(substr($project["description"], 0, 120))) ?>...</div>
                                    <form method="post" onsubmit="return confirm('هل أنت متأكد من حذف هذا المشروع؟')">
                                        <input type="hidden" name="mode" value="delete_project">
                                        <input type="hidden" name="project_id" value="<?= $project["id"] ?>">
                                        <button type="submit" class="btn btn-danger">🗑️ حذف المشروع</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</div>
</body>
</html>