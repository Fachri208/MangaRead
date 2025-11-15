<?php
session_start();

// Pastikan user login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if (!isset($_GET['manga_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$manga_id = (int) $_GET['manga_id'];

// Koneksi Database
$host = 'localhost';
$dbname = 'manga';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Insert ke tabel favorites
    $stmt = $pdo->prepare("INSERT IGNORE INTO favorites (user_id, manga_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $manga_id]);

    header("Location: favorites.php");
    exit();

} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
