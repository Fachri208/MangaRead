<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Harus login']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chapter_id = (int)$_POST['chapter_id'];
    $comment = trim($_POST['comment']);
    $user_id = $_SESSION['user_id'];
    
    if (empty($comment)) {
        echo json_encode(['success' => false, 'message' => 'Komentar tidak boleh kosong']);
        exit;
    }
    
    if (addComment($chapter_id, $user_id, $comment)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan komentar']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
}
?>