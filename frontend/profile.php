<?php
session_start();

// Pastikan user sudah login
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
$message = "";

// Ambil data user dari database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// ====================== UPDATE NAMA ======================
if (isset($_POST['update_name'])) {
    $new_name = trim($_POST['username']);
    if (!empty($new_name)) {
        $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
        $stmt->execute([$new_name, $user_id]);
        $_SESSION['username'] = $new_name;
        $message = "Nama berhasil diperbarui!";
    }
}

if (isset($_POST['update_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (password_verify($old_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $user_id]);
            $message = "Password berhasil diganti!";
        } else {
            $message = "Password baru tidak cocok!";
        }
    } else {
        $message = "Password lama salah!";
    }
}

if (isset($_POST['update_avatar']) && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($ext, $allowed_ext)) {
            $filename = "user_" . $user_id . "." . $ext;

            // Pastikan folder tujuan benar dan ada
            $targetDir = realpath(__DIR__ . '/../backend/uploads/avatars');
            if (!$targetDir) {
                mkdir(__DIR__ . '/../backend/uploads/avatars', 0777, true);
                $targetDir = realpath(__DIR__ . '/../backend/uploads/avatars');
            }

            $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

            // Upload file
            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $relativePath = "backend/uploads/avatars/" . $filename;

                $stmt = $pdo->prepare("UPDATE users SET avatar_url = ? WHERE id = ?");
                $stmt->execute([$relativePath, $user_id]);

                $_SESSION['avatar_url'] = $relativePath;

                $message = "Foto profil berhasil diperbarui!";
            } else {
                $message = "Gagal mengunggah file. Pastikan folder avatars dapat ditulis (writeable).";
            }
        } else {
            $message = "Format file tidak didukung!";
        }
    } else {
        $message = "Terjadi kesalahan saat mengunggah file.";
    }
}

?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <title>Profil - MangaRead</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <?php include 'header.php'; ?>

    <h2 class="mb-4">Profil Saya</h2>

    <?php if (!empty($message)): ?>
        <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-body d-flex align-items-center">
            <img src="<?php
    echo isset($_SESSION['avatar_url'])
        ? '../' . htmlspecialchars($_SESSION['avatar_url'])
        : 'assets/default-avatar.png';
            ?>" 
            class="rounded-circle me-3 border"
            width="80" height="80"
            alt="Avatar"
            onerror="this.src='assets/default-avatar.png';">
            <div>
                <h4><?= htmlspecialchars($_SESSION['username']); ?></h4>
                <small>ID: <?= $user_id; ?></small>
            </div>
        </div>
    </div>

    <!-- Ganti Nama -->
    <div class="card mb-4">
        <div class="card-header fw-bold">Ganti Nama</div>
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label>Nama Baru</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <button type="submit" name="update_name" class="btn btn-primary">Update Nama</button>
            </form>
        </div>
    </div>

    <!-- Ganti Password -->
    <div class="card mb-4">
        <div class="card-header fw-bold">Ganti Password</div>
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label>Password Lama</label>
                    <input type="password" name="old_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Password Baru</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" name="update_password" class="btn btn-warning">Update Password</button>
            </form>
        </div>
    </div>

    <!-- Ganti Foto Profil -->
    <div class="card mb-4">
        <div class="card-header fw-bold">Ganti Foto Profil</div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <input type="file" name="avatar" class="form-control" accept="image/*" required>
                </div>
                <button type="submit" name="update_avatar" class="btn btn-success">Update Foto</button>
            </form>
        </div>
    </div>

    <a href="index.php" class="btn btn-secondary">Kembali ke Beranda</a>
</div>
<?php include 'footer.php'; ?>
</body>
</html>
