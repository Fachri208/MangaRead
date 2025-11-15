<?php
session_start();

// Koneksi Database (PDO)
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

// ---------------- Fungsi ----------------
function getAllManga() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM manga ORDER BY created_at DESC LIMIT 12");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPopularManga() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM manga ORDER BY rating DESC LIMIT 8");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function searchManga($keyword) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT * FROM manga 
        WHERE title LIKE ? OR author LIKE ? OR genre LIKE ?
        ORDER BY created_at DESC
    ");
    $searchTerm = "%$keyword%";
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------------- Auth Helper ----------------
function isGuest() {
    return !isset($_SESSION['user_id']) && !isset($_SESSION['admin_id']);
}
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == true;
}

// ---------------- Proses Login ----------------
function loginUser($username, $password) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, username, password, avatar_url FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['avatar_url'] = $user['avatar_url'];
        $_SESSION['is_admin'] = false;
        return true;
    }
    return false;
}

function loginAdmin($username, $password) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, username, password FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['username'] = $admin['username'];
        $_SESSION['is_admin'] = true;
        return true;
    }
    return false;
}

// ---------------- Variabel Utama ----------------
$action = $_GET['action'] ?? 'home';
$message = '';
$manga_list = [];
$search_results = [];

// ---------------- Form Handler ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login_user'])) {
        $message = loginUser($_POST['username'], $_POST['password']) 
            ? "Login berhasil!" 
            : "Username atau password salah!";
    } elseif (isset($_POST['login_admin'])) {
        if (loginAdmin($_POST['username'], $_POST['password'])) {
            header("Location: admin.php");
            exit();
        } else {
            $message = "Username atau password admin salah!";
        }
    } elseif (isset($_POST['search'])) {
        $search_results = searchManga($_POST['keyword']);
    }
}

// ---------------- Logout ----------------
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

// ---------------- Toggle Tema ----------------
if (isset($_GET['theme'])) {
    $_SESSION['theme'] = $_GET['theme'];
    header("Location: index.php");
    exit();
}
if (!isset($_SESSION['theme'])) {
    $_SESSION['theme'] = 'light';
}
$theme = $_SESSION['theme'];
$theme_class = $theme === 'dark' ? 'bg-dark text-light' : 'bg-light';

// ---------------- Search & Home ----------------
$action = $_GET['action'] ?? 'home';
$keyword = trim($_GET['keyword'] ?? '');
$manga_list = [];
$search_results = [];

$popular_manga = getPopularManga();

if (!empty($keyword)) {
    // Jika user melakukan pencarian berdasarkan judul, pengarang, atau genre
    $stmt = $pdo->prepare("
        SELECT * FROM manga 
        WHERE title LIKE ? 
           OR author LIKE ? 
           OR genre LIKE ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute(['%' . $keyword . '%', '%' . $keyword . '%', '%' . $keyword . '%']);
    $search_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $action = 'search';
} else {
    // Jika tidak ada pencarian, tampilkan semua manga
    $manga_list = getAllManga();
}


// ---------------- Variabel Tambahan ----------------
$hero_image_url = "http://localhost/MangaRead/frontend/assets/background/char_semua_anime.jpeg";
$default_avatar = "data:image/svg+xml;base64,..."; // (dipersingkat)
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MangaRead - Temukan Manga Terbaik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.3/font/bootstrap-icons.css">
    <style>
        .navbar .btn {
        border-radius: 8px;
        transition: all 0.3s ease;
        }

        .navbar .btn-outline-primary:hover {
        background-color: #0d6efd;
        color: white;
        }

        .navbar .btn-primary:hover {
        background-color: #0b5ed7;
        }

        :root {
            --primary-color: #4e73df;
            --secondary-color: #f8f9fc;
            --accent-color: #e74a3b;
            --text-dark: #5a5c69;
            --card-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }
        
        [data-bs-theme="dark"] {
            --secondary-color: #2d3035;
            --text-dark: #d9d9d9;
        }
        
        body {
            background-color: var(--secondary-color);
            font-family: 'Nunito', sans-serif;
            color: var(--text-dark);
            transition: all 0.3s;
        }
        
        .navbar {
            background-color: var(--bs-body-bg);
            box-shadow: var(--card-shadow);
            padding: 1rem 2rem;
        }
        
        .navbar-brand {
            font-weight: 800;
            font-size: 1.8rem;
            color: var(--primary-color);
        }
        
        .nav-link {
            color: var(--text-dark);
            font-weight: 600;
            margin: 0 10px;
        }
        
        .nav-link:hover {
            color: var(--primary-color);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #2e59d9;
            border-color: #2e59d9;
        }
        
        .hero-section {
            background: linear-gradient(rgba(78, 115, 223, 0.85), rgba(78, 115, 223, 0.95)), url('<?php echo $hero_image_url; ?>');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 5rem 0;
            margin-bottom: 3rem;
            text-align: center;
            border-radius: 10px;
        }
        
        .section-title {
            position: relative;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
            font-weight: 700;
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background-color: var(--primary-color);
        }
        
        .manga-card {
            background: var(--bs-card-bg);
            border-radius: 10px;
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
            box-shadow: var(--card-shadow);
            height: 100%;
        }
        
        .manga-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 2rem 0 rgba(58, 59, 69, 0.2);
        }
        
        .manga-cover {
            height: 250px;
            overflow: hidden;
        }
        
        .manga-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }
        
        .manga-card:hover .manga-cover img {
            transform: scale(1.05);
        }
        
        .manga-info {
            padding: 1.5rem;
        }
        
        .manga-title {
            font-weight: 700;
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }
        
        .manga-author {
            color: #858796;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        .manga-genres {
            margin-bottom: 1rem;
        }
        
        .genre-badge {
            display: inline-block;
            background-color: var(--secondary-color);
            color: var(--primary-color);
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .manga-rating {
            color: #f39c12;
            font-weight: 600;
        }
        
        .footer {
            background-color: var(--bs-body-bg);
            padding: 3rem 0;
            margin-top: 3rem;
            box-shadow: 0 -0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }
        
        .theme-switch {
            cursor: pointer;
            font-size: 1.2rem;
        }
        
        .genre-button {
            transition: all 0.3s;
        }
        
        .genre-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .avatar-img {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
        }
        
        /* Style untuk link di manga card */
        .manga-card a {
            text-decoration: none;
            color: inherit;
        }
        
        .manga-card a:hover {
            color: var(--primary-color);
        }

        /* pastikan form tidak menimpa dropdown */
        form.d-flex.me-3 {
        position: relative !important;
        z-index: 1 !important;
        }

        /* form-control dan tombol search juga diturunkan */
        form.d-flex.me-3 .form-control,
        form.d-flex.me-3 .btn {
        position: relative !important;
        z-index: 1 !important;
        }

        /* dropdown menu dinaikkan */
        .dropdown-menu {
        position: absolute !important;
        top: 100% !important;
        right: 0 !important;
        margin-top: 5px !important;
        z-index: 1055 !important; /* lebih tinggi dari form dan navbar */
        }

        /* pastikan navbar tidak menimpa dropdown */
        .navbar {
        overflow: visible !important;
        }

        /* ini opsional, tapi bagus untuk keamanan posisi */
        .nav-item.dropdown {
        position: relative !important;
        }
    </style>
    <style>
/* --- FIX DROPDOWN TIDAK TERPOTONG --- */

/* Pastikan semua header/nav tidak memotong konten dropdown */
header, nav, .navbar, .navbar-container {
  overflow: visible !important;
}

/* Dropdown harus di atas semua elemen lain */
.dropdown-menu {
  position: absolute !important;
  z-index: 99999 !important;
}

/* Pastikan dropdown tidak nempel ke elemen bawahnya */
.navbar .dropdown-menu {
  margin-top: 10px !important;
}

/* Kalau kamu punya form search, turunkan z-index-nya agar dropdown di atas */
form.d-flex {
  position: relative !important;
  z-index: 1 !important;
}

/* Navbar utamanya dinaikkan agar di atas hero section */
nav.navbar {
  z-index: 10000 !important;
  position: relative !important;
}

/* Pastikan parent dropdown punya posisi relatif */
.nav-item.dropdown {
  position: relative !important;
}
</style>

</head>
<body class="<?php echo $theme_class; ?>">
    <!-- Navigation Bar -->
     <?php include 'header.php'; ?>
        <div class="container">
        <?php if (!empty($genre_filter)): ?>
    <div class="alert alert-info text-center mt-3">
        Menampilkan manga dengan genre: <strong><?= htmlspecialchars($genre_filter) ?></strong>
        <a href="index.php" class="ms-2 text-danger text-decoration-none">❌ Hapus filter</a>
    </div>
<?php endif; ?>

    <!-- Message Alert -->
    <?php if (!empty($message)): ?>
    <div class="container mt-3">
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="container">
        <?php if ($action === 'home'): ?>
        <!-- Hero Section -->
        <section class="hero-section">
            <div class="container">
                <h1 class="display-4 fw-bold mb-4">Temukan Manga Terbaik</h1>
                <p class="lead mb-5">Jelajahi koleksi manga terluas dengan ribuan chapter yang update setiap hari</p>
                
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <form method="GET" action="index.php">
                            <input type="hidden" name="action" value="search">
                            <div class="input-group">
                                <input type="text" class="form-control form-control-lg" name="keyword" placeholder="Cari manga atau pengarang...">
                                <button class="btn btn-primary btn-lg" type="submit">
                                    <i class="bi bi-search"></i> Cari
                                </button>
                            </div>
                        </form>

                        
                        <!-- Genre Buttons -->
                        <div class="mt-4 d-flex flex-wrap justify-content-center">
                            <a href="?action=search&keyword=Action" class="btn btn-outline-light genre-button m-1">Action</a>
                            <a href="?action=search&keyword=Adventure" class="btn btn-outline-light genre-button m-1">Adventure</a>
                            <a href="?action=search&keyword=Comedy" class="btn btn-outline-light genre-button m-1">Comedy</a>
                            <a href="?action=search&keyword=Drama" class="btn btn-outline-light genre-button m-1">Drama</a>
                            <a href="?action=search&keyword=Fantasy" class="btn btn-outline-light genre-button m-1">Fantasy</a>
                            <a href="?action=search&keyword=Romance" class="btn btn-outline-light genre-button m-1">Romance</a>
                            <a href="?action=search&keyword=Horror" class="btn btn-outline-light genre-button m-1">Horror</a>
                            <a href="?action=search&keyword=Mystery" class="btn btn-outline-light genre-button m-1">Mystery</a>
                            <a href="?action=search&keyword=School" class="btn btn-outline-light genre-button m-1">School</a>
                            <a href="?action=search&keyword=Psychological" class="btn btn-outline-light genre-button m-1">Psychological</a>
                        </div>
                        <?php if (!empty($search_results)) : ?>
    <div class="row mt-4">
        <?php foreach ($search_results as $manga) : ?>
            <div class="col-md-3 mb-4">
                <div class="card bg-dark text-white">
                    <img src="uploads/<?php echo $manga['cover']; ?>" class="card-img-top" alt="<?php echo $manga['title']; ?>">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo $manga['title']; ?></h5>
                        <p class="card-text"><?php echo $manga['genre']; ?></p>
                        <a href="read_manga.php?id=<?php echo $manga['id']; ?>" class="btn btn-primary">Read</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php elseif (isset($_GET['action']) && $_GET['action'] === 'search') : ?>
    <p class="text-center mt-4">No results found for "<?php echo htmlspecialchars($_GET['keyword']); ?>"</p>
<?php endif; ?>

                    </div>
                </div>
            </div>
        </section>

        <!-- Popular Manga Section -->
        <section class="mb-5">
            <h2 class="section-title">Manga Populer</h2>
            <div class="row">
                <?php foreach ($popular_manga as $manga_item): ?>
                <div class="col-md-3 col-6 mb-4">
                    <div class="manga-card">
                        <a href="manga_detail.php?id=<?= $manga_item['id'] ?>" class="text-decoration-none">
                            <div class="manga-cover">
                                <img src="../backend/uploads/covers/<?php echo $manga_item['cover_url']; ?>" 
                                     alt="<?php echo htmlspecialchars($manga_item['title']); ?>">
                            </div>
                        </a>
                        <div class="manga-info">
                            <a href="manga_detail.php?id=<?= $manga_item['id'] ?>" class="text-decoration-none">
                                <h3 class="manga-title"><?php echo htmlspecialchars($manga_item['title']); ?></h3>
                            </a>
                            <div class="manga-author"><?php echo htmlspecialchars($manga_item['author']); ?></div>
                            <div class="manga-genres">
                                <?php 
                                if (!empty($manga_item['genre'])) {
                                    $genres = explode(',', $manga_item['genre']);
                                    foreach ($genres as $genre): 
                                ?>
                                <span class="genre-badge"><?php echo trim($genre); ?></span>
                                <?php 
                                    endforeach;
                                }
                                ?>
                            </div>
                            <div class="manga-rating">
                                <i class="bi bi-star-fill"></i> <?php echo number_format($manga_item['rating'], 1); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Latest Manga Section -->
        <section class="mb-5">
            <h2 class="section-title">Manga Terbaru</h2>
            <div class="row">
                <?php foreach ($manga_list as $manga_item): ?>
                <div class="col-md-2 col-4 mb-4">
                    <div class="manga-card">
                        <a href="manga_detail.php?id=<?= $manga_item['id'] ?>" class="text-decoration-none">
                            <div class="manga-cover">
                                <img src="../backend/uploads/covers/<?php echo $manga_item['cover_url']; ?>" 
                                     alt="<?php echo htmlspecialchars($manga_item['title']); ?>">
                            </div>
                        </a>
                        <div class="manga-info">
                            <a href="manga_detail.php?id=<?= $manga_item['id'] ?>" class="text-decoration-none">
                                <h3 class="manga-title"><?php echo htmlspecialchars($manga_item['title']); ?></h3>
                            </a>
                            <div class="manga-rating">
                                <i class="bi bi-star-fill"></i> <?php echo number_format($manga_item['rating'], 1); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <?php elseif ($action === 'search'): ?>
        <!-- Search Results -->
        <section class="mb-5">
            <h2 class="section-title">Hasil Pencarian</h2>
            <?php if (count($search_results) > 0): ?>
            <div class="row">
                <?php foreach ($search_results as $manga_item): ?>
                <div class="col-md-3 col-6 mb-4">
                    <div class="manga-card">
                        <a href="manga_detail.php?id=<?= $manga_item['id'] ?>" class="text-decoration-none">
                            <div class="manga-cover">
                                <img src="../Backend/uploads/covers/<?php echo $manga_item['cover_url']; ?>" 
                                     alt="<?php echo htmlspecialchars($manga_item['title']); ?>">
                            </div>
                        </a>
                        <div class="manga-info">
                            <a href="manga_detail.php?id=<?= $manga_item['id'] ?>" class="text-decoration-none">
                                <h3 class="manga-title"><?php echo htmlspecialchars($manga_item['title']); ?></h3>
                            </a>
                            <div class="manga-author"><?php echo htmlspecialchars($manga_item['author']); ?></div>
                            <div class="manga-genres">
                                <?php 
                                if (!empty($manga_item['genre'])) {
                                    $genres = explode(',', $manga_item['genre']);
                                    foreach ($genres as $genre): 
                                ?>
                                <span class="genre-badge"><?php echo trim($genre); ?></span>
                                <?php 
                                    endforeach;
                                }
                                ?>
                            </div>
                            <div class="manga-rating">
                                <i class="bi bi-star-fill"></i> <?php echo number_format($manga_item['rating'], 1); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="alert alert-info">
                Tidak ada hasil ditemukan untuk pencarian Anda.
            </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>MangaRead</h5>
                    <p>Tempat terbaik untuk membaca manga online dengan pengalaman terbaik.</p>
                </div>
                <div class="col-md-2">
                    <h5>Menu</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-decoration-none">Beranda</a></li>
                        <li><a href="?action=browse" class="text-decoration-none">Jelajahi</a></li>
                        <li><a href="?action=popular" class="text-decoration-none">Populer</a></li>
                        <li><a href="?action=latest" class="text-decoration-none">Terbaru</a></li>
                    </ul>
                </div>
                <div class="col-md-2">
                    <h5>Genre</h5>
                    <ul class="list-unstyled">
                        <li><a href="?action=search&keyword=Action" class="text-decoration-none">Action</a></li>
                        <li><a href="?action=search&keyword=Adventure" class="text-decoration-none">Adventure</a></li>
                        <li><a href="?action=search&keyword=Romance" class="text-decoration-none">Romance</a></li>
                        <li><a href="?action=search&keyword=Comedy" class="text-decoration-none">Comedy</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Terhubung dengan Kami</h5>
                    <div class="d-flex gap-3 mt-3">
                        <a href="#" class="text-decoration-none"><i class="bi bi-facebook fs-4"></i></a>
                        <a href="#" class="text-decoration-none"><i class="bi bi-twitter fs-4"></i></a>
                        <a href="#" class="text-decoration-none"><i class="bi bi-instagram fs-4"></i></a>
                        <a href="#" class="text-decoration-none"><i class="bi bi-discord fs-4"></i></a>
                    </div>
                </div>
            </div>
            <hr>
        </div>
    </footer>
    <?php include 'footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fungsi untuk toggle theme
        function setTheme(theme) {
            document.documentElement.setAttribute('data-bs-theme', theme);
            localStorage.setItem('theme', theme);
        }

        // Cek preferensi theme dari localStorage
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme) {
            setTheme(savedTheme);
        }

        // Fungsi untuk menangani perubahan tema
        document.querySelector('.theme-switch').addEventListener('click', function(e) {
            e.preventDefault();
            const currentTheme = document.documentElement.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            setTheme(newTheme);
            window.location.href = `?theme=${newTheme}`;
        });
    </script>
</body>
</html>