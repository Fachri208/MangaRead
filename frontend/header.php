<?php 
if (session_status() == PHP_SESSION_NONE) { 
    session_start(); 
}
$default_avatar = "assets/default_avatar.png";

// Tentukan tema
$theme = $_GET['theme'] ?? ($_SESSION['theme'] ?? 'light');
$_SESSION['theme'] = $theme;
?>

<style>
/* ======== NAVBAR STYLE ======== */
.navbar {
  border-bottom: 1px solid #ddd;
  position: sticky;
  top: 0;
  z-index: 1050 !important;
  transition: background-color 0.3s, color 0.3s;
}

/* Tema terang */
body[data-theme="light"] .navbar {
  background-color: white;
  color: black;
}
body[data-theme="light"] .navbar-brand,
body[data-theme="light"] .nav-link,
body[data-theme="light"] .theme-switch {
  color: black !important;
}

/* Tema gelap */
body[data-theme="dark"] {
  background-color: #121212;
  color: #e0e0e0;
}
body[data-theme="dark"] .navbar {
  background-color: #1f1f1f;
  border-bottom: 1px solid #333;
}
body[data-theme="dark"] .navbar-brand,
body[data-theme="dark"] .nav-link,
body[data-theme="dark"] .theme-switch {
  color: #e0e0e0 !important;
}

/* Logo */
.navbar-brand {
  font-weight: bold;
  font-size: 20px;
  display: flex;
  align-items: center;
  gap: 10px;
}
.navbar-brand img {
  height: 40px;
}

/* Link */
.navbar-nav .nav-link {
  font-weight: 600;
  transition: 0.2s;
}
.navbar-nav .nav-link:hover {
  color: #007bff !important;
}

/* Tombol tema */
.theme-switch {
  cursor: pointer;
  font-size: 1.3rem;
  transition: color 0.2s;
}
.theme-switch:hover {
  color: #007bff !important;
}

/* Info user dengan foto profil */
.user-profile-info {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  border-radius: 20px;
  background-color: rgba(0, 0, 0, 0.05);
  border: 1px solid #ddd;
}
.user-profile-info img {
  border: 2px solid #ddd;
  border-radius: 50%;
  width: 32px;
  height: 32px;
  object-fit: cover;
}
.user-profile-info span {
  font-weight: 500;
  font-size: 0.9rem;
}

/* Tombol user individual */
.user-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  border-radius: 20px;
  background-color: transparent !important;
  border: 1px solid #ccc;
  transition: 0.2s;
  padding: 6px 12px;
  font-size: 0.9rem;
  text-decoration: none;
  color: inherit;
}
.user-btn:hover {
  background-color: rgba(0, 0, 0, 0.05) !important;
  text-decoration: none;
  color: inherit;
  border-color: #007bff;
}

/* Tombol logout */
.logout-btn {
  color: #dc3545 !important;
  border-color: #dc3545 !important;
}
.logout-btn:hover {
  background-color: rgba(220, 53, 69, 0.1) !important;
}

/* Container untuk tombol user */
.user-buttons-container {
  display: flex;
  align-items: center;
  gap: 8px;
}

/* Responsif untuk mobile */
@media (max-width: 991px) {
  .user-buttons-container {
    flex-wrap: wrap;
    justify-content: center;
    margin-top: 10px;
  }
  
  .user-profile-info {
    width: 100%;
    justify-content: center;
    margin-bottom: 10px;
  }
  
  .user-btn {
    margin-bottom: 5px;
  }
}

/* Untuk desktop - pastikan user profile info terlihat */
@media (min-width: 992px) {
  .user-profile-info {
    margin-right: 10px;
  }
}
</style>

<!-- === NAVBAR START === -->
<nav class="navbar navbar-expand-lg" id="mainNavbar">
  <div class="container-fluid px-4">

    <!-- Logo -->
    <a href="index.php" class="navbar-brand">
      <img src="assets/iconMR.png" alt="Icon">
      MangaRead
    </a>

    <!-- Toggle (mobile) -->
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarMain">

      <!-- Kiri: link utama -->
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="?action=popular">Populer</a></li>
        <li class="nav-item"><a class="nav-link" href="?action=latest">Terbaru</a></li>
        <li class="nav-item"><a class="nav-link text-danger" href="admin.php">DA</a></li>
      </ul>

      <!-- Kanan: Search, Tema, User -->
      <div class="d-flex align-items-center gap-3">

        <!-- Tema -->
        <a class="nav-link theme-switch" href="?theme=<?php echo $theme === 'light' ? 'dark' : 'light'; ?>">
          <i class="bi bi-<?php echo $theme === 'light' ? 'moon' : 'sun'; ?>"></i>
        </a>

          <!-- Tombol-tombol aksi -->
          <a class="user-btn" href="profile.php">
            <i class="bi bi-person"></i>
            <span class="d-none d-md-inline">Profile</span>
          </a>
          
          <a class="user-btn" href="favorites.php">
            <i class="bi bi-heart"></i>
            <span class="d-none d-md-inline">Favorit</span>
          </a>
          
          <a class="user-btn" href="history.php">
            <i class="bi bi-clock-history"></i>
            <span class="d-none d-md-inline">History</span>
          </a>
          
          <a class="user-btn logout-btn" href="logout.php">
            <i class="bi bi-box-arrow-right"></i>
            <span class="d-none d-md-inline">Logout</span>
          </a>

          <!-- Tombol user individual -->
        <?php if (isset($_SESSION['user_id'])): ?>
        <div class="user-buttons-container">
          <!-- Info user dengan foto profil - TAMPIL DI SEMUA UKURAN LAYAR -->
          <div class="user-profile-info">
            <img src="<?php echo !empty($_SESSION['avatar_url']) ? '../' . $_SESSION['avatar_url'] : $default_avatar; ?>" alt="Avatar">
            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
          </div>
        </div>
        <?php else: ?>
          <a href="login.php" class="btn btn-outline-dark">Login</a>
          <a href="register.php" class="btn btn-dark">Register</a>
        <?php endif; ?>

      </div>
    </div>
  </div>
</nav>
<!-- === NAVBAR END === -->

<script>
// Set tema ke body
document.body.setAttribute('data-theme', '<?php echo $theme; ?>');
</script>