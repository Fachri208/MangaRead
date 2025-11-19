<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===== DEBUGGING =====
error_log("🟢 ADMIN.PHP DIAKSES - " . date('Y-m-d H:i:s'));
error_log("🟢 REQUEST METHOD: " . $_SERVER['REQUEST_METHOD']);
error_log("🟢 ACTION: " . ($_GET['action'] ?? 'none'));

// Koneksi Database
$host = 'localhost';
$dbname = 'manga';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// ===== FUNGSI UTAMA =====
function isLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function login($username, $password) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, username, password FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        return true;
    }
    return false;
}

function logout() {
    session_destroy();
    header("Location: index.php");
    exit();
}

function addManga($title, $description, $cover_url, $genre, $author) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO manga (title, description, cover_url, genre, author, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $result = $stmt->execute([$title, $description, $cover_url, $genre, $author]);
        
        if ($result) {
            return $pdo->lastInsertId();
        }
        return false;
    } catch (PDOException $e) {
        error_log("Error adding manga: " . $e->getMessage());
        return false;
    }
}

function updateManga($id, $title, $description, $cover_url, $genre, $author) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE manga SET title = ?, description = ?, cover_url = ?, genre = ?, author = ? WHERE id = ?");
        return $stmt->execute([$title, $description, $cover_url, $genre, $author, $id]);
    } catch (PDOException $e) {
        error_log("Error updating manga: " . $e->getMessage());
        return false;
    }
}

function deleteManga($id) {
    global $pdo;
    try {
        $pdo->beginTransaction();
        
        // Hapus chapters terlebih dahulu
        $stmt = $pdo->prepare("DELETE FROM chapters WHERE manga_id = ?");
        $stmt->execute([$id]);
        
        // Hapus manga
        $stmt = $pdo->prepare("DELETE FROM manga WHERE id = ?");
        $result = $stmt->execute([$id]);
        
        $pdo->commit();
        return $result;
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Error deleting manga: " . $e->getMessage());
        return false;
    }
}

function addChapter($manga_id, $chapter_number, $title, $pages) {
    global $pdo;
    
    error_log("🎯 ADD_CHAPTER CALLED - manga_id: $manga_id, chapter: $chapter_number");
    
    try {
        // Validasi manga exists
        $check_manga = $pdo->prepare("SELECT id, title FROM manga WHERE id = ?");
        $check_manga->execute([$manga_id]);
        $manga = $check_manga->fetch();
        
        if (!$manga) {
            error_log("❌ MANGA_NOT_FOUND - ID: $manga_id");
            return false;
        }
        
        // Validasi input
        if (empty($manga_id) || empty($chapter_number) || !is_array($pages) || empty($pages)) {
            error_log("❌ INVALID_INPUT");
            return false;
        }
        
        // Cek duplikat
        $check_duplicate = $pdo->prepare("SELECT id FROM chapters WHERE manga_id = ? AND chapter_number = ?");
        $check_duplicate->execute([$manga_id, $chapter_number]);
        if ($check_duplicate->fetch()) {
            error_log("❌ DUPLICATE_CHAPTER");
            return false;
        }
        
        // Prepare data
        natsort($pages);
        $pages = array_values($pages);
        $pages_json = json_encode($pages);
        
        if ($pages_json === false) {
            error_log("❌ JSON_ENCODE_ERROR");
            return false;
        }
        
        // Insert data
        $sql = "INSERT INTO chapters (manga_id, chapter_number, title, pages, created_at) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        
        $success = $stmt->execute([$manga_id, $chapter_number, $title, $pages_json]);
        
        if ($success) {
            $chapter_id = $pdo->lastInsertId();
            error_log("✅ CHAPTER_CREATED - ID: $chapter_id");
            return $chapter_id;
        } else {
            $errorInfo = $stmt->errorInfo();
            error_log("❌ INSERT_FAILED: " . print_r($errorInfo, true));
            return false;
        }
        
    } catch (PDOException $e) {
        error_log("❌ PDO_EXCEPTION: " . $e->getMessage());
        return false;
    }
}

function getAllManga() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM manga ORDER BY created_at DESC");
    return $stmt->fetchAll();
}

function getMangaById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM manga WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getAllChapters($manga_id = null) {
    global $pdo;
    if ($manga_id) {
        $stmt = $pdo->prepare("SELECT * FROM chapters WHERE manga_id = ? ORDER BY chapter_number");
        $stmt->execute([$manga_id]);
    } else {
        $stmt = $pdo->query("SELECT * FROM chapters ORDER BY created_at DESC");
    }
    return $stmt->fetchAll();
}

function getTotalChaptersCount() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM chapters");
    return $stmt->fetch()['total'];
}

function getAverageRating() {
    global $pdo;
    $stmt = $pdo->query("SELECT AVG(rating) as average FROM manga WHERE rating > 0");
    $result = $stmt->fetch();
    return $result['average'] ? number_format($result['average'], 1) : '0.0';
}

function getTotalUsers() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    return $stmt->fetch()['total'];
}

// ===== PROSES FORM =====
$action = $_GET['action'] ?? 'dashboard';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("🎯 POST REQUEST DETECTED");
    
    // LOGIN
    if (isset($_POST['login'])) {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (login($username, $password)) {
            $message = "Login berhasil!";
            header("Location: admin.php?action=dashboard");
            exit();
        } else {
            $message = "Username atau password salah!";
        }
    }
    
    // ADD MANGA
    elseif (isset($_POST['add_manga'])) {
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $cover_url = $_POST['cover_url'] ?? '';
        $genre = $_POST['genre'] ?? '';
        $author = $_POST['author'] ?? '';
        
        if (empty($title) || empty($description) || empty($genre) || empty($author)) {
            $message = "Semua field wajib diisi!";
        } else {
            // Handle cover upload
            $cover_filename = '';
            if (isset($_FILES['cover_upload']) && $_FILES['cover_upload']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../backend/uploads/covers/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $cover_tmp = $_FILES['cover_upload']['tmp_name'];
                $cover_name = $_FILES['cover_upload']['name'];
                $cover_ext = strtolower(pathinfo($cover_name, PATHINFO_EXTENSION));
                $cover_filename = 'cover_' . time() . '.' . $cover_ext;
                $cover_path = $uploadDir . $cover_filename;
                
                if (move_uploaded_file($cover_tmp, $cover_path)) {
                    $cover_url = $cover_filename;
                }
            }
            
            if (addManga($title, $description, $cover_url, $genre, $author)) {
                $message = "Manga berhasil ditambahkan!";
                header("Location: admin.php?action=manage_manga");
                exit();
            } else {
                $message = "Gagal menambahkan manga!";
            }
        }
    }
    
    // UPDATE MANGA
    elseif (isset($_POST['update_manga'])) {
        $id = $_POST['id'] ?? 0;
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $cover_url = $_POST['cover_url'] ?? '';
        $genre = $_POST['genre'] ?? '';
        $author = $_POST['author'] ?? '';
        
        if (updateManga($id, $title, $description, $cover_url, $genre, $author)) {
            $message = "Manga berhasil diupdate!";
            header("Location: admin.php?action=manage_manga");
            exit();
        } else {
            $message = "Gagal mengupdate manga!";
        }
    }
    
    // ADD CHAPTER
    elseif (isset($_POST['add_chapter'])) {
        error_log("🎯 CHAPTER UPLOAD FORM DETECTED");
        
        $manga_id = (int)($_POST['manga_id'] ?? 0);
        $chapter_number = (float)($_POST['chapter_number'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        
        error_log("📝 FORM DATA - manga_id: $manga_id, chapter: $chapter_number, title: $title");
        
        // Validasi dasar
        if ($manga_id <= 0) {
            $message = "❌ Pilih manga yang valid!";
        } elseif ($chapter_number <= 0) {
            $message = "❌ Nomor chapter harus lebih dari 0!";
        } elseif (!isset($_FILES['pages']) || empty($_FILES['pages']['tmp_name'][0])) {
            $message = "❌ Pilih minimal 1 file halaman!";
        } else {
            // Upload files
            $uploadedFiles = [];
            $uploadDir = '../backend/uploads/page/';
            
            // Buat folder jika belum ada
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $successCount = 0;
            foreach ($_FILES['pages']['tmp_name'] as $index => $tmpName) {
                if ($_FILES['pages']['error'][$index] === UPLOAD_ERR_OK && !empty($tmpName)) {
                    $originalName = $_FILES['pages']['name'][$index];
                    $fileExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                    $newFilename = 'ch_' . $manga_id . '_' . $chapter_number . '_' . ($index + 1) . '_' . uniqid() . '.' . $fileExtension;
                    $destination = $uploadDir . $newFilename;
                    
                    if (move_uploaded_file($tmpName, $destination)) {
                        $uploadedFiles[] = $newFilename;
                        $successCount++;
                    }
                }
            }
            
            if ($successCount > 0) {
                $chapter_id = addChapter($manga_id, $chapter_number, $title, $uploadedFiles);
                
                if ($chapter_id) {
                    $message = "✅ Chapter berhasil ditambahkan dengan $successCount halaman!";
                    header("Location: admin.php?action=view_chapters&manga_id=$manga_id");
                    exit();
                } else {
                    $message = "❌ Gagal menyimpan chapter ke database!";
                    // Rollback: hapus file yang sudah diupload
                    foreach ($uploadedFiles as $file) {
                        if (file_exists($uploadDir . $file)) {
                            unlink($uploadDir . $file);
                        }
                    }
                }
            } else {
                $message = "❌ Tidak ada file yang berhasil diupload!";
            }
        }
    }
}

// Logout
if (isset($_GET['logout'])) {
    logout();
}

// Hapus Manga
if (isset($_GET['delete_id'])) {
    if (deleteManga($_GET['delete_id'])) {
        $message = "Manga berhasil dihapus!";
    } else {
        $message = "Gagal menghapus manga!";
    }
    header("Location: admin.php?action=manage_manga");
    exit();
}

// Hapus Chapter
if (isset($_GET['delete_chapter_id'])) {
    $stmt = $pdo->prepare("DELETE FROM chapters WHERE id = ?");
    if ($stmt->execute([$_GET['delete_chapter_id']])) {
        $message = "Chapter berhasil dihapus!";
    } else {
        $message = "Gagal menghapus chapter!";
    }
    header("Location: admin.php?action=view_chapters&manga_id=" . ($_GET['manga_id'] ?? ''));
    exit();
}

// ===== VIEW FUNCTIONS =====
function getDashboardView() {
    global $pdo;
    
    $total_manga = count(getAllManga());
    $total_chapters = getTotalChaptersCount();
    $total_users = getTotalUsers();
    $average_rating = getAverageRating();
    
    $manga_list = getAllManga();
    
    $view = '
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
    </div>

    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Manga</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">' . $total_manga . '</div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-journals fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Chapter</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">' . $total_chapters . '</div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-file-text fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Pengguna Terdaftar</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">' . $total_users . '</div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-people fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Rating Rata-rata</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">' . $average_rating . '/10</div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-star fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6>Manga Terbaru</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>Cover</th>
                                    <th>Judul</th>
                                    <th>Genre</th>
                                    <th>Tanggal Ditambahkan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>';
    
    foreach ($manga_list as $manga) {
        $cover_url = !empty($manga['cover_url']) ? '../backend/uploads/covers/' . $manga['cover_url'] : 'https://via.placeholder.com/50x70';
        
        $view .= '
                                <tr>
                                    <td><img src="' . $cover_url . '" class="img-thumbnail" width="50" alt="' . htmlspecialchars($manga['title']) . '"></td>
                                    <td>' . htmlspecialchars($manga['title']) . '</td>
                                    <td>' . htmlspecialchars($manga['genre']) . '</td>
                                    <td>' . $manga['created_at'] . '</td>
                                    <td>
                                        <a href="?action=edit_manga&id=' . $manga['id'] . '" class="btn btn-sm btn-primary"><i class="bi bi-pencil"></i></a>
                                        <a href="?action=view_chapters&manga_id=' . $manga['id'] . '" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
                                        <a href="?action=manage_manga&delete_id=' . $manga['id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Yakin ingin menghapus manga ini?\')"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>';
    }
    
    $view .= '
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>';
    
    return $view;
}

function getAddMangaView() {
    return '
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Tambah Manga Baru</h1>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="title" class="form-label">Judul Manga *</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label for="author" class="form-label">Author *</label>
                            <input type="text" class="form-control" id="author" name="author" required>
                        </div>
                        <div class="mb-3">
                            <label for="genre" class="form-label">Genre *</label>
                            <input type="text" class="form-control" id="genre" name="genre" placeholder="Action, Adventure, Comedy" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="cover_url" class="form-label">URL Cover (opsional)</label>
                            <input type="url" class="form-control" id="cover_url" name="cover_url" placeholder="https://example.com/cover.jpg">
                        </div>
                        <div class="mb-3">
                            <label for="cover_upload" class="form-label">Atau Upload Cover</label>
                            <input type="file" class="form-control" id="cover_upload" name="cover_upload" accept="image/*">
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Deskripsi *</label>
                    <textarea class="form-control" id="description" name="description" rows="5" required></textarea>
                </div>
                
                <button type="submit" name="add_manga" class="btn btn-primary">Tambah Manga</button>
                <a href="?action=manage_manga" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>';
}

function getEditMangaView() {
    if (!isset($_GET['id'])) {
        return '<div class="alert alert-danger">ID Manga tidak valid!</div>';
    }
    
    $manga = getMangaById($_GET['id']);
    if (!$manga) {
        return '<div class="alert alert-danger">Manga tidak ditemukan!</div>';
    }
    
    return '
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Edit Manga</h1>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" value="' . $manga['id'] . '">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="title" class="form-label">Judul Manga *</label>
                            <input type="text" class="form-control" id="title" name="title" value="' . htmlspecialchars($manga['title']) . '" required>
                        </div>
                        <div class="mb-3">
                            <label for="author" class="form-label">Author *</label>
                            <input type="text" class="form-control" id="author" name="author" value="' . htmlspecialchars($manga['author']) . '" required>
                        </div>
                        <div class="mb-3">
                            <label for="genre" class="form-label">Genre *</label>
                            <input type="text" class="form-control" id="genre" name="genre" value="' . htmlspecialchars($manga['genre']) . '" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="cover_url" class="form-label">URL Cover</label>
                            <input type="url" class="form-control" id="cover_url" name="cover_url" value="' . htmlspecialchars($manga['cover_url']) . '">
                        </div>
                        <div class="mb-3">
                            <label for="cover_upload" class="form-label">Upload Cover Baru</label>
                            <input type="file" class="form-control" id="cover_upload" name="cover_upload" accept="image/*">
                        </div>
                        ' . (!empty($manga['cover_url']) ? '
                        <div class="mb-3">
                            <label class="form-label">Cover Saat Ini</label><br>
                            <img src="../backend/uploads/covers/' . $manga['cover_url'] . '" width="100" class="img-thumbnail">
                        </div>' : '') . '
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Deskripsi *</label>
                    <textarea class="form-control" id="description" name="description" rows="5" required>' . htmlspecialchars($manga['description']) . '</textarea>
                </div>
                
                <button type="submit" name="update_manga" class="btn btn-primary">Update Manga</button>
                <a href="?action=manage_manga" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>';
}

function getAddChapterView() {
    $manga_list = getAllManga();
    
    $view = '
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Tambah Chapter Baru</h1>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="manga_id" class="form-label">Pilih Manga *</label>
                            <select class="form-select" id="manga_id" name="manga_id" required>
                                <option value="">-- Pilih Manga --</option>';
    
    foreach ($manga_list as $manga) {
        $view .= '<option value="' . $manga['id'] . '">' . htmlspecialchars($manga['title']) . '</option>';
    }
    
    $view .= '
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="chapter_number" class="form-label">Nomor Chapter *</label>
                            <input type="number" step="0.1" class="form-control" id="chapter_number" name="chapter_number" required>
                        </div>
                        <div class="mb-3">
                            <label for="title" class="form-label">Judul Chapter (opsional)</label>
                            <input type="text" class="form-control" id="title" name="title" placeholder="Judul chapter">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="pages" class="form-label">Upload Halaman Chapter *</label>
                            <input type="file" class="form-control" id="pages" name="pages[]" multiple accept="image/jpeg,image/png,image/webp" required>
                            <div class="form-text">
                                Pilih beberapa file gambar untuk halaman chapter
                            </div>
                        </div>
                    </div>
                </div>
                
                <button type="submit" name="add_chapter" class="btn btn-primary">
                    <i class="bi bi-upload"></i> Tambah Chapter
                </button>
                <a href="?action=dashboard" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>';
    
    return $view;
}

function getManageMangaView() {
    $manga_list = getAllManga();
    
    $view = '
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Kelola Manga</h1>
        <a href="?action=add_manga" class="btn btn-primary">Tambah Manga</a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Manga</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Cover</th>
                            <th>Judul</th>
                            <th>Author</th>
                            <th>Genre</th>
                            <th>Jumlah Chapter</th>
                            <th>Tanggal Ditambahkan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>';
    
    foreach ($manga_list as $manga) {
        $chapters = getAllChapters($manga['id']);
        $chapter_count = count($chapters);
        
        $cover_url = !empty($manga['cover_url']) ? '../backend/uploads/covers/' . $manga['cover_url'] : 'https://via.placeholder.com/50x70';
        
        $view .= '
                        <tr>
                            <td><img src="' . $cover_url . '" class="img-thumbnail" width="50" alt="' . htmlspecialchars($manga['title']) . '"></td>
                            <td>' . htmlspecialchars($manga['title']) . '</td>
                            <td>' . htmlspecialchars($manga['author']) . '</td>
                            <td>' . htmlspecialchars($manga['genre']) . '</td>
                            <td>' . $chapter_count . '</td>
                            <td>' . $manga['created_at'] . '</td>
                            <td>
                                <a href="?action=edit_manga&id=' . $manga['id'] . '" class="btn btn-sm btn-primary"><i class="bi bi-pencil"></i></a>
                                <a href="?action=view_chapters&manga_id=' . $manga['id'] . '" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
                                <a href="?action=manage_manga&delete_id=' . $manga['id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Yakin ingin menghapus manga ini?\')"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>';
    }
    
    $view .= '
                    </tbody>
                </table>
            </div>
        </div>
    </div>';
    
    return $view;
}

function getViewChaptersView() {
    if (!isset($_GET['manga_id'])) {
        return '<div class="alert alert-danger">ID Manga tidak valid!</div>';
    }
    
    $manga = getMangaById($_GET['manga_id']);
    if (!$manga) {
        return '<div class="alert alert-danger">Manga tidak ditemukan!</div>';
    }
    
    $chapters = getAllChapters($_GET['manga_id']);
    
    $view = '
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Chapter untuk: ' . htmlspecialchars($manga['title']) . '</h1>
        <a href="?action=add_chapter" class="btn btn-primary">Tambah Chapter Baru</a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Chapter</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>No. Chapter</th>
                            <th>Judul</th>
                            <th>Jumlah Halaman</th>
                            <th>Tanggal Ditambahkan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>';
    
    foreach ($chapters as $chapter) {
        $pages = json_decode($chapter['pages'], true) ?: [];
        $page_count = count($pages);
        
        $view .= '
                        <tr>
                            <td>' . $chapter['chapter_number'] . '</td>
                            <td>' . htmlspecialchars($chapter['title'] ?: '-') . '</td>
                            <td>' . $page_count . '</td>
                            <td>' . $chapter['created_at'] . '</td>
                            <td>
                                <a href="?action=view_chapters&manga_id=' . $_GET['manga_id'] . '&delete_chapter_id=' . $chapter['id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Yakin ingin menghapus chapter ini?\')"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>';
    }
    
    if (empty($chapters)) {
        $view .= '
                        <tr>
                            <td colspan="5" class="text-center">Belum ada chapter untuk manga ini.</td>
                        </tr>';
    }
    
    $view .= '
                    </tbody>
                </table>
            </div>
        </div>
    </div>';
    
    return $view;
}

// ===== TAMPILAN HTML =====
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - MangaRead</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.3/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #f8f9fc;
            --accent-color: #e74a3b;
            --text-dark: #5a5c69;
        }
        
        body {
            background-color: #f8f9fc;
            font-family: 'Nunito', sans-serif;
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            background: var(--primary-color);
            transition: all 0.3s;
            z-index: 999;
            box-shadow: 3px 0 10px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar .sidebar-header {
            padding: 20px;
            background: rgba(0, 0, 0, 0.1);
            color: white;
            text-align: center;
        }
        
        .sidebar ul li a {
            padding: 15px 25px;
            display: block;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar ul li a:hover {
            color: white;
            background: rgba(0, 0, 0, 0.1);
        }
        
        .sidebar ul li a.active {
            color: white;
            background: rgba(0, 0, 0, 0.2);
        }
        
        .sidebar ul li a i {
            margin-right: 10px;
        }
        
        #content {
            margin-left: 250px;
            min-height: 100vh;
            transition: all 0.3s;
            padding: 20px;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid #e3e6f0;
            font-weight: bold;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #2e59d9;
            border-color: #2e59d9;
        }
        
        .stat-card {
            border-left: 4px solid var(--primary-color);
        }
        
        .stat-card .h5 {
            color: var(--text-dark);
        }
        
        .table th {
            border-top: none;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .login-container {
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--secondary-color);
        }
        
        .login-card {
            width: 400px;
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }
        
        .img-thumbnail {
            max-height: 70px;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <?php if (!isLoggedIn()): ?>
    <!-- Login Form -->
    <div class="login-container">
        <div class="card login-card">
            <div class="card-body p-5">
                <h3 class="text-center mb-4">Admin MangaRead</h3>
                <?php if (!empty($message)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($message) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
                </form>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- Dashboard Admin -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h4>MangaRead Admin</h4>
            <small>
                Selamat datang, <?= htmlspecialchars($_SESSION['admin_username'] ?? ''); ?>
            </small>
        </div>
        <ul class="list-unstyled">
            <li><a href="?action=dashboard" class="<?= $action == 'dashboard' ? 'active' : '' ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="?action=add_manga" class="<?= $action == 'add_manga' ? 'active' : '' ?>"><i class="bi bi-journal-plus"></i> Tambah Manga</a></li>
            <li><a href="?action=add_chapter" class="<?= $action == 'add_chapter' ? 'active' : '' ?>"><i class="bi bi-file-earmark-plus"></i> Tambah Chapter</a></li>
            <li><a href="?action=manage_manga" class="<?= $action == 'manage_manga' ? 'active' : '' ?>"><i class="bi bi-journals"></i> Kelola Manga</a></li>
            <li><a href="?logout=1"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </div>

    <div id="content">
        <?php if (!empty($message)): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <div class="container-fluid">
            <?php
            switch ($action) {
                case 'dashboard':
                    echo getDashboardView();
                    break;
                case 'add_manga':
                    echo getAddMangaView();
                    break;
                case 'edit_manga':
                    echo getEditMangaView();
                    break;
                case 'add_chapter':
                    echo getAddChapterView();
                    break;
                case 'manage_manga':
                    echo getManageMangaView();
                    break;
                case 'view_chapters':
                    echo getViewChaptersView();
                    break;
                default:
                    echo getDashboardView();
                    break;
            }
            ?>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>