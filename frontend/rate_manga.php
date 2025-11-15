<?php
header('Content-Type: application/json');
session_start();
include '../config.php'; // pastikan $db (mysqli_connect) ada di sini

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Harus login']);
    exit;
}

// ====== fungsi rating ======
function addRating($manga_id, $user_id, $rating) {
    global $db;
    // Cek apakah user sudah kasih rating
    $check = mysqli_query($db, "SELECT id FROM ratings WHERE manga_id=$manga_id AND user_id=$user_id");
    if (mysqli_num_rows($check) > 0) {
        return mysqli_query($db, "UPDATE ratings SET rating=$rating WHERE manga_id=$manga_id AND user_id=$user_id");
    } else {
        return mysqli_query($db, "INSERT INTO ratings (manga_id, user_id, rating) VALUES ($manga_id, $user_id, $rating)");
    }
}

function getAverageRating($manga_id) {
    global $db;
    $result = mysqli_query($db, "SELECT AVG(rating) as avg_rating FROM ratings WHERE manga_id=$manga_id");
    $row = mysqli_fetch_assoc($result);
    return $row['avg_rating'] ? round($row['avg_rating'], 2) : 0;
}

function getRatingCount($manga_id) {
    global $db;
    $result = mysqli_query($db, "SELECT COUNT(*) as cnt FROM ratings WHERE manga_id=$manga_id");
    $row = mysqli_fetch_assoc($result);
    return (int)$row['cnt'];
}
// ==========================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $manga_id = (int)$_POST['manga_id'];
    $rating = (int)$_POST['rating'];
    $user_id = $_SESSION['user_id'];
    
    // Validasi rating
    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Rating tidak valid']);
        exit;
    }
    
    // Simpan rating
    if (addRating($manga_id, $user_id, $rating)) {
        $average_rating = getAverageRating($manga_id);
        $rating_count = getRatingCount($manga_id);
        
        echo json_encode([
            'success' => true,
            'average_rating' => $average_rating,
            'rating_count' => $rating_count
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan rating']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
}
?>
