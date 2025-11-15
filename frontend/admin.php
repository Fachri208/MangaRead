<?php
session_start();

// ===== DEBUGGING INTENSIF =====
error_log("🟢 ADMIN.PHP DIAKSES - " . date('Y-m-d H:i:s'));
error_log("🟢 ACTION: " . ($_GET['action'] ?? 'none'));

// Koneksi Database
$host = 'localhost';
$dbname = 'manga';
$username = 'root';
$password = '';

// TAMPILKAN ERROR DI BROWSER
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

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
    header("Location: ../frontend/index.php");
    exit();
}

function addManga($title, $description, $cover_url, $genre, $author) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO manga (title, description, cover_url, genre, author, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    return $stmt->execute([$title, $description, $cover_url, $genre, $author]);
}

function updateManga($id, $title, $description, $cover_url, $genre, $author) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE manga SET title = ?, description = ?, cover_url = ?, genre = ?, author = ?, updated_at = NOW() WHERE id = ?");
    return $stmt->execute([$title, $description, $cover_url, $genre, $author, $id]);
}

function deleteManga($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("DELETE FROM chapters WHERE manga_id = ?");
        $stmt->execute([$id]);
        
        $stmt = $pdo->prepare("DELETE FROM manga WHERE id = ?");
        return $stmt->execute([$id]);
    } catch (PDOException $e) {
        error_log("Error deleting manga: " . $e->getMessage());
        return false;
    }
}

// ===== FUNGSI ADD CHAPTER YANG DIPERBAIKI =====
function addChapter($manga_id, $chapter_number, $title, $pages) {
    global $pdo;
    
    error_log("🔵 addChapter DIPANGGIL");
    error_log("🔵 Parameters: manga_id=$manga_id, chapter_number=$chapter_number, title=$title");
    error_log("🔵 Pages data: " . print_r($pages, true));
    
    try {
        // Validasi sederhana
        if (empty($manga_id) || empty($chapter_number)) {
            error_log("❌ ERROR: Data tidak lengkap");
            return false;
        }
        
        // Pastikan pages adalah array dan tidak kosong
        if (!is_array($pages) || count($pages) === 0) {
            error_log("❌ ERROR: Pages bukan array atau kosong");
            return false;
        }
        
        // Urutkan pages
        natsort($pages);
        $pages = array_values($pages);
        
        // Encode ke JSON
        $pages_json = json_encode($pages);
        error_log("🔵 JSON encoded: " . $pages_json);
        
        // Query INSERT langsung
        $sql = "INSERT INTO chapters (manga_id, chapter_number, title, pages, created_at) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        
        error_log("🔵 Executing SQL: $sql");
        
        if ($stmt->execute([$manga_id, $chapter_number, $title, $pages_json])) {
            $chapter_id = $pdo->lastInsertId();
            error_log("✅ SUCCESS: Chapter created with ID: $chapter_id");
            return $chapter_id;
        } else {
            $errorInfo = $stmt->errorInfo();
            error_log("❌ DATABASE ERROR: " . print_r($errorInfo, true));
            return false;
        }
        
    } catch (Exception $e) {
        error_log("❌ EXCEPTION: " . $e->getMessage());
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
    if (isset($_POST['login'])) {
        if (login($_POST['username'], $_POST['password'])) {
            $message = "Login berhasil!";
            header("Location: admin.php?action=dashboard");
            exit();
        } else {
            $message = "Username atau password salah!";
        }
    } elseif (isset($_POST['add_manga'])) {
        $cover_url = $_POST['cover_url'] ?? '';
        
        if (isset($_FILES['cover_upload']) && $_FILES['cover_upload']['error'] === 0) {
            $uploadDir = '../backend/uploads/covers/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileName = uniqid() . '_' . basename($_FILES['cover_upload']['name']);
            $uploadFile = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['cover_upload']['tmp_name'], $uploadFile)) {
                $cover_url = $fileName;
            }
        }
        
        if (addManga($_POST['title'], $_POST['description'], $cover_url, $_POST['genre'], $_POST['author'])) {
            $message = "Manga berhasil ditambahkan!";
        } else {
            $message = "Gagal menambahkan manga!";
        }
    } elseif (isset($_POST['update_manga'])) {
        $cover_url = $_POST['cover_url'] ?? '';
        
        if (isset($_FILES['cover_upload']) && $_FILES['cover_upload']['error'] === 0) {
            $uploadDir = '../backend/uploads/covers/';
            $fileName = uniqid() . '_' . basename($_FILES['cover_upload']['name']);
            $uploadFile = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['cover_upload']['tmp_name'], $uploadFile)) {
                $cover_url = $fileName;
            }
        }
        
        if (updateManga($_POST['id'], $_POST['title'], $_POST['description'], $cover_url, $_POST['genre'], $_POST['author'])) {
            $message = "Manga berhasil diperbarui!";
        } else {
            $message = "Gagal memperbarui manga!";
        }
    } elseif (isset($_POST['add_chapter_btn'])) {
        error_log("=== CHAPTER UPLOAD PROCESS STARTED ===");
        
        $manga_id = (int)$_POST['manga_id'];
        $chapter_number = (float)$_POST['chapter_number'];
        $title = trim($_POST['title']);
        
        error_log("Form Data - manga_id: $manga_id, chapter_number: $chapter_number, title: $title");
        
        if ($manga_id > 0 && $chapter_number > 0 && isset($_FILES['pages'])) {
            $uploadedFiles = [];
            $error = false;
            
            // PROSES UPLOAD FILE
            $uploadDir = '../backend/uploads/page/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            foreach ($_FILES['pages']['tmp_name'] as $index => $tmpName) {
                if ($_FILES['pages']['error'][$index] === UPLOAD_ERR_OK) {
                    $fileExtension = strtolower(pathinfo($_FILES['pages']['name'][$index], PATHINFO_EXTENSION));
                    $newFilename = 'ch_' . $manga_id . '_' . str_replace('.', '_', $chapter_number) . '_' . ($index + 1) . '_' . uniqid() . '.' . $fileExtension;
                    $destination = $uploadDir . $newFilename;
                    
                    if (move_uploaded_file($tmpName, $destination)) {
                        $uploadedFiles[] = $newFilename;
                        error_log("✅ File uploaded: $newFilename");
                    } else {
                        $error = true;
                        error_log("❌ Failed to upload: " . $_FILES['pages']['name'][$index]);
                        break;
                    }
                }
            }
            
            // JIKA UPLOAD BERHASIL, BUAT CHAPTER
            if (!$error && !empty($uploadedFiles)) {
                // Urutkan files berdasarkan nomor
                natsort($uploadedFiles);
                $uploadedFiles = array_values($uploadedFiles);
                
                error_log("Final files: " . print_r($uploadedFiles, true));
                
                // BUAT CHAPTER - PAKAI CARA SIMPLE
                $chapter_id = addChapter($manga_id, $chapter_number, $title, $uploadedFiles);
                
                if ($chapter_id) {
                    $message = "✅ Chapter berhasil ditambahkan dengan " . count($uploadedFiles) . " halaman! (ID: $chapter_id)";
                    error_log("SUCCESS: Chapter created with ID $chapter_id");
                } else {
                    // Rollback: hapus file yang sudah diupload
                    foreach ($uploadedFiles as $file) {
                        if (file_exists($uploadDir . $file)) {
                            unlink($uploadDir . $file);
                        }
                    }
                    $message = "❌ Gagal membuat chapter di database!";
                    error_log("ERROR: Failed to create chapter in database");
                }
            } else {
                $message = "❌ Gagal upload file!";
                error_log("ERROR: File upload failed");
            }
        } else {
            $message = "❌ Data tidak valid!";
            error_log("ERROR: Invalid form data");
        }
        error_log("=== CHAPTER UPLOAD PROCESS ENDED ===");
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
    header("Location: admin.php?action=manage_manga&message=" . urlencode($message));
    exit();
}

// Hapus Chapter
if (isset($_GET['delete_chapter_id'])) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM chapters WHERE id = ?");
    if ($stmt->execute([$_GET['delete_chapter_id']])) {
        $message = "Chapter berhasil dihapus!";
    } else {
        $message = "Gagal menghapus chapter!";
    }
    header("Location: admin.php?action=view_chapters&manga_id=" . ($_GET['manga_id'] ?? ''));
    exit();
}

// ===== FUNGSI VIEW =====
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
                            <label for="genre" class="form-label">Genre * (pisahkan dengan koma)</label>
                            <input type="text" class="form-control" id="genre" name="genre" required>
                            <div class="form-text">Contoh: Action, Adventure, Comedy</div>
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
                            <label for="genre" class="form-label">Genre * (pisahkan dengan koma)</label>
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
            <form method="POST" enctype="multipart/form-data" id="chapterForm">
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
                                <strong>Batasan Upload:</strong><br>
                                - Maksimal 100 file sekaligus<br>
                                - Maksimal 10MB per file<br>
                                - Total maksimal 200MB untuk semua file<br>
                                - Format: JPG, PNG, WEBP
                            </div>
                        </div>
                        <div class="mb-3">
                            <div id="file-preview" class="file-preview"></div>
                            <div id="file-count" class="mt-2 text-muted small"></div>
                            <div id="upload-progress" class="mt-2" style="display: none;">
                                <div class="progress">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
                                </div>
                                <small class="text-muted">Mengupload file... <span id="progress-text">0%</span></small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <button type="submit" name="add_chapter_btn" class="btn btn-primary" id="submit-btn">
                    <i class="bi bi-upload"></i> Tambah Chapter
                </button>
                <button type="button" class="btn btn-outline-secondary" onclick="clearFileSelection()">
                    <i class="bi bi-x-circle"></i> Bersihkan File
                </button>
            </form>
        </div>
    </div>
    
    <script>
    function clearFileSelection() {
        document.getElementById("pages").value = "";
        document.getElementById("file-preview").innerHTML = "";
        document.getElementById("file-count").innerHTML = "";
        document.getElementById("submit-btn").disabled = false;
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return "0 Bytes";
        const k = 1024;
        const sizes = ["Bytes", "KB", "MB", "GB"];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + " " + sizes[i];
    }

    // File selection handler
    document.getElementById("pages").addEventListener("change", function(e) {
        const preview = document.getElementById("file-preview");
        const fileCountDisplay = document.getElementById("file-count");
        const files = e.target.files;
        const maxFiles = 100;
        const maxTotalSize = 200 * 1024 * 1024;
        
        if (files.length > maxFiles) {
            alert("ERROR: Maksimal " + maxFiles + " file. Anda memilih " + files.length + " file.");
            clearFileSelection();
            return;
        }
        
        if (files.length > 0) {
            let totalSize = 0;
            let fileListHTML = "<strong>File yang dipilih (" + files.length + "):</strong><br><div class=\"mt-2\">";
            
            const displayCount = Math.min(files.length, 10);
            
            for (let i = 0; i < displayCount; i++) {
                totalSize += files[i].size;
                fileListHTML += "<span class=\"badge bg-info me-1 mb-1\">" + (i+1) + ". " + files[i].name + " (" + formatFileSize(files[i].size) + ")</span>";
            }
            
            if (files.length > displayCount) {
                fileListHTML += "<br><span class=\"badge bg-secondary\">... dan " + (files.length - displayCount) + " file lainnya</span>";
            }
            
            fileListHTML += "</div>";
            
            for (let i = 0; i < files.length; i++) {
                totalSize += files[i].size;
            }
            
            if (totalSize > maxTotalSize) {
                fileListHTML = "<div class=\"alert alert-danger\"><strong>Error:</strong> Total ukuran file (" + formatFileSize(totalSize) + ") melebihi batas " + formatFileSize(maxTotalSize) + "</div>";
                clearFileSelection();
            } else {
                fileCountDisplay.innerHTML = "<strong>Summary:</strong> " + files.length + " file, Total: " + formatFileSize(totalSize);
            }
            
            preview.innerHTML = fileListHTML;
        } else {
            preview.innerHTML = "";
            fileCountDisplay.innerHTML = "";
        }
    });

    // Form submission handler
    document.getElementById("chapterForm").addEventListener("submit", function(e) {
        const files = document.getElementById("pages").files;
        const submitBtn = document.getElementById("submit-btn");
        
        // Validasi dasar
        if (files.length > 100) {
            alert("Maksimal 100 file");
            e.preventDefault();
            return;
        }
        
        if (files.length === 0) {
            alert("Pilih minimal 1 file");
            e.preventDefault();
            return;
        }
        
        // Sederhana saja - hanya disable button dan ubah text
        submitBtn.disabled = true;
        submitBtn.innerHTML = "<i class=\"bi bi-hourglass-split\"></i> Mengupload...";
        
        // Tampilkan progress bar
        document.getElementById("upload-progress").style.display = "block";
        
        console.log("Form submitted, uploading files...");
    });
    </script>';
    
    return $view;
}

function getManageMangaView() {
    $manga_list = getAllManga();
    
    $view = '
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Kelola Manga</h1>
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
                                <a href="?action=edit_chapter&id=' . $chapter['id'] . '" class="btn btn-sm btn-primary"><i class="bi bi-pencil"></i></a>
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

        .file-preview {
            max-height: 150px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
            background-color: #f8f9fa;
        }

        .file-preview .badge {
            margin-bottom: 5px;
            font-size: 0.8em;
        }
    </style>
</head>
<body>
    <?php if (!isLoggedIn()): ?>
    <!-- Login Form -->
    <?php if (file_exists('header.php')) include 'header.php'; ?>
    <div class="login-container">
        <div class="card login-card">
            <div class="card-body p-5">
                <h3 class="text-center mb-4">Admin MangaRead</h3>
                <?php if (!empty($message)): ?>
                <div class="alert alert-danger"><?= $message ?></div>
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
            <?= $message ?>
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
    <?php if (file_exists('footer.php')) include 'footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>