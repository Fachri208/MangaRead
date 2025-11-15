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

// Ambil daftar favorit user
$sql = "
    SELECT f.id, m.id AS manga_id, m.title, m.cover_url, m.description
    FROM favorites f
    JOIN manga m ON f.manga_id = m.id
    WHERE f.user_id = ?
    ORDER BY f.id DESC
";



$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <title>Favorit - MangaRead</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<?php include 'header.php'; ?>
<body class="bg-light">
<div class="container py-5">
    <h2 class="mb-4"><i class="bi bi-heart me-2"></i>Manga Favorit Saya</h2>
<div class="row">
    <?php foreach ($favorites as $fav): ?>
        <div class="col-md-3">
            <div class="card mb-4">
                <img src="../backend/uploads/covers/<?= htmlspecialchars($fav['cover_url']); ?>" 
                     class="card-img-top" 
                     alt="<?= htmlspecialchars($fav['title']); ?>" 
                     style="height: 250px; object-fit: cover;">
                <div class="card-body">
                    <h5 class="card-title"><?= htmlspecialchars($fav['title']); ?></h5>
                    <p class="card-text">
                        <?= htmlspecialchars(mb_strimwidth($fav['description'], 0, 80, "...")); ?>
                    </p>
                    <a href="manga.php?id=<?= $fav['manga_id']; ?>" class="btn btn-primary btn-sm">Read</a>
                    <a href="remove_favorite.php?id=<?= $fav['id']; ?>" 
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Hapus dari favorit?');">
                       Remove
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php if (empty($favorites)): ?>
    <p class="text-muted">Belum ada manga favorit.</p>
<?php endif; ?>
    <a href="index.php" class="btn btn-secondary mt-4">Kembali ke Beranda</a>
</div>
<?php include 'footer.php'; ?>
</body>
</html>
