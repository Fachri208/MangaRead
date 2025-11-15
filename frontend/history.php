<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Koneksi Database
$host = 'localhost';
$dbname = 'manga';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

$user_id = $_SESSION['user_id'];

// Ambil history user
$sql = "
    SELECT h.*, m.title AS manga_title, c.chapter_number
    FROM history h
    JOIN manga m ON h.manga_id = m.id
    JOIN chapters c ON h.chapter_id = c.id
    WHERE h.user_id = ?
    ORDER BY h.last_read_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <title>History - MangaRead</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <?php include 'header.php'; ?>
    <h2 class="mb-4"><i class="bi bi-clock-history me-2"></i>History Baca</h2>

    <?php if (empty($history)): ?>
        <div class="alert alert-info">Belum ada history baca.</div>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($history as $item): ?>
                <a href="read.php?chapter_id=<?= $item['chapter_id']; ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <div>
                        <strong><?= htmlspecialchars($item['manga_title']); ?></strong><br>
                        <small>Chapter <?= $item['chapter_number']; ?></small>
                    </div>
                    <span class="badge bg-secondary"><?= $item['last_read_at']; ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <a href="index.php" class="btn btn-secondary mt-4">Kembali ke Beranda</a>
</div>
<?php include 'footer.php'; ?>
</body>
</html>
