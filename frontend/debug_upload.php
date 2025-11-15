<?php
// debug_upload.php
session_start();
$_SESSION['admin_id'] = 1; // Bypass login

// Include koneksi database
$host = 'localhost';
$dbname = 'manga';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

echo "<h2>Debug Upload Chapter</h2>";

// Test 1: Cek struktur tabel chapters
echo "<h3>1. Struktur Tabel Chapters:</h3>";
try {
    $stmt = $pdo->query("DESCRIBE chapters");
    $structure = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    foreach ($structure as $col) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

// Test 2: Test insert manual
echo "<h3>2. Test Insert Manual ke Chapters:</h3>";
try {
    $test_data = [
        'manga_id' => 2, // Ganti dengan ID manga yang valid
        'chapter_number' => 99.9,
        'title' => 'Test Chapter Debug',
        'pages' => json_encode(['test1.jpg', 'test2.jpg'])
    ];
    
    $sql = "INSERT INTO chapters (manga_id, chapter_number, title, pages, created_at) 
            VALUES (?, ?, ?, ?, NOW())";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$test_data['manga_id'], $test_data['chapter_number'], $test_data['title'], $test_data['pages']])) {
        $id = $pdo->lastInsertId();
        echo "<p style='color: green;'>✓ SUCCESS: Insert manual berhasil! ID: $id</p>";
        
        // Tampilkan data yang baru dimasukkan
        $check = $pdo->prepare("SELECT * FROM chapters WHERE id = ?");
        $check->execute([$id]);
        $data = $check->fetch(PDO::FETCH_ASSOC);
        
        echo "<pre>";
        print_r($data);
        echo "</pre>";
        
        // Hapus data test
        $pdo->prepare("DELETE FROM chapters WHERE id = ?")->execute([$id]);
        echo "<p>Data test dihapus</p>";
    } else {
        echo "<p style='color: red;'>✗ FAILED: Insert manual gagal</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

// Test 3: Test fungsi addChapter
echo "<h3>3. Test Fungsi addChapter:</h3>";
function addChapter($manga_id, $chapter_number, $title, $pages) {
    global $pdo;
    try {
        echo "<p>Memanggil addChapter dengan:</p>";
        echo "<ul>";
        echo "<li>manga_id: $manga_id</li>";
        echo "<li>chapter_number: $chapter_number</li>";
        echo "<li>title: $title</li>";
        echo "<li>pages: " . implode(', ', $pages) . "</li>";
        echo "</ul>";
        
        // Validasi input
        if (empty($manga_id) || empty($chapter_number) || empty($pages)) {
            echo "<p style='color: red;'>✗ ERROR: Missing required fields</p>";
            return false;
        }

        if (!is_array($pages)) {
            echo "<p style='color: red;'>✗ ERROR: Pages is not array</p>";
            return false;
        }

        // Validasi manga exists
        $check_manga = $pdo->prepare("SELECT id, title FROM manga WHERE id = ?");
        $check_manga->execute([$manga_id]);
        $manga = $check_manga->fetch();
        
        if (!$manga) {
            echo "<p style='color: red;'>✗ ERROR: Manga ID $manga_id not found</p>";
            return false;
        }
        echo "<p>✓ Manga ditemukan: " . $manga['title'] . "</p>";

        // Cek duplikasi chapter
        $check_chapter = $pdo->prepare("SELECT id FROM chapters WHERE manga_id = ? AND chapter_number = ?");
        $check_chapter->execute([$manga_id, $chapter_number]);
        
        if ($check_chapter->fetch()) {
            echo "<p style='color: red;'>✗ ERROR: Chapter $chapter_number sudah ada</p>";
            return false;
        }
        echo "<p>✓ Chapter belum ada (tidak duplikat)</p>";

        // Encode pages ke JSON
        $pages_json = json_encode($pages);
        if ($pages_json === false) {
            echo "<p style='color: red;'>✗ ERROR: JSON encode error</p>";
            return false;
        }
        echo "<p>✓ JSON encode berhasil: $pages_json</p>";

        // Insert ke database
        $sql = "INSERT INTO chapters (manga_id, chapter_number, title, pages, created_at) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([$manga_id, $chapter_number, $title, $pages_json])) {
            $chapter_id = $pdo->lastInsertId();
            echo "<p style='color: green;'>✓ SUCCESS: Chapter inserted dengan ID: $chapter_id</p>";
            return $chapter_id;
        } else {
            $errorInfo = $stmt->errorInfo();
            echo "<p style='color: red;'>✗ DATABASE ERROR: " . $errorInfo[2] . "</p>";
            return false;
        }

    } catch (PDOException $e) {
        echo "<p style='color: red;'>✗ EXCEPTION: " . $e->getMessage() . "</p>";
        return false;
    }
}

// Jalankan test fungsi
$result = addChapter(2, 88.8, "Test Function", ["func1.jpg", "func2.jpg"]);

if ($result) {
    echo "<p style='color: green;'>✓ FUNGSI addChapter BERHASIL! ID: $result</p>";
    
    // Hapus data test
    $pdo->prepare("DELETE FROM chapters WHERE id = ?")->execute([$result]);
    echo "<p>Data test fungsi dihapus</p>";
} else {
    echo "<p style='color: red;'>✗ FUNGSI addChapter GAGAL!</p>";
}

// Test 4: Cek folder upload
echo "<h3>4. Test Folder Upload:</h3>";
$uploadDir = '../backend/uploads/page/';
echo "<p>Upload Directory: $uploadDir</p>";
echo "<p>Directory exists: " . (is_dir($uploadDir) ? 'YES' : 'NO') . "</p>";
echo "<p>Directory writable: " . (is_writable($uploadDir) ? 'YES' : 'NO') . "</p>";

// Test 5: Cek data manga yang ada
echo "<h3>5. Data Manga yang Tersedia:</h3>";
try {
    $manga_list = $pdo->query("SELECT id, title FROM manga")->fetchAll(PDO::FETCH_ASSOC);
    if ($manga_list) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Title</th></tr>";
        foreach ($manga_list as $manga) {
            echo "<tr><td>{$manga['id']}</td><td>{$manga['title']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Tidak ada manga</p>";
    }
} catch (Exception $e) {
    echo "<p>Error: " . $e->getMessage() . "</p>";
}

// Test 6: Cek error log location
echo "<h3>6. Informasi Server:</h3>";
echo "<p>Error log: " . ini_get('error_log') . "</p>";
echo "<p>Upload max filesize: " . ini_get('upload_max_filesize') . "</p>";
echo "<p>Post max size: " . ini_get('post_max_size') . "</p>";

echo "<hr>";
echo "<p><strong>Silakan jalankan file ini dan beri tahu saya outputnya!</strong></p>";
?>