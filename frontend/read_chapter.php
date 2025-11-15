<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

include '../config.php'; // config.php harus pakai MySQLi ($db)

// Fungsi untuk menambah komentar
function addComment($chapter_id, $user_id, $comment) {
    global $db;
    
    $stmt = $db->prepare("INSERT INTO chapter_comments (chapter_id, user_id, comment) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $chapter_id, $user_id, $comment);
    return $stmt->execute();
}

// Fungsi untuk mendapatkan komentar
function getComments($chapter_id) {
    global $db;
    
    $stmt = $db->prepare("
        SELECT cc.*, u.username, u.avatar_url 
        FROM chapter_comments cc 
        JOIN users u ON cc.user_id = u.id 
        WHERE cc.chapter_id = ? 
        ORDER BY cc.created_at DESC
    ");
    $stmt->bind_param("i", $chapter_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $comments = [];
    while ($row = $result->fetch_assoc()) {
        $comments[] = $row;
    }
    return $comments;
}

// Fungsi untuk menghitung jumlah komentar
function getCommentCount($chapter_id) {
    global $db;
    
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM chapter_comments WHERE chapter_id = ?");
    $stmt->bind_param("i", $chapter_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    return $result['count'];
}

$chapter_id = isset($_GET['chapter_id']) ? (int)$_GET['chapter_id'] : 0;

if (!$chapter_id) {
    die("Chapter tidak ditemukan!");
}

// Query data chapter dan manga
$chapter_query = mysqli_query($db, 
    "SELECT c.*, m.title as manga_title 
     FROM chapters c 
     JOIN manga m ON c.manga_id = m.id 
     WHERE c.id = $chapter_id"
);

if (mysqli_num_rows($chapter_query) === 0) {
    die("Chapter tidak ditemukan!");
}

$chapter = mysqli_fetch_assoc($chapter_query);

// Decode JSON dari kolom 'pages'
$pages = [];
if (!empty($chapter['pages'])) {
    $pages = json_decode($chapter['pages'], true);
    if (!is_array($pages)) {
        $pages = [];
    }
}

if (empty($user_id) || !is_numeric($user_id)) {
    die("Error: user_id tidak valid atau belum login!");
}

// Simpan riwayat baca
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $manga_id = $chapter['manga_id'];

    $sql = "INSERT INTO history (user_id, manga_id, chapter_id, last_read_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE chapter_id = VALUES(chapter_id), last_read_at = NOW()";

    $stmt = mysqli_prepare($db, $sql);
    mysqli_stmt_bind_param($stmt, "iii", $user_id, $manga_id, $chapter_id);
    mysqli_stmt_execute($stmt);
}

// Tentukan tema
$theme = $_SESSION['theme'] ?? 'light';
$theme_class = $theme === 'dark' ? 'bg-dark text-light' : 'bg-light';

// Form komentar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment']) && isset($_SESSION['user_id'])) {
    $comment = trim($_POST['comment']);
    
    if (!empty($comment)) {
        if (addComment($chapter_id, $_SESSION['user_id'], $comment)) {
            $comment_message = "Komentar berhasil dikirim!";
        } else {
            $comment_message = "Gagal mengirim komentar!";
        }
    } else {
        $comment_message = "Komentar tidak boleh kosong!";
    }
}

// Ambil komentar untuk chapter ini
$comments = getComments($chapter_id);
$comment_count = getCommentCount($chapter_id);
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <title>Chapter <?= $chapter['chapter_number'] ?> - <?= $chapter['manga_title'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.3/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #f8f9fc;
            --text-dark: #5a5c69;
        }
        [data-bs-theme="dark"] {
            --secondary-color: #2d3035;
            --text-dark: #d9d9d9;
        }
        body {
            background-color: var(--secondary-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-dark);
        }
        .container { max-width: 800px; margin: 0 auto; padding-top: 80px; }
        .chapter-header, .chapter-pages, .comments-section, .navigation {
            background: var(--bs-body-bg);
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        .manga-page { max-width: 100%; display: block; margin: 0 auto 10px; border-radius: 5px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .navbar-brand { font-weight: 800; color: #0d47a1 !important; font-size: 1.8rem; }
        .transparent-navbar { background: transparent !important; box-shadow: none; padding: 10px 20px; }
        .transparent-navbar .nav-link { color: black; font-weight: 600; text-shadow: 1px 1px 4px rgba(0,0,0,0.6); }
        .transparent-navbar .nav-link:hover { color: #00acfcff; }
        .comment-item { background: var(--secondary-color); border: 1px solid rgba(0,0,0,0.1) !important; }
        .comment-form textarea { resize: vertical; min-height: 80px; }
        .comment-item.new-comment { animation: highlight 2s ease-in-out; }
        @keyframes highlight { 0% { background-color: rgba(78, 115, 223, 0.1);} 100% { background-color: var(--secondary-color);} }
    </style>
</head>
<body class="<?php echo $theme_class; ?>">

<nav class="navbar navbar-expand-lg fixed-top transparent-navbar" id="mainNavbar">
    <div class="container-fluid d-flex justify-content-between">
        <a class="navbar-brand fw-bold" href="index.php">MangaRead</a>
        <div class="d-flex">
            <a class="nav-link me-3" href="index.php">Beranda</a>
            <a class="nav-link" href="manga_detail.php?id=<?= $chapter['manga_id'] ?>">Kembali ke Manga</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="chapter-header">
        <h1><?= htmlspecialchars($chapter['manga_title']) ?></h1>
        <h2>Chapter <?= $chapter['chapter_number'] ?>: <?= htmlspecialchars($chapter['title'] ?: 'No Title') ?></h2>
        <p>Total Halaman: <?= count($pages) ?></p>
    </div>
    
    <div class="chapter-pages">
        <?php if (count($pages) > 0): ?>
            <?php foreach ($pages as $index => $page): ?>
                <img src="../backend/uploads/page/<?= htmlspecialchars($page) ?>" alt="Page <?= $index + 1 ?>" class="manga-page" loading="lazy">
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-warning">
                <p>Halaman tidak tersedia untuk chapter ini.</p>
                <p>Data pages: <?= htmlspecialchars($chapter['pages']) ?></p>
            </div>
        <?php endif; ?>
    </div>

    <div class="comments-section mt-5">
        <h4>Komentar (<?= $comment_count ?>)</h4>
        <?php if (isset($_SESSION['user_id'])): ?>
        <div class="comment-form mb-4">
            <form method="POST">
                <div class="mb-3">
                    <label for="comment" class="form-label">Tambah Komentar</label>
                    <textarea class="form-control" id="comment" name="comment" rows="3" required></textarea>
                </div>
                <button type="submit" name="submit_comment" class="btn btn-primary">
                    <i class="bi bi-send"></i> Kirim Komentar
                </button>
            </form>
        </div>
        <?php else: ?>
        <div class="alert alert-info">
            <a href="login.php" class="alert-link">Login</a> untuk menambahkan komentar
        </div>
        <?php endif; ?>

        <div class="comments-list">
            <?php if (count($comments) > 0): ?>
                <?php foreach ($comments as $comment): ?>
                <div class="comment-item mb-4 p-3 border rounded">
                    <div class="d-flex align-items-start">
                        <div class="me-3">
                            <?php if (!empty($comment['avatar_url'])): ?>
                                <img src="../<?= $comment['avatar_url'] ?>" class="rounded-circle" width="40" height="40">
                            <?php else: ?>
                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width:40px;height:40px;">
                                    <?= strtoupper(substr($comment['username'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between mb-2">
                                <strong><?= htmlspecialchars($comment['username']) ?></strong>
                                <small class="text-muted"><?= date('d M Y H:i', strtotime($comment['created_at'])) ?></small>
                            </div>
                            <p class="mb-0"><?= nl2br(htmlspecialchars($comment['comment'])) ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-chat-dots display-4"></i>
                    <p class="mt-2">Belum ada komentar. Jadilah yang pertama!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="navigation">
        <a href="manga_detail.php?id=<?= $chapter['manga_id'] ?>" class="btn btn-primary">← Kembali ke Daftar Chapter</a>
    </div>
</div>

<footer class="mt-5 py-3">
    <div class="container text-center">
        <small>&copy; 2023 MangaRead. All rights reserved.</small>
    </div>
</footer>
</body>
</html>
