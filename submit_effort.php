<?php
declare(strict_types=1);
require_once __DIR__ . "/../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../effort.php");
    exit;
}

$name = trim($_POST["name"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$location = trim($_POST["location"] ?? "");
$note = trim($_POST["note"] ?? "");

if ($name === "" || $phone === "" || $location === "") {
    die("الرجاء تعبئة الحقول المطلوبة بشكل صحيح.");
}

$stmt = $pdo->prepare("INSERT INTO efforts (name, phone, location, note) VALUES (?, ?, ?, ?)");
$stmt->execute([$name, $phone, $location, $note]);

header("Location: ../success.php?type=effort");
exit;
