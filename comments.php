<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLogged()) {
    echo json_encode(['success' => false, 'error' => 'Não logado']);
    exit;
}

$postId = intval($_GET['post_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = trim($_POST['content'] ?? '');
    $postId = intval($_POST['post_id'] ?? 0);

    if (empty($content) || $postId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Dados inválidos']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)");
    $stmt->execute([$postId, $_SESSION['user_id'], $content]);

    $pdo->prepare("UPDATE posts SET comments_count = comments_count + 1 WHERE id = ?")->execute([$postId]);

    // Dar pontos e estrelas
    $pdo->prepare("UPDATE users SET stars = stars + ?, points = points + ? WHERE id = ?")
        ->execute([STARS_PER_INTERACTION, POINTS_PER_POST, $_SESSION['user_id']]);

    echo json_encode(['success' => true]);
    exit;
}

// Buscar comentários
$stmt = $pdo->prepare("SELECT c.*, u.username, u.avatar 
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.post_id = ? 
    ORDER BY c.created_at DESC LIMIT 50");
$stmt->execute([$postId]);
$comments = $stmt->fetchAll();

echo json_encode(['success' => true, 'comments' => $comments]);
?>
