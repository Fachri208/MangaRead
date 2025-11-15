<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include "../config.php";

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $message = 'Username dan password wajib diisi.';
    } else {
        $sql = "SELECT id, username, password, avatar_url FROM users WHERE username = ? OR email = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['avatar_url'] = $user['avatar_url'];
            header("Location: index.php");
            exit;
        } else {
            $message = 'Username/email atau password salah.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk - MangaRead</title>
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
    
    .register-link {
      text-align: center;
      margin-top: 25px;
      color: #6b7280;
    }
    
    .register-link a {
      color: #7c3aed;
      text-decoration: none;
      font-weight: 600;
    }
    
    .register-link a:hover {
      text-decoration: underline;
    }

    .avatar-icon {
      font-size: 80px;
      color: #9ca3af;
      margin-bottom: 10px;
    }

    .avatar-container {
      display: flex;
      justify-content: center;
      align-items: center;
      margin-bottom: 15px;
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
      <h1>Selamat Datang Kembali</h1>
      <p>Masuk ke akun MangaRead kamu</p>
    </div>
    
    <div class="form-container">
      <form method="POST">
        <div class="avatar-container">
          <i class="fas fa-user-circle avatar-icon"></i>
        </div>
        
        <div class="input-group">
          <label for="username">Username atau Email</label>
          <input type="text" id="username" name="username" placeholder="Masukkan username atau email" required>
          <i class="fas fa-user"></i>
        </div>
        
        <div class="input-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="Masukkan password" required>
          <i class="fas fa-lock"></i>
        </div>

        <button type="submit" class="btn">Masuk</button>
      </form>
      
      <?php if (!empty($message)): ?>
        <div class="message <?php echo strpos($message, 'berhasil') !== false ? 'success' : 'error'; ?>" role="alert">
          <?php echo htmlspecialchars($message); ?>
        </div>
      <?php endif; ?>

      <div class="register-link">
        Belum punya akun? <a href="register.php">Daftar sekarang</a>
      </div>
    </div>
  </div>
</body>
</html>
