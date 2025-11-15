<?php
session_start();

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

// Ambil ID manga dari URL
$manga_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$manga_id) {
    die("Manga tidak ditemukan!");
}

// Query data manga
$stmt = $pdo->prepare("SELECT * FROM manga WHERE id = ?");
$stmt->execute([$manga_id]);
$manga = $stmt->fetch();

if (!$manga) {
    die("Manga tidak ditemukan!");
}

// Query chapters manga
$chapters_stmt = $pdo->prepare("SELECT * FROM chapters WHERE manga_id = ? ORDER BY chapter_number DESC");
$chapters_stmt->execute([$manga_id]);
$chapters = $chapters_stmt->fetchAll();

// Fungsi Autentikasi
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == true;
}

// Fungsi Rating
function addRating($manga_id, $user_id, $rating) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO ratings (manga_id, user_id, rating)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE rating = ?, updated_at = NOW()
        ");
        return $stmt->execute([$manga_id, $user_id, $rating, $rating]);
    } catch (PDOException $e) {
        error_log("Rating error: " . $e->getMessage());
        return false;
    }
}

function getAverageRating($manga_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating FROM ratings WHERE manga_id = ?");
    $stmt->execute([$manga_id]);
    $result = $stmt->fetch();
    return $result['avg_rating'] ? round($result['avg_rating'], 1) : 0;
}

function getUserRating($manga_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT rating FROM ratings WHERE manga_id = ? AND user_id = ?");
    $stmt->execute([$manga_id, $user_id]);
    $result = $stmt->fetch();
    return $result ? $result['rating'] : 0;
}

function getRatingCount($manga_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM ratings WHERE manga_id = ?");
    $stmt->execute([$manga_id]);
    $result = $stmt->fetch();
    return $result['count'];
}

// Toggle Theme
if (isset($_GET['theme'])) {
    $_SESSION['theme'] = $_GET['theme'];
    header("Location: " . str_replace("?theme=" . $_GET['theme'], "", $_SERVER['REQUEST_URI']));
    exit();
}

// Default Theme
if (!isset($_SESSION['theme'])) {
    $_SESSION['theme'] = 'light';
}

$theme = $_SESSION['theme'];
$theme_class = $theme === 'dark' ? 'bg-dark text-light' : 'bg-light';

// Avatar default
$default_avatar = "data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAiIGhlaWdodD0iMzAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjMwIiBoZWlnaHQ9IjMwIiBmaWxsPSIjN2MzYWVkIi8+PHRleHQgeD0iMTUiIHk9IjE1IiBmb250LWZhbWlseT0iQXJpYWwsIHNhbnMtc2VyaWYiIGZvbnQtc2l6ZT0iMTIiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGRvbWluYW50LWJhc2VsaW5lPSJtaWRkbGUiIGZpbGw9IndoaXRlIj5VPC90ZXh0Pjwvc3ZnPg==";
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($manga['title']); ?> - MangaRead</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.3/font/bootstrap-icons.css">
    <style>
        body {
            background-color: var(--bs-body-bg);
            font-family: 'Nunito', sans-serif;
            transition: all 0.3s;
        }
        .manga-cover-large {
            width: 100%;
            max-width: 300px;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,0.15);
        }
        .genre-badge {
            display: inline-block;
            background-color: #e9ecef;
            color: #4e73df;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            margin: 0.2rem;
        }
        .star-rating {
            font-size: 24px;
            cursor: pointer;
        }
        .star-rating .star {
            color: #ddd;
            transition: color 0.2s;
        }
        .star-rating .star.active { color: #ffc107; }
    </style>
</head>
<body class="<?= $theme_class; ?>">

<?php include 'header.php'; ?>  <!-- ✅ hanya pakai navbar dari header.php -->

<div class="container mt-4">
    <div class="manga-info-section">
        <div class="row">
            <div class="col-md-4 text-center">
                <?php if (!empty($manga['cover_url'])): ?>
                    <img src="../Backend/uploads/covers/<?= htmlspecialchars($manga['cover_url']); ?>" 
                         alt="<?= htmlspecialchars($manga['title']); ?>" 
                         class="manga-cover-large mb-3">
                <?php else: ?>
                    <div class="manga-cover-large mb-3 bg-light d-flex align-items-center justify-content-center">
                        <span>No Cover</span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-md-8">
                <h1><?= htmlspecialchars($manga['title']); ?></h1>
                <p class="text-muted">Oleh: <?= htmlspecialchars($manga['author'] ?: 'Tidak diketahui'); ?></p>

                <div>
                    <?php foreach (explode(',', $manga['genre']) as $genre): 
                        $genre_trimmed = trim($genre);?>
                        <a href="index.php?action=search&keyword=<?= urlencode(trim($genre)); ?>" class="genre-badge text-decoration-none">
                            <?= htmlspecialchars(trim($genre)); ?>
                        </a>
                    <?php endforeach; ?>

                </div>

                <div class="mt-3">
                    <h5>Deskripsi</h5>
                    <p><?= nl2br(htmlspecialchars($manga['description'] ?: 'Tidak ada deskripsi')); ?></p>
                </div>

                <!-- Rating -->
                <div class="rating-section mt-4">
                    <h5>Rating</h5>
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <span id="average_rating" class="fs-2 text-warning fw-bold">
                                <?= htmlspecialchars(getAverageRating($manga['id']) ?: '0.0'); ?>
                            </span>
                            <span class="text-muted">/5</span><br>
                            <small id="rating_count" class="text-muted">
                                <?= getRatingCount($manga['id']); ?> penilaian
                            </small>
                        </div>

                        <?php if (isLoggedIn()): ?>
                            <div class="user-rating ms-3">
                                <p class="mb-1">Beri rating:</p>
                                <div class="star-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="star <?= $i <= getUserRating($manga['id'], $_SESSION['user_id']) ? 'active' : ''; ?>" 
                                              data-rating="<?= $i ?>" 
                                              onclick="rateManga(<?= $manga['id'] ?>, <?= $i ?>)">★</span>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-0 ms-3">
                                <a href="login.php">Login</a> untuk memberikan rating
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (isLoggedIn()): ?>
                    <a href="add_favorite.php?manga_id=<?= $manga['id']; ?>" class="btn btn-outline-danger mt-3">
                        <i class="bi bi-heart me-1"></i> Tambah ke Favorit
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="chapter-list mt-4">
        <h3>Daftar Chapter</h3>
        <div class="list-group">
            <?php if (count($chapters) > 0): ?>
                <?php foreach ($chapters as $chapter): 
                    $page_count = 0;
                    if (!empty($chapter['pages'])) {
                        $pages = json_decode($chapter['pages'], true);
                        if (is_array($pages)) $page_count = count($pages);
                    }
                ?>
                <a href="read_chapter.php?chapter_id=<?= $chapter['id']; ?>" 
                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <div><strong>Chapter <?= $chapter['chapter_number']; ?></strong>
                        <?= !empty($chapter['title']) ? ' - ' . htmlspecialchars($chapter['title']) : ''; ?>
                    </div>
                    <?php if ($page_count > 0): ?>
                        <span class="badge bg-primary"><?= $page_count; ?> halaman</span>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-info">Belum ada chapter untuk manga ini.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?> <!-- ✅ hanya satu footer -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Fungsi Rating AJAX
function rateManga(mangaId, rating) {
    const stars = document.querySelectorAll('.star-rating .star');
    stars.forEach((s, i) => s.classList.toggle('active', i < rating));

    fetch('rate_manga.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `manga_id=${mangaId}&rating=${rating}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            document.getElementById('average_rating').textContent = data.average_rating;
            document.getElementById('rating_count').textContent = data.rating_count + ' penilaian';
            showAlert('Rating berhasil disimpan!', 'success');
        } else showAlert('Gagal menyimpan rating', 'danger');
    })
    .catch(() => showAlert('Terjadi kesalahan', 'danger'));
}

function showAlert(message, type) {
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show mt-2`;
    alert.innerHTML = `${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
    document.querySelector('.rating-section').prepend(alert);
    setTimeout(() => alert.remove(), 3000);
}
</script>
</body>
</html>
