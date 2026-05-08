<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLogged()) {
    echo json_encode(['success' => false, 'error' => 'Não logado']);
    exit;
}

$postId = intval($_POST['post_id'] ?? 0);

if ($postId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Post inválido']);
    exit;
}

// Verificar se já curtiu
$check = $pdo->prepare("SELECT id FROM likes WHERE post_id = ? AND user_id = ?");
$check->execute([$postId, $_SESSION['user_id']]);

if ($check->fetch()) {
    // Remover curtida
    $pdo->prepare("DELETE FROM likes WHERE post_id = ? AND user_id = ?")->execute([$postId, $_SESSION['user_id']]);
    $pdo->prepare("UPDATE posts SET likes_count = likes_count - 1 WHERE id = ?")->execute([$postId]);
    $liked = false;
} else {
    // Adicionar curtida
    $pdo->prepare("INSERT INTO likes (post_id, user_id) VALUES (?, ?)")->execute([$postId, $_SESSION['user_id']]);
    $pdo->prepare("UPDATE posts SET likes_count = likes_count + 1 WHERE id = ?")->execute([$postId]);

    // Dar pontos e estrelas ao dono do post
    $postOwner = $pdo->prepare("SELECT user_id FROM posts WHERE id = ?");
    $postOwner->execute([$postId]);
    $owner = $postOwner->fetchColumn();

    if ($owner && $owner != $_SESSION['user_id']) {
        $pdo->prepare("UPDATE users SET stars = stars + ?, points = points + ? WHERE id = ?")
            ->execute([STARS_PER_INTERACTION, POINTS_PER_POST, $owner]);
    }

    $liked = true;
}

$likes = $pdo->query("SELECT likes_count FROM posts WHERE id = $postId")->fetchColumn();

echo json_encode(['success' => true, 'likes' => $likes, 'liked' => $liked]);
?>
