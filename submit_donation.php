<?php
declare(strict_types=1);
require_once __DIR__ . "/../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../donation.php");
    exit;
}

$name = trim($_POST["name"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$amount = (float) ($_POST["amount"] ?? 0);
$location = trim($_POST["location"] ?? "");
$note = trim($_POST["note"] ?? "");

if ($name === "" || $phone === "" || $amount <= 0 || $location === "") {
    die("الرجاء تعبئة الحقول المطلوبة بشكل صحيح.");
}

$stmt = $pdo->prepare("INSERT INTO donations (name, phone, amount, location, note) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$name, $phone, $amount, $location, $note]);

header("Location: ../success.php?type=donation");
exit;
