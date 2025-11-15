<?php
session_start();
include '../config.php';

$chapter_id = isset($_GET['chapter_id']) ? (int)$_GET['chapter_id'] : 0;

if ($chapter_id) {
    $comments = getComments($chapter_id);
    
    if (count($comments) > 0) {
        foreach ($comments as $comment) {
            echo '
            <div class="comment-item mb-4 p-3 border rounded">
                <div class="d-flex align-items-start">
                    <div class="me-3">';
            
            if (!empty($comment['avatar_url'])) {
                echo '<img src="../' . $comment['avatar_url'] . '" 
                          alt="' . htmlspecialchars($comment['username']) . '" 
                          class="rounded-circle" width="40" height="40">';
            } else {
                echo '<div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" 
                          style="width: 40px; height: 40px;">
                         ' . strtoupper(substr($comment['username'], 0, 1)) . '
                      </div>';
            }
            
            echo '</div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>' . htmlspecialchars($comment['username']) . '</strong>
                            <small class="text-muted">' . 
                                date('d M Y H:i', strtotime($comment['created_at'])) . 
                            '</small>
                        </div>
                        <p class="mb-0">' . nl2br(htmlspecialchars($comment['comment'])) . '</p>
                    </div>
                </div>
            </div>';
        }
    } else {
        echo '<div class="text-center py-4 text-muted">
                <i class="bi bi-chat-dots display-4"></i>
                <p class="mt-2">Belum ada komentar.</p>
              </div>';
    }
}
?>