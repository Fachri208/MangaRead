<?php
session_start();
include "../config.php";

$message = '';

// Membuat folder uploads jika belum ada
if (!file_exists('../uploads/avatars')) {
    mkdir('../uploads/avatars', 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $avatar_url = '';

    // Handle avatar upload
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $avatar = $_FILES['avatar'];
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB

        // Validasi tipe file
        if (!in_array($avatar['type'], $allowed_types)) {
            $message = 'Format file tidak didukung. Gunakan JPG, PNG, atau GIF.';
        } 
        // Validasi ukuran file
        elseif ($avatar['size'] > $max_size) {
            $message = 'Ukuran file terlalu besar. Maksimal 2MB.';
        } 
        // Proses upload
        else {
            $extension = pathinfo($avatar['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '_' . time() . '.' . $extension;
            $upload_path = '../uploads/avatars/' . $filename;
            
            if (move_uploaded_file($avatar['tmp_name'], $upload_path)) {
                $avatar_url = 'uploads/avatars/' . $filename;
            } else {
                $message = 'Gagal mengupload avatar.';
            }
        }
    }

    if (empty($message) && (empty($username) || empty($email) || empty($password) || empty($confirm_password))) {
        $message = 'Semua field wajib diisi.';
    } elseif (empty($message) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Format email tidak valid.';
    } elseif (empty($message) && $password !== $confirm_password) {
        $message = 'Password dan konfirmasi password tidak sama.';
    }

    if (empty($message)) {
        // Cek apakah username atau email sudah ada
        $sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = 'Username atau email sudah digunakan.';
        } else {
            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert user baru
            $sql = "INSERT INTO users (username, email, password, avatar_url) VALUES (?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("ssss", $username, $email, $password_hash, $avatar_url);
            
            if ($stmt->execute()) {
                $_SESSION['user_id'] = $stmt->insert_id;
                $_SESSION['username'] = $username;
                $_SESSION['avatar_url'] = $avatar_url;
                $message = 'Pendaftaran berhasil! Mengarahkan ke halaman utama...';
                
                // Redirect setelah 2 detik
                header('Refresh: 2; URL=index.php');
                exit;
            } else {
                $message = 'Gagal mendaftar: ' . $db->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar - MangaRead</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    body {
      background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px;
    }
    
    .container {
      background-color: rgba(255, 255, 255, 0.95);
      border-radius: 15px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
      width: 100%;
      max-width: 450px;
      overflow: hidden;
    }
    
    .header {
      background: linear-gradient(to right, #7c3aed, #6366f1);
      color: white;
      padding: 25px;
      text-align: center;
    }
    
    .header h1 {
      font-size: 28px;
      margin-bottom: 5px;
    }
    
    .header p {
      opacity: 0.9;
    }
    
    .form-container {
      padding: 30px;
    }
    
    .input-group {
      margin-bottom: 20px;
      position: relative;
    }
    
    .input-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 500;
      color: #374151;
    }
    
    .input-group input {
      width: 100%;
      padding: 14px 15px;
      border: 2px solid #e5e7eb;
      border-radius: 8px;
      font-size: 16px;
      transition: all 0.3s;
    }
    
    .input-group input:focus {
      border-color: #7c3aed;
      outline: none;
      box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.2);
    }
    
    .input-group i {
      position: absolute;
      right: 15px;
      top: 42px;
      color: #9ca3af;
    }
    
    .avatar-preview {
      width: 100px;
      height: 100px;
      border-radius: 50%;
      border: 3px solid #e5e7eb;
      margin: 0 auto 20px;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
      background-color: #f3f4f6;
    }
    
    .avatar-preview img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .avatar-preview i {
      font-size: 40px;
      color: #9ca3af;
    }
    
    .btn {
      width: 100%;
      padding: 14px;
      background: linear-gradient(to right, #7c3aed, #6366f1);
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
    }
    
    .btn:hover {
      background: linear-gradient(to right, #6d28d9, #4f46e5);
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(124, 58, 237, 0.3);
    }
    
    .message {
      padding: 12px;
      border-radius: 8px;
      margin-top: 20px;
      text-align: center;
      font-weight: 500;
    }
    
    .error {
      background-color: #fee2e2;
      color: #dc2626;
      border: 1px solid #fecaca;
    }
    
    .success {
      background-color: #d1fae5;
      color: #059669;
      border: 1px solid #a7f3d0;
    }
    
    .login-link {
      text-align: center;
      margin-top: 25px;
      color: #6b7280;
    }
    
    .login-link a {
      color: #7c3aed;
      text-decoration: none;
      font-weight: 600;
    }
    
    .login-link a:hover {
      text-decoration: underline;
    }
    
    .password-strength {
      height: 5px;
      background-color: #e5e7eb;
      border-radius: 3px;
      margin-top: 8px;
      overflow: hidden;
    }
    
    .strength-meter {
      height: 100%;
      width: 0;
      border-radius: 3px;
      transition: width 0.3s;
    }
    
    @media (max-width: 500px) {
      .container {
        border-radius: 10px;
      }
      
      .form-container {
        padding: 20px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Buat Akun Baru</h1>
      <p>Bergabunglah dengan komunitas MangaRead</p>
    </div>
    
    <div class="form-container">
      <form method="post" id="registerForm" enctype="multipart/form-data">
        <div class="avatar-preview" id="avatarPreview">
          <i class="fas fa-user"></i>
        </div>
        
        <div class="input-group">
          <label for="avatar">Avatar (Opsional)</label>
          <input type="file" id="avatar" name="avatar" accept="image/*">
        </div>
        
        <div class="input-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" placeholder="Masukkan username" required autocomplete="username">
          <i class="fas fa-user"></i>
        </div>
        
        <div class="input-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" placeholder="Masukkan email" required autocomplete="email">
          <i class="fas fa-envelope"></i>
        </div>
        
        <div class="input-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="Masukkan password" required autocomplete="new-password">
          <i class="fas fa-lock"></i>
          <div class="password-strength">
            <div class="strength-meter" id="passwordStrength"></div>
          </div>
        </div>
        
        <div class="input-group">
          <label for="confirm_password">Konfirmasi Password</label>
          <input type="password" id="confirm_password" name="confirm_password" placeholder="Konfirmasi password" required autocomplete="new-password">
          <i class="fas fa-lock"></i>
        </div>
        
        <button type="submit" class="btn">Daftar</button>
      </form>
      
      <?php if (!empty($message)): ?>
        <div class="message <?php echo strpos($message, 'berhasil') !== false ? 'success' : 'error'; ?>" role="alert">
          <?php echo htmlspecialchars($message); ?>
        </div>
      <?php endif; ?>
      
      <div class="login-link">
        Sudah punya akun? <a href="login.php">Masuk di sini</a>
      </div>
    </div>
  </div>

  <script>
    // Preview avatar sebelum upload
    const avatarInput = document.getElementById('avatar');
    const avatarPreview = document.getElementById('avatarPreview');
    
    avatarInput.addEventListener('change', function() {
      const file = this.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
          avatarPreview.innerHTML = `<img src="${e.target.result}" alt="Preview Avatar">`;
        }
        reader.readAsDataURL(file);
      }
    });
    
    // Validasi password strength
    const passwordInput = document.getElementById('password');
    const strengthMeter = document.getElementById('passwordStrength');
    
    passwordInput.addEventListener('input', function() {
      const password = passwordInput.value;
      let strength = 0;
      
      if (password.length > 5) strength += 20;
      if (password.length > 7) strength += 20;
      if (/[A-Z]/.test(password)) strength += 20;
      if (/[0-9]/.test(password)) strength += 20;
      if (/[^A-Za-z0-9]/.test(password)) strength += 20;
      
      // Update strength meter
      strengthMeter.style.width = strength + '%';
      
      // Update color
      if (strength < 40) {
        strengthMeter.style.backgroundColor = '#dc2626';
      } else if (strength < 80) {
        strengthMeter.style.backgroundColor = '#f59e0b';
      } else {
        strengthMeter.style.backgroundColor = '#10b981';
      }
    });
    
    // Validasi form sebelum submit
    document.getElementById('registerForm').addEventListener('submit', function(e) {
      const password = document.getElementById('password').value;
      const confirmPassword = document.getElementById('confirm_password').value;
      const email = document.getElementById('email').value;
      const avatar = document.getElementById('avatar').files[0];
      
      if (password !== confirmPassword) {
        e.preventDefault();
        alert('Password dan konfirmasi password tidak sama!');
        return false;
      }
      
      if (password.length < 6) {
        e.preventDefault();
        alert('Password harus terdiri dari minimal 6 karakter!');
        return false;
      }
      
      if (!validateEmail(email)) {
        e.preventDefault();
        alert('Format email tidak valid!');
        return false;
      }
      
      if (avatar) {
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!allowedTypes.includes(avatar.type)) {
          e.preventDefault();
          alert('Format file tidak didukung. Gunakan JPG, PNG, atau GIF.');
          return false;
        }
        
        if (avatar.size > 2 * 1024 * 1024) {
          e.preventDefault();
          alert('Ukuran file terlalu besar. Maksimal 2MB.');
          return false;
        }
      }
      
      return true;
    });
    
    function validateEmail(email) {
      const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      return re.test(email);
    }
  </script>
</body>
</html>