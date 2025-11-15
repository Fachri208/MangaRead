<?php
session_start();

// Pastikan user login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: favorites.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$fav_id = (int) $_GET['id'];

// Koneksi Database
$host = 'localhost';
$dbname = 'manga';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Hapus dari tabel favorites
    $stmt = $pdo->prepare("DELETE FROM favorites WHERE id = ? AND user_id = ?");
    $stmt->execute([$fav_id, $user_id]);

    header("Location: favorites.php");
    exit();

} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
