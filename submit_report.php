<?php
declare(strict_types=1);
require_once __DIR__ . "/../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../report.php");
    exit;
}

$name = trim($_POST["name"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$location = trim($_POST["location"] ?? "");
$mapLink = trim($_POST["map_link"] ?? "");
$note = trim($_POST["note"] ?? "");

if ($name === "" || $phone === "" || $location === "" || $mapLink === "" || !isset($_FILES["image"])) {
    die("الرجاء تعبئة جميع الحقول المطلوبة.");
}

if (!filter_var($mapLink, FILTER_VALIDATE_URL)) {
    die("رابط الموقع غير صالح.");
}

$image = $_FILES["image"];
if ($image["error"] !== UPLOAD_ERR_OK) {
    die("حدث خطأ أثناء رفع الصورة.");
}

$allowedMimeTypes = ["image/jpeg", "image/png", "image/webp", "image/gif"];
$detectedMime = mime_content_type($image["tmp_name"]);

if (!in_array($detectedMime, $allowedMimeTypes, true)) {
    die("نوع الصورة غير مدعوم.");
}

$extension = pathinfo($image["name"], PATHINFO_EXTENSION);
$safeName = uniqid("report_", true) . "." . strtolower($extension ?: "jpg");
$destination = __DIR__ . "/../uploads/" . $safeName;

if (!move_uploaded_file($image["tmp_name"], $destination)) {
    die("تعذر حفظ الصورة.");
}

$stmt = $pdo->prepare("INSERT INTO reports (name, phone, location, map_link, image_path, note, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
$stmt->execute([$name, $phone, $location, $mapLink, "uploads/" . $safeName, $note]);

header("Location: ../success.php?type=report");
exit;
